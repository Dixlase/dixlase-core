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
use App\Enums\ExtensionSecurityPreset;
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
 *
 * Security values are raised, never lowered: a setting already as strong as
 * the recommended value (made stricter in advanced mode) is kept, so handing
 * a site over in simple mode does not undo its hardening. The environment
 * and the media checks are still forced.
 */
class AdminModeAutoConfigService
{
    /**
     * The longest session lifetime simple mode keeps, in minutes.
     */
    public const SESSION_LIFETIME_MINUTES = 120;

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
     * - session_lifetime: capped at 120 minutes (a shorter one is kept)
     * - session_encrypt: left as it is (on is stronger than off)
     */
    public function applySessionDefaults(): void
    {
        // A shorter lifetime is stronger, so only a longer one is capped.
        $lifetime = ConfigHelper::getSessionLifetime();
        if ($lifetime < 1 || $lifetime > self::SESSION_LIFETIME_MINUTES) {
            ConfigHelper::setSessionLifetime(self::SESSION_LIFETIME_MINUTES);
        }

        // Encryption that is on stays on; simple mode never turns it off.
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
     * A development preset is raised to the default; other presets and the
     * individual flags stay as they are.
     */
    public function applyExtensionsDefaults(): void
    {
        $this->applyRecommended('settings.security.extensions');

        // Simple mode shows the extension screen read-only, so a site left on
        // the development preset could not be moved off it. Raise it to the
        // default; balanced, strict and custom are kept.
        $preset = $this->securitySettingRepository->get('extension_security_preset');
        if ($preset !== null && $preset !== '' && $preset !== ExtensionSecurityPreset::Development->value) {
            return;
        }

        // The flags are read as they are under any preset but development,
        // so they move with it: leaving development's values behind would
        // keep the gate as loose as before.
        $default = ExtensionSecurityPreset::default();
        $flags = $default->getDefaultSettings();
        $values = [
            'extension_security_preset' => $default->value,
            'extension_require_signature' => $flags['require_signature'] ? '1' : '0',
            'extension_require_permission_definition' => $flags['require_permission_definition'] ? '1' : '0',
            'extension_allow_undefined_permissions' => $flags['allow_undefined_permissions'] ? '1' : '0',
            'extension_plugin_max_health_level' => (string) $flags['plugin_max_health_level'],
            'extension_theme_max_health_level' => (string) $flags['theme_max_health_level'],
            'extension_allow_logic_themes' => $flags['allow_logic_themes'] ? '1' : '0',
        ];

        foreach ($values as $key => $value) {
            $this->securitySettingRepository->set($key, $value);
        }
    }

    /**
     * Raise the settings of one menu to their recommended values.
     *
     * A stored value that is already as strong as the recommended one is
     * kept (see RecommendedSecuritySettings::raise()).
     */
    protected function applyRecommended(string $menuKey): void
    {
        foreach (array_keys(RecommendedSecuritySettings::byMenu()[$menuKey]) as $key) {
            $current = $this->securitySettingRepository->get($key);
            $value = RecommendedSecuritySettings::raise($key, $current);

            if ((string) $current !== $value) {
                $this->securitySettingRepository->set($key, $value);
            }
        }
    }
}
