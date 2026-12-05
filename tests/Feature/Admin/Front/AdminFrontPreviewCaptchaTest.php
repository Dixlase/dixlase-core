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

declare(strict_types=1);

namespace Tests\Feature\Admin\Front;

use App\Enums\MemberRole;
use App\Enums\MemberStatus;
use App\Helpers\CaptchaHelper;
use App\Http\Middleware\EnsureEmailIsVerified;
use App\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

/**
 * The front page editor's preview frame draws no CAPTCHA widget (#1152).
 *
 * The frame renders the theme's real front-page partials, so a site that
 * shows an inquiry form on the front page draws the form in the preview too.
 * A preview is never submitted, so the widget would never be verified, and
 * drawing it costs a third-party script, a blocked font and a CSP report on
 * every re-render.
 */
class AdminFrontPreviewCaptchaTest extends TestCase
{
    // shouldShowCaptcha() and the admin routes read the database.
    use RefreshDatabase;

    private const WIDGET = '<div class="cf-turnstile" data-sitekey="test"></div>';

    private Member $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(EnsureEmailIsVerified::class);

        $adminTheme = config('themes.admin_theme', 'admin');
        $customFilesDir = base_path(config('custom.custom_files_dir', 'custom'));
        View::addNamespace('admin', [
            base_path("{$customFilesDir}/resources/views/{$adminTheme}"),
            resource_path("views/{$adminTheme}"),
        ]);

        // The harness loads no theme, so `themes::admin.preview-frame`
        // resolves against the stub the smoke test also uses.
        View::addNamespace('themes', [__DIR__.'/../../../stubs/theme']);

        $_ENV['INSTALLED'] = 'true';
        $_SERVER['INSTALLED'] = 'true';

        $this->admin = Member::create([
            'account_name' => 'testadmin',
            'display_name' => 'Test Admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
            'role' => MemberRole::SUPER_ADMIN,
            'status' => MemberStatus::Active,
        ]);
    }

    protected function tearDown(): void
    {
        $_ENV['INSTALLED'] = 'false';
        $_SERVER['INSTALLED'] = 'false';
        parent::tearDown();
    }

    public function test_the_preview_frame_declares_a_preview_render(): void
    {
        $response = $this->actingAs($this->admin, 'member')
            ->get(route('admin.front.preview-frame'));

        $response->assertOk();

        $this->assertTrue(
            CaptchaHelper::isPreviewRender(),
            'previewFrame() must call CaptchaHelper::markPreviewRender(), '
            .'or the theme draws a CAPTCHA widget that is never verified.',
        );
    }

    /**
     * The assertion above is about an attribute; this one is about what the
     * operator sees. Blade::render() reads the request the route just
     * handled, so the component is asked the same question the theme's
     * partials would have asked while the frame was being built.
     */
    public function test_no_widget_is_drawn_for_that_request(): void
    {
        $this->actingAs($this->admin, 'member')
            ->get(route('admin.front.preview-frame'))
            ->assertOk();

        $html = Blade::render(
            '<x-captcha :enabled="true" :widget="$widget" />',
            ['widget' => self::WIDGET],
        );

        $this->assertStringNotContainsString('cf-turnstile', $html);
    }

    /**
     * The opt-in is request-scoped. If it leaked to an ordinary request the
     * live front page would stop drawing its CAPTCHA, which is the one way
     * this change could do real harm.
     */
    public function test_an_ordinary_admin_screen_declares_nothing(): void
    {
        $this->actingAs($this->admin, 'member')
            ->get(route('admin.front.index'))
            ->assertOk();

        $this->assertFalse(CaptchaHelper::isPreviewRender());

        $html = Blade::render(
            '<x-captcha :enabled="true" :widget="$widget" />',
            ['widget' => self::WIDGET],
        );

        $this->assertStringContainsString('cf-turnstile', $html);
    }
}
