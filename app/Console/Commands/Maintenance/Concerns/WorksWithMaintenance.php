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

namespace App\Console\Commands\Maintenance\Concerns;

use App\Actions\Settings\MaintenanceSettings;
use App\Actions\Settings\UpdateSettingsAction;
use App\Actors\MemberActor;
use App\Contracts\Repositories\SiteSettingRepositoryInterface;
use App\Contracts\Site\SiteContextInterface;
use App\Enums\Permission;
use App\Helpers\DateTimeHelper;
use App\Models\Site;
use Carbon\CarbonImmutable;

/**
 * What the dls:maintenance:on / off / status commands share (#1416).
 */
trait WorksWithMaintenance
{
    /**
     * Switch to the site --site names (slug or ID), or stay on the current
     * one. False after printing that there is no such site.
     */
    protected function selectSite(): bool
    {
        $identifier = trim((string) $this->option('site'));
        if ($identifier === '') {
            return true;
        }

        $site = ctype_digit($identifier)
            ? Site::find((int) $identifier)
            : Site::where('slug', $identifier)->first();
        if (! $site instanceof Site) {
            $this->error(__('admin/command/maintenance.site_not_found', ['site' => $identifier]));

            return false;
        }

        app(SiteContextInterface::class)->setCurrent((int) $site->getKey());

        return true;
    }

    /**
     * @return array{site: string, maintenance_mode: bool, message: string, auto_release: bool, start_at: ?string, release_at: ?string}
     */
    protected function currentState(): array
    {
        $repo = app(SiteSettingRepositoryInterface::class);
        $site = app(SiteContextInterface::class)->currentSite();
        $text = fn (mixed $value): ?string => $value === null || $value === '' ? null : (string) $value;

        return [
            'site' => (string) $site->getAttribute('slug'),
            'maintenance_mode' => (string) $repo->get('maintenance_mode', '0') === '1',
            'message' => (string) $repo->get('maintenance_message', ''),
            'auto_release' => (string) $repo->get('maintenance_auto_release', '0') === '1',
            'start_at' => $text($repo->get('maintenance_start_at')),
            'release_at' => $text($repo->get('maintenance_release_at')),
        ];
    }

    /**
     * Write the settings as the admin panel's maintenance page does, under
     * the acting member, so the change is in the audit log.
     *
     * @param  array<string, mixed>  $data
     */
    protected function writeSettings(MemberActor $actor, array $data): void
    {
        UpdateSettingsAction::make(
            repository: app(SiteSettingRepositoryInterface::class),
            settingsPage: MaintenanceSettings::SETTINGS_PAGE,
            settingKeys: MaintenanceSettings::KEYS,
            writeCallback: fn ($repo, $values) => app(MaintenanceSettings::class)->write($repo, $values),
            permission: Permission::SETTINGS_BASE,
        )->execute($actor, $data);
    }

    /**
     * @param  array<string, mixed>  $state
     */
    protected function printState(array $state): void
    {
        if ($this->option('json')) {
            $this->line((string) json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

            return;
        }

        $this->line(__('admin/command/maintenance.'.($state['maintenance_mode'] ? 'state_on' : 'state_off'), ['site' => $state['site']]));
        if ($state['maintenance_mode'] && $state['message'] !== '') {
            $this->line(__('admin/command/maintenance.state_message', ['message' => $state['message']]));
        }
        if ($state['start_at'] !== null) {
            $this->line(__('admin/command/maintenance.state_start', ['at' => $this->siteClock($state['start_at'])]));
        }
        if ($state['auto_release'] && $state['release_at'] !== null) {
            $this->line(__('admin/command/maintenance.state_release', ['at' => $this->siteClock($state['release_at'])]));
        }
    }

    /**
     * Show a stored UTC time on the site's display clock, naming the zone
     *
     * The settings are kept in UTC and --json prints them as stored; the
     * text lines use the clock --until is read in, so what was typed reads
     * back the same.
     */
    private function siteClock(string $utc): string
    {
        $timezone = DateTimeHelper::displayTimezone();

        try {
            return CarbonImmutable::parse($utc, (string) config('app.timezone', 'UTC'))
                ->setTimezone($timezone)
                ->format('Y-m-d H:i').' ('.$timezone.')';
        } catch (\Throwable) {
            return $utc;
        }
    }
}
