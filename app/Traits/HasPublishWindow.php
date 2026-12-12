<?php

/**
 * This file is part of Dixlase.
 *
 * Copyright (C) 2026 exc-D inc. and Dixlase contributors
 * https://exc-d.com
 *
 * @api Stable API available for plugins/themes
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
declare(strict_types=1);

namespace App\Traits;

use App\Enums\ContentStatus;
use Illuminate\Database\Eloquent\Builder;

/**
 * Whether a content record is on the site now
 *
 * The one visibility test for content that has a status (ContentStatus), a
 * publish date and, optionally, an end date: a record is visible when it is
 * published or scheduled, its publish date has passed, and its end date (if
 * the model has one) has not. A scheduled record goes live when its date
 * passes; nothing has to flip its status.
 *
 * The columns default to `status` and `published_at`, with no end date. A
 * model names its own by overriding the column methods:
 *
 * ```php
 * use HasPublishWindow;
 *
 * protected function publishWindowEndColumn(): ?string
 * {
 *     return 'closed_at';
 * }
 * ```
 *
 * The status column may be cast to ContentStatus or hold its integer value;
 * the date columns must be cast to datetime.
 */
trait HasPublishWindow
{
    /**
     * Records on the site now: the query form of isCurrentlyVisible()
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeCurrentlyVisible(Builder $query): Builder
    {
        $now = now();
        $end = $this->publishWindowEndColumn();

        $query
            ->whereIn($this->publishWindowStatusColumn(), [ContentStatus::PUBLISHED->value, ContentStatus::SCHEDULED->value])
            ->whereNotNull($this->publishWindowStartColumn())
            ->where($this->publishWindowStartColumn(), '<=', $now);

        if ($end !== null) {
            $query->where(function (Builder $q) use ($end, $now): void {
                $q->whereNull($end)->orWhere($end, '>', $now);
            });
        }

        return $query;
    }

    /**
     * Whether the public pages show this record now
     */
    public function isCurrentlyVisible(): bool
    {
        $status = $this->publishWindowStatus();
        if ($status === null || ! $status->isPublishable()) {
            return false;
        }

        $start = $this->getAttribute($this->publishWindowStartColumn());
        if ($start === null || $start->isFuture()) {
            return false;
        }

        $endColumn = $this->publishWindowEndColumn();
        $end = $endColumn !== null ? $this->getAttribute($endColumn) : null;

        return $end === null || $end->isFuture();
    }

    /**
     * Whether the record waits for its publish date
     */
    public function isScheduledForLater(): bool
    {
        $start = $this->getAttribute($this->publishWindowStartColumn());

        return $this->publishWindowStatus() === ContentStatus::SCHEDULED
            && $start !== null
            && $start->isFuture();
    }

    /**
     * Whether the record's end date has passed
     */
    public function isPastPublishWindow(): bool
    {
        $endColumn = $this->publishWindowEndColumn();
        $end = $endColumn !== null ? $this->getAttribute($endColumn) : null;

        return $end !== null && ! $end->isFuture();
    }

    protected function publishWindowStatusColumn(): string
    {
        return 'status';
    }

    protected function publishWindowStartColumn(): string
    {
        return 'published_at';
    }

    protected function publishWindowEndColumn(): ?string
    {
        return null;
    }

    private function publishWindowStatus(): ?ContentStatus
    {
        $status = $this->getAttribute($this->publishWindowStatusColumn());

        if ($status instanceof ContentStatus) {
            return $status;
        }

        return is_numeric($status) ? ContentStatus::tryFrom((int) $status) : null;
    }
}
