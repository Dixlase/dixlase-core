<?php

/**
 * This file is part of Dixlase.
 *
 * Copyright (C) 2026 exc-D inc. and Dixlase contributors
 * https://exc-d.com
 *
 * Dixlase is dual-licensed. You may use this file under either:
 *
 *   (a) the GNU Affero General Public License version 3 or later, as
 *       published by the Free Software Foundation, together with the
 *       Dixlase Plugin and Theme Exception (see
 *       LICENSE-EXCEPTIONS for full exception terms); or
 *
 *   (b) a commercial license agreement obtained from exc-D inc.
 *       (see LICENSE-COMMERCIAL, or contact info@dixlase.org).
 *
 * Unless you have entered into a commercial license agreement, this
 * file is governed by the AGPL terms below.
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 */

namespace App\Repositories;

use App\Contracts\Repositories\MediaRepositoryInterface;
use App\DTO\Media\MediaDTO;
use App\Models\Media;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * @internal For Core use only. Do not reference from plugins/themes
 *
 * Media repository implementation
 */
class MediaRepository implements MediaRepositoryInterface
{
    /**
     * MIME types the "document" type filter stands for.
     *
     * The other filter values (image, video, audio) are MIME prefixes, but
     * no document MIME type starts with "document". These are the types of
     * the extensions MediaSecurityService files under "document"
     * (pdf, doc, docx, txt).
     */
    private const DOCUMENT_MIME_TYPES = [
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'text/plain',
    ];

    /**
     * {@inheritDoc}
     */
    public function find(int $id): ?Media
    {
        return Media::find($id);
    }

    /**
     * {@inheritDoc}
     */
    public function findDto(int $id): ?MediaDTO
    {
        $media = $this->find($id);

        return $media === null ? null : MediaDTO::fromModel($media);
    }

    /**
     * {@inheritDoc}
     */
    public function findWithRelations(int $id, array $relations = ['member']): ?Media
    {
        return Media::with($relations)->find($id);
    }

    /**
     * {@inheritDoc}
     */
    public function all(array $relations = []): Collection
    {
        $query = Media::query();

        if (! empty($relations)) {
            $query->with($relations);
        }

        return $query->get();
    }

    /**
     * {@inheritDoc}
     */
    public function paginate(
        int $perPage = 25,
        array $filters = [],
        string $sortBy = 'created_at',
        string $sortOrder = 'desc'
    ): LengthAwarePaginator {
        $query = Media::with('member');

        // Search filter
        if (! empty($filters['search'])) {
            $this->applySearch($query, $filters['search']);
        }

        // Type filter
        if (! empty($filters['type'])) {
            $this->applyTypeFilter($query, $filters['type']);
        }

        // Tag filter
        if (! empty($filters['tag'])) {
            $this->applyTagFilter($query, (int) $filters['tag']);
        }

        // Uploader filter
        if (! empty($filters['uploaded_by'])) {
            $query->where('uploaded_by', $filters['uploaded_by']);
        }

        // Date range filter
        if (! empty($filters['date_from'])) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }
        if (! empty($filters['date_to'])) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        // Sort
        $query->orderBy($sortBy, $sortOrder);

        return $query->paginate($perPage);
    }

    /**
     * {@inheritDoc}
     */
    public function create(array $data): Media
    {
        return Media::create($data);
    }

    /**
     * {@inheritDoc}
     */
    public function update(int $id, array $data): bool
    {
        $media = $this->find($id);

        if (! $media) {
            return false;
        }

        return $media->update($data);
    }

    /**
     * {@inheritDoc}
     */
    public function delete(int $id): bool
    {
        $media = $this->find($id);

        if (! $media) {
            return false;
        }

        return $media->delete();
    }

    /**
     * {@inheritDoc}
     */
    public function forceDelete(int $id): bool
    {
        $media = Media::withTrashed()->find($id);

        if (! $media) {
            return false;
        }

        return $media->forceDelete();
    }

    /**
     * {@inheritDoc}
     */
    public function restore(int $id): bool
    {
        $media = Media::withTrashed()->find($id);

        if (! $media) {
            return false;
        }

        return $media->restore();
    }

    /**
     * {@inheritDoc}
     */
    public function search(string $search, array $relations = ['member']): Collection
    {
        $query = Media::with($relations);
        $this->applySearch($query, $search);

        return $query->get();
    }

    /**
     * {@inheritDoc}
     */
    public function filterByType(string $type, array $relations = ['member']): Collection
    {
        $query = Media::with($relations);
        $this->applyTypeFilter($query, $type);

        return $query->get();
    }

    /**
     * {@inheritDoc}
     */
    public function filterByUploader(int $memberId, array $relations = ['member']): Collection
    {
        return Media::with($relations)
            ->where('uploaded_by', $memberId)
            ->get();
    }

    /**
     * {@inheritDoc}
     */
    public function filterByDateRange(?string $dateFrom, ?string $dateTo, array $relations = ['member']): Collection
    {
        $query = Media::with($relations);

        if ($dateFrom) {
            $query->whereDate('created_at', '>=', $dateFrom);
        }

        if ($dateTo) {
            $query->whereDate('created_at', '<=', $dateTo);
        }

        return $query->get();
    }

    /**
     * {@inheritDoc}
     */
    public function exists(int $id): bool
    {
        return Media::where('id', $id)->exists();
    }

    /**
     * {@inheritDoc}
     */
    public function count(array $filters = []): int
    {
        $query = Media::query();

        // Apply filters
        if (! empty($filters['search'])) {
            $this->applySearch($query, $filters['search']);
        }

        if (! empty($filters['type'])) {
            $this->applyTypeFilter($query, $filters['type']);
        }

        if (! empty($filters['tag'])) {
            $this->applyTagFilter($query, (int) $filters['tag']);
        }

        if (! empty($filters['uploaded_by'])) {
            $query->where('uploaded_by', $filters['uploaded_by']);
        }

        return $query->count();
    }

    /**
     * Match a search term against the name, the alt text, the caption,
     * the description and the names of the file's tags.
     *
     * @param  Builder<Media>  $query
     */
    private function applySearch(Builder $query, string $search): void
    {
        $query->where(function ($q) use ($search) {
            $q->where('name', 'like', "%{$search}%")
                ->orWhere('alt_text', 'like', "%{$search}%")
                ->orWhere('caption', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%")
                ->orWhereHas('tags', function ($tags) use ($search) {
                    $tags->where('name', 'like', "%{$search}%");
                });
        });
    }

    /**
     * Narrow a query to the files that carry one tag.
     *
     * @param  Builder<Media>  $query
     */
    private function applyTagFilter(Builder $query, int $tagId): void
    {
        $query->whereHas('tags', function ($tags) use ($tagId) {
            $tags->whereKey($tagId);
        });
    }

    /**
     * Narrow a query to one media type: a MIME prefix such as "image", or
     * "document" for the document MIME types.
     *
     * @param  Builder<Media>  $query
     */
    private function applyTypeFilter(Builder $query, string $type): void
    {
        if ($type === 'document') {
            $query->whereIn('type', self::DOCUMENT_MIME_TYPES);

            return;
        }

        $query->where('type', 'like', $type.'%');
    }
}
