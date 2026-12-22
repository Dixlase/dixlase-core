<?php

/**
 * This file is part of Dixlase.
 *
 * Copyright (C) 2026 exc-D inc. and Dixlase contributors
 * https://exc-d.com
 *
 * Dixlase is dual-licensed. You may use this file under either:
 *
 *   (a) the GNU Affero General Public License version 3, as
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
 * the Free Software Foundation, version 3 of the License.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 */

declare(strict_types=1);

namespace App\Console\Commands\Media\Tag;

use App\Actors\MemberActor;
use App\Enums\MemberStatus;
use App\Enums\Permission;
use App\Models\Media;
use App\Models\MediaTag;
use App\Models\Member;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Shared ground for the dls:media:tag:* commands (#1293): who the change
 * is recorded under, which tag and which files the arguments name, and how
 * a refusal from the action is printed. Every change goes through the same
 * actions as the admin panel, so the permission check and the audit log
 * are the same.
 */
abstract class AbstractMediaTagCommand extends Command
{
    /**
     * The member named by --as, as an actor allowed to edit media, or null
     * after printing why not.
     */
    protected function resolveActor(): ?MemberActor
    {
        $identifier = trim((string) $this->option('as'));
        if ($identifier === '') {
            $this->error(__('admin/media/tag_command.member_required'));

            return null;
        }

        $member = ctype_digit($identifier)
            ? Member::find((int) $identifier)
            : Member::where('email', $identifier)->first();

        if (! $member instanceof Member) {
            $this->error(__('admin/media/tag_command.member_not_found', ['identifier' => $identifier]));

            return null;
        }

        if ($member->getAttribute('status') !== MemberStatus::Active) {
            $this->error(__('admin/media/tag_command.member_inactive', ['identifier' => $identifier]));

            return null;
        }

        $actor = new MemberActor($member);

        // Checked here as well as in the action, so a dry run refuses the
        // same member the real run would
        if (! $actor->hasPermission(Permission::MEDIA_UPLOAD)) {
            $this->error(__('admin/media/tag_command.not_allowed', ['member' => (string) $member->getAttribute('email')]));

            return null;
        }

        return $actor;
    }

    /**
     * The tag with this name, compared in the form names are stored in.
     */
    protected function findTag(string $name): ?MediaTag
    {
        $name = MediaTag::normalizeName($name);

        return $name === '' ? null : MediaTag::where('name', $name)->first();
    }

    /**
     * The tag with this name, or null after printing that there is none.
     */
    protected function requireTag(string $name): ?MediaTag
    {
        $tag = $this->findTag($name);
        if ($tag === null) {
            $this->error(__('admin/media/tag_command.tag_not_found', ['tag' => MediaTag::normalizeName($name)]));
        }

        return $tag;
    }

    /**
     * The files the arguments name, each by its ID, its public path
     * (/storage/media/<file>) or its URL, in the order given and without
     * repeats. Null after printing every argument that matches no file:
     * nothing is changed when one of them is wrong.
     *
     * @param  list<string>  $references
     * @return Collection<int, Media>|null
     */
    protected function resolveMedia(array $references): ?Collection
    {
        $found = new Collection();
        $missing = [];

        foreach ($references as $reference) {
            $reference = trim($reference);
            if ($reference === '') {
                continue;
            }

            $media = $this->findMedia($reference);
            if ($media === null) {
                $missing[] = $reference;

                continue;
            }

            $found->put($media->getKey(), $media);
        }

        foreach ($missing as $reference) {
            $this->error(__('admin/media/tag_command.media_not_found', ['media' => $reference]));
        }

        if ($missing !== []) {
            return null;
        }

        if ($found->isEmpty()) {
            $this->error(__('admin/media/tag_command.no_media'));

            return null;
        }

        return $found->values();
    }

    private function findMedia(string $reference): ?Media
    {
        if (ctype_digit($reference)) {
            return Media::find((int) $reference);
        }

        $path = (string) (parse_url($reference, PHP_URL_PATH) ?? '');
        $mediaPath = trim((string) config('admin.files.mediaPath', 'media'), '/');
        $prefix = '/storage/'.$mediaPath.'/';

        if (! str_starts_with($path, $prefix)) {
            return null;
        }

        $file = rawurldecode(substr($path, strlen($prefix)));
        if ($file === '' || str_contains($file, '..')) {
            return null;
        }

        // The column holds the name with or without the media directory
        return Media::whereIn('path', [$file, $mediaPath.'/'.$file])->first();
    }

    /**
     * Run a change and turn the action's refusals into messages.
     *
     * @param  callable(): mixed  $change
     */
    protected function attempt(callable $change): bool
    {
        try {
            $change();

            return true;
        } catch (ValidationException $e) {
            foreach ($e->validator->errors()->all() as $message) {
                $this->error($message);
            }
        } catch (AuthorizationException $e) {
            $this->error($e->getMessage());
        }

        return false;
    }
}
