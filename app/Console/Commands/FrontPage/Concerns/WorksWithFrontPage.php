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

namespace App\Console\Commands\FrontPage\Concerns;

use App\Actors\MemberActor;
use App\Enums\ContentEditorType;
use App\Enums\ContentStatus;
use App\Enums\ContentStorageType;
use App\Enums\MemberStatus;
use App\Enums\Permission;
use App\Models\FrontPage;
use App\Models\Member;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

/**
 * What the dls:front:* commands share (#1430).
 */
trait WorksWithFrontPage
{
    /**
     * The front page the public site shows, as the admin panel finds it.
     */
    protected function frontPage(): ?FrontPage
    {
        return FrontPage::findByType('main_content');
    }

    /**
     * The member named by --as, allowed to change the front page, or null
     * after printing why not.
     */
    protected function resolveActor(): ?MemberActor
    {
        $identifier = trim((string) $this->option('as'));
        if ($identifier === '') {
            $this->error(__('admin/command/front-page.actor_required'));

            return null;
        }

        $query = Member::query();
        $member = ctype_digit($identifier)
            ? $query->find((int) $identifier)
            : $query->where('email', $identifier)->orWhere('account_name', $identifier)->first();

        if (! $member instanceof Member || $member->getAttribute('status') !== MemberStatus::Active) {
            $this->error(__('admin/command/front-page.actor_not_found', ['identifier' => $identifier]));

            return null;
        }

        $actor = new MemberActor($member);
        if (! $actor->hasPermission(Permission::SETTINGS_BASE)) {
            $this->error(__('admin/command/front-page.not_allowed', ['member' => (string) $member->getAttribute('email')]));

            return null;
        }

        return $actor;
    }

    /**
     * The text of a file option: a path, or - for standard input. Null when
     * the option was left out; false after printing a file that cannot be
     * read.
     */
    protected function readOption(string $option): string|false|null
    {
        $path = $this->option($option);
        if ($path === null) {
            return null;
        }

        $path = (string) $path;
        $text = $path === '-'
            ? @file_get_contents('php://stdin')
            : (is_file($path) && is_readable($path) ? @file_get_contents($path) : false);

        if ($text === false) {
            $this->error(__('admin/command/front-page.unreadable', ['path' => $path]));

            return false;
        }

        return $text;
    }

    /**
     * Run a change, printing a validation or authorisation failure instead
     * of throwing it.
     */
    protected function attempt(callable $change): mixed
    {
        try {
            return $change();
        } catch (ValidationException $e) {
            foreach ($e->validator->errors()->all() as $message) {
                $this->error($message);
            }
        } catch (AuthorizationException $e) {
            $this->error($e->getMessage());
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    protected function describe(FrontPage $page): array
    {
        return [
            'id' => $page->getKey(),
            'lang' => $page->lang,
            'editor' => $this->slugOf($page->getAttribute('editor_type')),
            'storage' => $this->slugOf($page->getAttribute('storage_type')),
            'status' => $this->slugOf($page->getAttribute('status')),
            'content_bytes' => strlen((string) $page->content),
            'custom_js_bytes' => strlen((string) $page->custom_js),
            'custom_css_bytes' => strlen((string) $page->custom_css),
            'updated_at' => $page->updated_at?->toIso8601String(),
        ];
    }

    /**
     * The slug of one of the page's enum columns.
     */
    private function slugOf(mixed $value): ?string
    {
        return $value instanceof ContentEditorType || $value instanceof ContentStorageType || $value instanceof ContentStatus
            ? $value->slug()
            : null;
    }
}
