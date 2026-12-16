<?php

/**
 * This file is part of Dixlase.
 *
 * Copyright (C) 2026 exc-D inc.
 * https://exc-d.com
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

namespace Tests\Unit\Presenters\Admin;

use App\Enums\PluginEnableAction;
use App\Presenters\Admin\ExtensionCardPresenter;
use App\Services\SecuritySettingsRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use ReflectionMethod;
use Tests\TestCase;

/**
 * The card's operation status shows "Blocked" only for an extension the
 * activation gate refuses. CSP incompatibility with the current CSP mode does
 * not stop activation, so it is a caution with its own wording (#1228).
 */
class ExtensionCardPresenterOperationStatusTest extends TestCase
{
    use RefreshDatabase;

    private const INLINE_REQUIRED = [
        'status' => 'inline_required',
        'requires_inline_js' => true,
        'requires_inline_css' => false,
    ];

    private const CSP_READY = [
        'status' => 'csp_ready',
        'requires_inline_js' => false,
        'requires_inline_css' => false,
    ];

    protected function setUp(): void
    {
        parent::setUp();
        SecuritySettingsRegistry::clearCache();
        // Standard CSP mode: an extension that needs inline JS is not
        // compatible with it.
        SecuritySettingsRegistry::set('csp_mode', 1);
    }

    /**
     * @param  array<string, mixed>  $cspCompatibility
     * @return array{status: string, key: string, label: string}
     */
    private function operationStatus(array $cspCompatibility, PluginEnableAction $action): array
    {
        $method = new ReflectionMethod(ExtensionCardPresenter::class, 'computeOperationStatus');

        return $method->invoke(null, $cspCompatibility, 'healthy', '2026-12-01 00:00:00', $action);
    }

    public function test_csp_incompatible_extension_is_caution_not_blocked(): void
    {
        $status = $this->operationStatus(self::INLINE_REQUIRED, PluginEnableAction::Allowed);

        $this->assertSame('caution', $status['status']);
        $this->assertSame('csp_caution', $status['key']);
        $this->assertSame(__('admin/settings/plugins/index.operation_status.csp_caution'), $status['label']);
    }

    public function test_csp_incompatible_extension_with_health_warning_keeps_csp_wording(): void
    {
        $status = $this->operationStatus(self::INLINE_REQUIRED, PluginEnableAction::WarningRequired);

        $this->assertSame('caution', $status['status']);
        $this->assertSame('csp_caution', $status['key']);
    }

    public function test_blocked_only_when_activation_is_refused(): void
    {
        $status = $this->operationStatus(self::CSP_READY, PluginEnableAction::Blocked);

        $this->assertSame('blocked', $status['status']);
        $this->assertSame('blocked', $status['key']);
    }

    public function test_refused_activation_stays_blocked_even_when_csp_incompatible(): void
    {
        $status = $this->operationStatus(self::INLINE_REQUIRED, PluginEnableAction::Blocked);

        $this->assertSame('blocked', $status['status']);
    }

    public function test_csp_compatible_allowed_extension_is_ok(): void
    {
        $status = $this->operationStatus(self::CSP_READY, PluginEnableAction::Allowed);

        $this->assertSame('ok', $status['status']);
        $this->assertSame('ok', $status['key']);
    }

    public function test_health_caution_uses_generic_caution_wording(): void
    {
        $status = $this->operationStatus(self::CSP_READY, PluginEnableAction::AcknowledgementRequired);

        $this->assertSame('caution', $status['status']);
        $this->assertSame('caution', $status['key']);
    }

    public function test_every_status_key_has_a_description_for_plugins_and_themes(): void
    {
        foreach (['en', 'ja'] as $locale) {
            foreach (['plugins', 'themes'] as $type) {
                foreach (['ok', 'caution', 'csp_caution', 'blocked', 'unknown'] as $key) {
                    $translationKey = "admin/settings/{$type}/index.operation_status_description.{$key}";
                    $this->assertNotSame(
                        $translationKey,
                        __($translationKey, [], $locale),
                        "Missing {$locale} description for {$type} operation status {$key}.",
                    );
                }
            }
        }
    }
}
