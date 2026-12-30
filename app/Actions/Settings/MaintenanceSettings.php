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

namespace App\Actions\Settings;

use App\Contracts\Repositories\SettingRepositoryInterface;
use App\Helpers\EnvHelper;
use Closure;

/**
 * How the maintenance settings are written, shared by the admin panel's
 * maintenance page and the dls:maintenance:* commands (#1416), so both
 * leave the same state behind. Resolve it from the container; a test
 * binds one with an .env writer that leaves the real .env alone.
 */
final class MaintenanceSettings
{
    public const SETTINGS_PAGE = 'base.maintenance';

    /** @var list<string> */
    public const KEYS = ['maintenance_mode', 'maintenance_message', 'maintenance_auto_release', 'maintenance_start_at', 'maintenance_release_at'];

    /** @var Closure(array<string, string>): void */
    private Closure $updateEnv;

    /**
     * @param  (Closure(array<string, string>): void)|null  $updateEnv
     */
    public function __construct(?Closure $updateEnv = null)
    {
        $this->updateEnv = $updateEnv ?? static function (array $values): void {
            EnvHelper::update($values);
        };
    }

    /**
     * @param  array<string, mixed>  $data  maintenance_mode, maintenance_message,
     *                                      maintenance_auto_release, maintenance_start_at,
     *                                      maintenance_release_at
     */
    public function write(SettingRepositoryInterface $repo, array $data): void
    {
        $maintenanceMode = (int) ($data['maintenance_mode'] ?? 0);
        $autoRelease = (int) ($data['maintenance_auto_release'] ?? 0);

        ($this->updateEnv)([
            'maintenance_mode' => $maintenanceMode ? 'true' : 'false',
        ]);

        $repo->setMultiple([
            'maintenance_mode' => $maintenanceMode ? '1' : '0',
            'maintenance_message' => $data['maintenance_message'] ?? '',
            'maintenance_auto_release' => $autoRelease ? '1' : '0',
            'maintenance_start_at' => $data['maintenance_start_at'] ?? null,
            'maintenance_release_at' => $autoRelease ? ($data['maintenance_release_at'] ?? null) : null,
        ]);
    }
}
