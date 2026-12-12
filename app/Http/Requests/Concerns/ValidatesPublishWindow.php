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

namespace App\Http\Requests\Concerns;

use App\Enums\ContentStatus;
use App\Helpers\DateTimeHelper;

/**
 * Publish-date input for a content form request
 *
 * Pairs with <x-content-editor.publish-settings>. The date fields there are
 * datetime-local inputs: a wall clock with no offset, shown in the site's
 * display timezone (or the viewer's, with context "viewer"). This concern
 * reads them back the same way and supplies the rules.
 *
 * ```php
 * use ValidatesPublishWindow;
 *
 * protected function prepareForValidation(): void
 * {
 *     $this->readPublishWindowDates(['published_at', 'closed_at']);
 * }
 *
 * public function rules(): array
 * {
 *     return [
 *         'status' => [...],
 *         ...$this->publishWindowRules(end: 'closed_at'),
 *     ];
 * }
 * ```
 *
 * @mixin \Illuminate\Foundation\Http\FormRequest
 */
trait ValidatesPublishWindow
{
    /**
     * Convert the submitted wall clocks to UTC, before validation
     *
     * An empty value becomes null. An unparseable one is left exactly as
     * submitted, so its `date` rule reports it instead of `nullable`
     * dropping it in silence.
     *
     * @param  list<string>  $fields
     * @param  string|null  $timezone  An explicit timezone; otherwise from $context
     * @param  string  $context  "site" (the display timezone) or "viewer"
     */
    protected function readPublishWindowDates(array $fields, ?string $timezone = null, string $context = 'site'): void
    {
        $zone = DateTimeHelper::fieldTimezone($timezone, $context);
        $merge = [];

        foreach ($fields as $field) {
            if (! $this->has($field)) {
                continue;
            }

            $value = $this->input($field);

            if (! is_string($value) || trim($value) === '') {
                $merge[$field] = null;

                continue;
            }

            $utc = DateTimeHelper::fromInput($value, $zone);
            if ($utc !== null) {
                $merge[$field] = $utc;
            }
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    /**
     * Rules for the publish date and, optionally, the end date
     *
     * A scheduled record needs a publish date; the end date, when there is
     * one, must come after it. With $futureWhenScheduled, a scheduled date
     * must also lie ahead (compared after readPublishWindowDates() has made
     * it UTC).
     *
     * @return array<string, list<string>>
     */
    protected function publishWindowRules(
        string $start = 'published_at',
        ?string $end = null,
        string $status = 'status',
        bool $futureWhenScheduled = false,
    ): array {
        $scheduled = ContentStatus::SCHEDULED->slug();

        $rules = [
            $start => array_values(array_filter([
                'nullable',
                'required_if:'.$status.','.$scheduled,
                'date',
                $futureWhenScheduled && $this->input($status) === $scheduled ? 'after_or_equal:now' : null,
            ])),
        ];

        if ($end !== null) {
            $rules[$end] = ['nullable', 'date', 'after:'.$start];
        }

        return $rules;
    }
}
