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

namespace App\Services;

use App\Contracts\Repositories\MediaSettingRepositoryInterface;
use App\Contracts\Repositories\SecuritySettingRepositoryInterface;
use App\Helpers\ConfigHelper;
use App\Helpers\EnvHelper;
use App\Settings\RecommendedSecuritySettings;
use Illuminate\Support\Facades\Log;

/**
 * @internal Core use only. Do not reference from plugins/themes
 *
 * Service that applies auto-configuration values for Hidden/Partial items when switching to easy mode
 *
 * Auto-configuration methods for each menu can be called individually,
 * or applied in bulk using applyAll()
 */
class AdminModeAutoConfigService
{
    public function __construct(
        protected SecuritySettingRepositoryInterface $securitySettingRepository,
        protected MediaSettingRepositoryInterface $mediaSettingRepository
    ) {}

    /**
     * Apply auto-configuration values for all Hidden/Partial items in bulk
     *
     * @return array<string, bool> Application result for each menu key
     */
    public function applyAll(): array
    {
        $results = [];

        $methods = [
            'settings.security.password' => 'applyPasswordDefaults',
            'settings.security.login' => 'applyLoginDefaults',
            'settings.security.two-fa' => 'applyTwoFaDefaults',
            'settings.security.notifications' => 'applyNotificationDefaults',
            'settings.security.session' => 'applySessionDefaults',
            'settings.security.csp' => 'applyCspDefaults',
            'settings.security.environment' => 'applyEnvironmentDefaults',
            'settings.security.extensions' => 'applyExtensionsDefaults',
            'media.settings' => 'applyMediaDefaults',
        ];

        foreach ($methods as $menuKey => $method) {
            try {
                $this->{$method}();
                $results[$menuKey] = true;

                Log::channel('admin_activity')->info(__('services/admin_mode_auto_config_service.simple_mode_auto_config_applied', ['menuKey' => $menuKey]), [
                    'menu_key' => $menuKey,
                ]);
            } catch (\Exception $e) {
                $results[$menuKey] = false;

                Log::channel('admin_activity')->error(__('services/admin_mode_auto_config_service.simple_mode_auto_config_failed', ['menuKey' => $menuKey]), [
                    'menu_key' => $menuKey,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $results;
    }

    /**
     * Apply auto-configuration values for password settings
     *
     * Target: settings.security.password. Values: RecommendedSecuritySettings.
     */
    public function applyPasswordDefaults(): void
    {
        $this->applyRecommended('settings.security.password');
    }

    /**
     * Apply auto-configuration values for login settings (detailed parameters for attempt limits)
     *
     * Target: settings.security.login. Values: RecommendedSecuritySettings.
     * Login notification ON/OFF/conditions stay user-editable.
     */
    public function applyLoginDefaults(): void
    {
        $this->applyRecommended('settings.security.login');
    }

    /**
     * Apply auto-config values for two-factor authentication settings (detailed parameters)
     *
     * Target: settings.security.two-fa. Values: RecommendedSecuritySettings.
     * 2FA/passkey ON/OFF/conditions stay user-editable.
     */
    public function applyTwoFaDefaults(): void
    {
        $this->applyRecommended('settings.security.two-fa');
    }

    /**
     * Apply auto-config values for error notification settings
     *
     * Target: settings.security.notifications. Values: RecommendedSecuritySettings.
     */
    public function applyNotificationDefaults(): void
    {
        $this->applyRecommended('settings.security.notifications');
    }

    /**
     * Apply auto-config values for session settings
     *
     * Target: settings.security.session (Hidden)
     * - session_lifetime: 120 minutes (maintain default value)
     * - session_encrypt: false (maintain default value)
     */
    public function applySessionDefaults(): void
    {
        ConfigHelper::setSessionLifetime(120);
        ConfigHelper::setSessionEncrypt(false);
    }

    /**
     * Apply auto-configuration values for CSP settings
     *
     * Target: settings.security.csp. Values: RecommendedSecuritySettings.
     */
    public function applyCspDefaults(): void
    {
        $this->applyRecommended('settings.security.csp');
    }

    /**
     * Apply auto-configuration values for environment settings
     *
     * Target: settings.security.environment (Hidden)
     * - APP_ENV: production (production environment)
     * - APP_DEBUG: false (prevent information leakage)
     */
    public function applyEnvironmentDefaults(): void
    {
        EnvHelper::update([
            'app_env' => 'production',
            'app_debug' => 'false',
        ]);
    }

    /**
     * Apply auto-configuration values for media settings
     *
     * Target: media.settings (Partial)
     * File type and size limits are user-configurable. Auto-configure the following security items:
     * - mime_validation_enabled: enabled (prevent file spoofing)
     * - svg_sanitization_enabled: enabled (prevents scripts in SVG)
     * - zip_security_enabled: enabled (detects ZIP bombs and malicious files)
     */
    public function applyMediaDefaults(): void
    {
        $this->mediaSettingRepository->set('mime_validation_enabled', '1');
        $this->mediaSettingRepository->set('svg_sanitization_enabled', '1');
        $this->mediaSettingRepository->set('zip_security_enabled', '1');
    }

    /**
     * Apply auto-configured values for extension security settings
     *
     * Target: settings.security.extensions. Values: RecommendedSecuritySettings.
     * Presets and various flags stay user-editable.
     */
    public function applyExtensionsDefaults(): void
    {
        $this->applyRecommended('settings.security.extensions');
    }

    /**
     * Write the recommended values of one menu.
     */
    protected function applyRecommended(string $menuKey): void
    {
        foreach (RecommendedSecuritySettings::byMenu()[$menuKey] as $key => $value) {
            $this->securitySettingRepository->set($key, $value);
        }
    }
}
