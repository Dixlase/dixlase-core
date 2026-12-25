<?php

/**
 * This file is part of Dixlase.
 *
 * Copyright (C) 2026 exc-D inc.
 * https://exc-d.com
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

namespace Tests\Feature\Admin\Services;

use App\Contracts\Repositories\MediaSettingRepositoryInterface;
use App\Contracts\Repositories\SecuritySettingRepositoryInterface;
use App\Enums\CspBlocklistAction;
use App\Enums\CspMode;
use App\Enums\ExtensionSecurityLevel;
use App\Enums\ExtensionSecurityPreset;
use App\Enums\LogLevel;
use App\Helpers\ConfigHelper;
use App\Services\AdminModeAutoConfigService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * AdminModeAutoConfigService の各自動設定メソッドのテスト
 */
class AdminModeAutoConfigServiceTest extends TestCase
{
    use RefreshDatabase;

    private AdminModeAutoConfigService $service;

    private SecuritySettingRepositoryInterface $securitySettingRepository;

    private MediaSettingRepositoryInterface $mediaSettingRepository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->securitySettingRepository = app(SecuritySettingRepositoryInterface::class);
        $this->mediaSettingRepository = app(MediaSettingRepositoryInterface::class);
        $this->service = app(AdminModeAutoConfigService::class);
    }

    // ========================================
    // applyAll: 全メソッド一括適用
    // ========================================

    public function test_apply_all_returns_results_for_all_menu_keys(): void
    {
        $results = $this->service->applyAll();

        $this->assertIsArray($results);

        $expectedKeys = [
            'settings.security.password',
            'settings.security.login',
            'settings.security.two-fa',
            'settings.security.notifications',
            'settings.security.session',
            'settings.security.csp',
            'settings.security.environment',
            'media.settings',
        ];

        foreach ($expectedKeys as $key) {
            $this->assertArrayHasKey($key, $results, "Missing key: {$key}");
            $this->assertTrue($results[$key], "Failed to apply: {$key}");
        }
    }

    // ========================================
    // applyPasswordDefaults: パスワード設定
    // ========================================

    public function test_apply_password_defaults_sets_correct_values(): void
    {
        $this->service->applyPasswordDefaults();

        $this->assertEquals('8', $this->securitySettingRepository->get('password_min_length'));
        $this->assertEquals('1', $this->securitySettingRepository->get('password_require_uppercase'));
        $this->assertEquals('1', $this->securitySettingRepository->get('password_require_number'));
        $this->assertEquals('1', $this->securitySettingRepository->get('password_require_symbol'));
        $this->assertEquals('1', $this->securitySettingRepository->get('password_reset_enabled'));
        $this->assertEquals('1', $this->securitySettingRepository->get('pwned_password_check_enabled'));
    }

    public function test_apply_password_defaults_raises_weaker_values(): void
    {
        $this->securitySettingRepository->set('password_min_length', '6');
        $this->securitySettingRepository->set('password_require_uppercase', '0');

        $this->service->applyPasswordDefaults();

        $this->assertEquals('8', $this->securitySettingRepository->get('password_min_length'));
        $this->assertEquals('1', $this->securitySettingRepository->get('password_require_uppercase'));
    }

    public function test_apply_password_defaults_keeps_stronger_values(): void
    {
        // Hardened in advanced mode before the site is handed over.
        $this->securitySettingRepository->set('password_min_length', '16');

        $this->service->applyPasswordDefaults();

        $this->assertEquals('16', $this->securitySettingRepository->get('password_min_length'));
    }

    // ========================================
    // applyLoginDefaults: ログイン設定
    // ========================================

    public function test_apply_login_defaults_sets_correct_values(): void
    {
        $this->service->applyLoginDefaults();

        $this->assertEquals('1', $this->securitySettingRepository->get('login_attempt_limit_enabled'));
        $this->assertEquals('5', $this->securitySettingRepository->get('login_attempt_max_attempts'));
        $this->assertEquals('10', $this->securitySettingRepository->get('login_attempt_max_attempts_ip'));
        $this->assertEquals('15', $this->securitySettingRepository->get('login_attempt_time_window'));
        $this->assertEquals('30', $this->securitySettingRepository->get('login_attempt_lockout_duration'));
        $this->assertEquals('1', $this->securitySettingRepository->get('login_attempt_lockout_notification_enabled'));
    }

    public function test_apply_login_defaults_keeps_lower_limits_and_raises_higher_ones(): void
    {
        $this->securitySettingRepository->set('login_attempt_max_attempts', '3');
        $this->securitySettingRepository->set('login_attempt_max_attempts_ip', '50');
        $this->securitySettingRepository->set('login_attempt_lockout_duration', '120');
        $this->securitySettingRepository->set('login_attempt_limit_enabled', '0');

        $this->service->applyLoginDefaults();

        $this->assertEquals('3', $this->securitySettingRepository->get('login_attempt_max_attempts'));
        $this->assertEquals('10', $this->securitySettingRepository->get('login_attempt_max_attempts_ip'));
        $this->assertEquals('120', $this->securitySettingRepository->get('login_attempt_lockout_duration'));
        $this->assertEquals('1', $this->securitySettingRepository->get('login_attempt_limit_enabled'));
    }

    // ========================================
    // applyTwoFaDefaults: 二段階認証設定
    // ========================================

    public function test_apply_two_fa_defaults_sets_correct_values(): void
    {
        $this->service->applyTwoFaDefaults();

        $this->assertEquals('3', $this->securitySettingRepository->get('two_fa_passkey_max_devices'));
        $this->assertEquals('5', $this->securitySettingRepository->get('two_fa_expire_minutes'));
        $this->assertEquals('60', $this->securitySettingRepository->get('two_fa_resend_interval_seconds'));
        $this->assertEquals('5', $this->securitySettingRepository->get('two_fa_max_attempts'));
        $this->assertEquals('15', $this->securitySettingRepository->get('two_fa_attempt_window'));
        $this->assertEquals('30', $this->securitySettingRepository->get('two_fa_lockout_duration'));
        $this->assertEquals('1', $this->securitySettingRepository->get('two_fa_lockout_notification_enabled'));
        $this->assertEquals('10', $this->securitySettingRepository->get('two_fa_recovery_codes_count'));
        // Hours: a day between regenerations.
        $this->assertEquals('24', $this->securitySettingRepository->get('two_fa_recovery_code_regenerate_interval'));
    }

    // ========================================
    // applyNotificationDefaults: エラー通知設定
    // ========================================

    public function test_apply_notification_defaults_sets_correct_values(): void
    {
        $this->service->applyNotificationDefaults();

        $this->assertEquals('1', $this->securitySettingRepository->get('notification_enabled'));

        $expectedLevels = implode(',', LogLevel::getDefaultNotificationLevels());
        $this->assertEquals($expectedLevels, $this->securitySettingRepository->get('notification_log_levels'));
    }

    // ========================================
    // applySessionDefaults: セッション設定
    // ========================================

    public function test_apply_session_defaults_caps_a_longer_lifetime(): void
    {
        // ConfigHelper reads the stored value only on an installed site.
        config(['app.installed' => true]);
        ConfigHelper::setSessionLifetime(600);
        ConfigHelper::setSessionEncrypt(false);

        $this->service->applySessionDefaults();

        $this->assertEquals(120, ConfigHelper::getSessionLifetime());
        $this->assertFalse(ConfigHelper::getSessionEncrypt());
    }

    public function test_apply_session_defaults_keeps_a_shorter_lifetime_and_encryption(): void
    {
        config(['app.installed' => true]);
        ConfigHelper::setSessionLifetime(30);
        ConfigHelper::setSessionEncrypt(true);

        $this->service->applySessionDefaults();

        $this->assertEquals(30, ConfigHelper::getSessionLifetime());
        $this->assertTrue(ConfigHelper::getSessionEncrypt());
    }

    // ========================================
    // applyCspDefaults: CSP設定
    // ========================================

    public function test_apply_csp_defaults_sets_correct_values(): void
    {
        $this->service->applyCspDefaults();

        $this->assertEquals('1', $this->securitySettingRepository->get('csp_enabled'));
        $this->assertEquals((string) CspMode::Standard->value, $this->securitySettingRepository->get('csp_mode'));
        $this->assertEquals('1', $this->securitySettingRepository->get('csp_log_violations'));
        $this->assertEquals('1', $this->securitySettingRepository->get('csp_exclude_dev_tools'));
        $this->assertEquals('1', $this->securitySettingRepository->get('csp_blocklist_check_enabled'));
        $this->assertEquals((string) CspBlocklistAction::Warn->value, $this->securitySettingRepository->get('csp_blocklist_action'));
        $this->assertEquals('tracking,malware,phishing,cryptominer', $this->securitySettingRepository->get('csp_blocklist_enabled_categories'));
    }

    public function test_apply_csp_defaults_keeps_a_stricter_mode_and_blocking(): void
    {
        // Strict mode is reserved as the value above Standard; it is not a
        // selectable case yet, so the stored value is written directly.
        $strict = (string) (CspMode::Standard->value + 1);
        $this->securitySettingRepository->set('csp_mode', $strict);
        $this->securitySettingRepository->set('csp_blocklist_action', (string) CspBlocklistAction::Block->value);

        $this->service->applyCspDefaults();

        $this->assertEquals($strict, $this->securitySettingRepository->get('csp_mode'));
        $this->assertEquals((string) CspBlocklistAction::Block->value, $this->securitySettingRepository->get('csp_blocklist_action'));
    }

    public function test_apply_csp_defaults_raises_development_mode_and_a_disabled_csp(): void
    {
        $this->securitySettingRepository->set('csp_mode', (string) CspMode::Development->value);
        $this->securitySettingRepository->set('csp_enabled', '0');

        $this->service->applyCspDefaults();

        $this->assertEquals((string) CspMode::Standard->value, $this->securitySettingRepository->get('csp_mode'));
        $this->assertEquals('1', $this->securitySettingRepository->get('csp_enabled'));
    }

    // ========================================
    // applyExtensionsDefaults
    // ========================================

    public function test_apply_extensions_defaults_raises_the_development_preset_with_its_flags(): void
    {
        $this->securitySettingRepository->set('extension_security_preset', ExtensionSecurityPreset::Development->value);
        $this->securitySettingRepository->set('extension_plugin_max_health_level', (string) ExtensionSecurityLevel::NotVerified->value);
        $this->securitySettingRepository->set('extension_theme_max_health_level', (string) ExtensionSecurityLevel::NotVerified->value);

        $this->service->applyExtensionsDefaults();

        $default = ExtensionSecurityPreset::default();
        $flags = $default->getDefaultSettings();

        $this->assertEquals($default->value, $this->securitySettingRepository->get('extension_security_preset'));
        $this->assertEquals((string) $flags['plugin_max_health_level'], $this->securitySettingRepository->get('extension_plugin_max_health_level'));
        $this->assertEquals((string) $flags['theme_max_health_level'], $this->securitySettingRepository->get('extension_theme_max_health_level'));
        $this->assertEquals($flags['require_signature'] ? '1' : '0', $this->securitySettingRepository->get('extension_require_signature'));
    }

    public function test_apply_extensions_defaults_keeps_other_presets(): void
    {
        $this->securitySettingRepository->set('extension_security_preset', ExtensionSecurityPreset::Strict->value);
        $this->securitySettingRepository->set('extension_require_signature', '1');
        $this->securitySettingRepository->set('extension_audit_max_age_days', '7');

        $this->service->applyExtensionsDefaults();

        $this->assertEquals(ExtensionSecurityPreset::Strict->value, $this->securitySettingRepository->get('extension_security_preset'));
        $this->assertEquals('1', $this->securitySettingRepository->get('extension_require_signature'));
        $this->assertEquals('7', $this->securitySettingRepository->get('extension_audit_max_age_days'));
    }

    // ========================================
    // applyEnvironmentDefaults: 環境設定
    // ========================================

    public function test_apply_environment_defaults_sets_correct_values(): void
    {
        // .envファイルのバックアップ
        $envPath = base_path('.env');
        $originalEnv = file_get_contents($envPath);

        try {
            $this->service->applyEnvironmentDefaults();

            // .envファイルの内容を直接確認（テスト中はconfigが再読み込みされないため）
            $envContent = file_get_contents($envPath);
            $this->assertMatchesRegularExpression('/^APP_ENV=production$/m', $envContent);
            $this->assertMatchesRegularExpression('/^APP_DEBUG=false$/m', $envContent);
        } finally {
            // .envファイルを元に戻す
            file_put_contents($envPath, $originalEnv);
        }
    }

    // ========================================
    // applyMediaDefaults: メディア設定
    // ========================================

    public function test_apply_media_defaults_sets_correct_values(): void
    {
        $this->service->applyMediaDefaults();

        $this->assertEquals('1', $this->mediaSettingRepository->get('mime_validation_enabled'));
        $this->assertEquals('1', $this->mediaSettingRepository->get('svg_sanitization_enabled'));
        $this->assertEquals('1', $this->mediaSettingRepository->get('zip_security_enabled'));
    }

    public function test_apply_media_defaults_overwrites_existing_values(): void
    {
        // セキュリティ機能を無効化した状態から適用
        $this->mediaSettingRepository->set('mime_validation_enabled', '0');
        $this->mediaSettingRepository->set('svg_sanitization_enabled', '0');

        $this->service->applyMediaDefaults();

        $this->assertEquals('1', $this->mediaSettingRepository->get('mime_validation_enabled'));
        $this->assertEquals('1', $this->mediaSettingRepository->get('svg_sanitization_enabled'));
    }
}
