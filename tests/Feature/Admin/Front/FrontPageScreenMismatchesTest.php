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

namespace Tests\Feature\Admin\Front;

use App\Actions\FrontPage\CreateFrontPageAction;
use App\Contracts\Repositories\FrontSettingRepositoryInterface;
use App\DTO\Action\ActionResult;
use App\Enums\ContentEditorType;
use App\Enums\ContentPublishMode;
use App\Enums\ContentStatus;
use App\Enums\ContentStorageType;
use App\Enums\MemberRole;
use App\Enums\MemberStatus;
use App\Enums\Permission;
use App\Enums\PermissionGrantType;
use App\Http\Middleware\EnsureEmailIsVerified;
use App\Models\CustomRole;
use App\Models\CustomRolePermissionOverride;
use App\Models\FrontPage;
use App\Models\Member;
use App\Models\RolePermissionOverride;
use App\Services\Content\FileContentPublisher;
use App\Services\Front\FrontPageDisplayResolver;
use App\Services\PermissionRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

/**
 * Small mismatches on the front page screens (#1538).
 *
 * A refused save is reported as refused, the reset is offered only to a
 * member who may change the page (and still while a file change waits),
 * both screens confirm a reset in the same words, and "Show on file save"
 * cannot be chosen where it would have no effect.
 */
class FrontPageScreenMismatchesTest extends TestCase
{
    use RefreshDatabase;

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

        $_ENV['INSTALLED'] = 'true';
        $_SERVER['INSTALLED'] = 'true';

        Storage::fake('local');

        $this->admin = $this->member('admin', MemberRole::SUPER_ADMIN);
    }

    protected function tearDown(): void
    {
        $_ENV['INSTALLED'] = 'false';
        $_SERVER['INSTALLED'] = 'false';
        parent::tearDown();
    }

    // =========================================================
    // A refused action is not reported as a success
    // =========================================================

    public function test_a_refused_create_is_reported_as_an_error(): void
    {
        $this->mock(CreateFrontPageAction::class, function ($mock): void {
            $mock->shouldReceive('execute')->once()->andReturn(ActionResult::failure('Refused by the action'));
        });

        $response = $this->actingAs($this->admin, 'member')->post(route('admin.front.store'), [
            'lang' => 'en',
            'editor_type' => ContentEditorType::MARKDOWN->slug(),
            'storage_type' => 'database',
            'content' => '# Hello',
        ]);

        $response->assertRedirect(route('admin.front.create'));
        $response->assertSessionHas('error', 'Refused by the action');
        $response->assertSessionMissing('success');
    }

    public function test_a_refused_update_is_reported_as_an_error(): void
    {
        $this->htmlPage('<h1>Old</h1>');

        // A member below administrator who was granted the front page
        // settings may run the update, but not save an HTML body.
        $this->openFrontPageScreensTo(MemberRole::EDITOR, MemberRole::EDITOR);
        $role = CustomRole::create([
            'slug' => 'front-writer',
            'name' => ['en' => 'Front writer'],
            'base_role' => MemberRole::EDITOR,
        ]);
        CustomRolePermissionOverride::create([
            'site_id' => 1,
            'custom_role_id' => $role->id,
            'permission' => Permission::SETTINGS_BASE->value,
            'grant_type' => PermissionGrantType::Grant,
        ]);
        $writer = $this->member('writer', MemberRole::EDITOR);
        $role->assignTo($writer);

        $response = $this->actingAs($writer->fresh(), 'member')->put(route('admin.front.edit.update'), [
            'content' => '<h1>New</h1>',
        ]);

        $response->assertRedirect(route('admin.front.edit'));
        $response->assertSessionHas('error', __('admin/front.edit.script_authoring_denied'));
        $response->assertSessionMissing('success');
        $this->assertDatabaseHas('front_pages', ['page_type' => 'main_content', 'content' => '<h1>Old</h1>']);
    }

    // =========================================================
    // Reset
    // =========================================================

    public function test_the_reset_is_not_offered_to_a_member_who_may_only_view(): void
    {
        $this->htmlPage('<h1>Hello</h1>');
        $this->openFrontPageScreensTo(MemberRole::ADMIN, MemberRole::EDITOR);
        $viewer = $this->member('viewer', MemberRole::EDITOR);

        foreach (['admin.front.index', 'admin.front.edit'] as $route) {
            $this->actingAs($viewer, 'member')->get(route($route))
                ->assertOk()
                ->assertSee(__('common.view_only_page_notice'))
                ->assertDontSee('resetFrontPageModal')
                ->assertDontSee('front-page-reset-form');
        }
    }

    public function test_both_screens_confirm_a_reset_in_the_same_words(): void
    {
        $this->htmlPage('<h1>Hello</h1>');

        foreach (['admin.front.index', 'admin.front.edit'] as $route) {
            $this->actingAs($this->admin, 'member')->get(route($route))
                ->assertOk()
                ->assertSee("\$openModal('resetFrontPageModal')", false)
                ->assertSee(__('admin/front.reset.confirm'))
                ->assertSee('id="front-page-reset-form"', false);
        }
    }

    public function test_the_reset_stays_on_the_edit_screen_while_a_file_change_waits(): void
    {
        $this->actingAs($this->admin, 'member')->post(route('admin.front.store'), [
            'lang' => 'en',
            'editor_type' => ContentEditorType::HTML->slug(),
            'storage_type' => 'file',
            'content' => '<h1>Published</h1>',
        ])->assertRedirect(route('admin.front.edit'));
        Storage::disk('local')->put('core/front/content.html', '<h1>Edited on disk</h1>');
        app(FileContentPublisher::class)->check(FrontPage::findByType('main_content'));

        $response = $this->actingAs($this->admin, 'member')->get(route('admin.front.edit'));

        $response->assertOk();
        $response->assertViewHas('editLocked', true);
        $response->assertDontSee('id="front-page-edit-form"', false);
        $response->assertSee("\$openModal('resetFrontPageModal')", false);
        $response->assertSee('id="front-page-reset-form"', false);
    }

    // =========================================================
    // "Show on file save" outside a local environment
    // =========================================================

    public function test_show_on_file_save_cannot_be_chosen_outside_a_local_environment(): void
    {
        $this->assertFalse(FileContentPublisher::fileSaveModeAvailable());

        $page = $this->actingAs($this->admin, 'member')->get(route('admin.front.settings'));
        $page->assertOk();
        $this->assertMatchesRegularExpression(
            '/<input type="radio"[^>]*value="'.ContentPublishMode::FILE_SAVE->value.'"[^>]*\sdisabled[\s>]/',
            $page->getContent(),
        );
        $this->assertDoesNotMatchRegularExpression(
            '/<input type="radio"[^>]*value="'.ContentPublishMode::ADMIN->value.'"[^>]*\sdisabled[\s>]/',
            $page->getContent(),
        );

        $response = $this->actingAs($this->admin, 'member')->post(route('admin.front.settings.store'), [
            'publish_mode' => ContentPublishMode::FILE_SAVE->value,
            'front_page_display' => FrontPageDisplayResolver::MODE_THEME,
        ]);

        $response->assertSessionHasErrors(['publish_mode' => __('admin/front.settings.file_save_unavailable')]);
        $this->assertNotSame(
            ContentPublishMode::FILE_SAVE->value,
            app(FrontSettingRepositoryInterface::class)->get(FrontPage::PUBLISH_MODE_SETTING),
        );
    }

    public function test_a_site_that_already_holds_show_on_file_save_keeps_it(): void
    {
        app(FrontSettingRepositoryInterface::class)->set(FrontPage::PUBLISH_MODE_SETTING, ContentPublishMode::FILE_SAVE->value);

        $response = $this->actingAs($this->admin, 'member')->post(route('admin.front.settings.store'), [
            'publish_mode' => ContentPublishMode::FILE_SAVE->value,
            'front_page_display' => FrontPageDisplayResolver::MODE_THEME,
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertSessionHas('success');
    }

    // =========================================================
    // Helpers
    // =========================================================

    /**
     * Set the role settings of the master and edit screens, as an
     * administrator would on the role settings screen.
     */
    private function openFrontPageScreensTo(MemberRole $access, MemberRole $view): void
    {
        foreach (['front.index', 'front.edit'] as $key) {
            RolePermissionOverride::setCoreOverride($key, $access->value, $view->value);
        }
        PermissionRegistry::clearCache();
    }

    private function htmlPage(string $content): FrontPage
    {
        return FrontPage::create([
            'page_type' => 'main_content',
            'lang' => 'en',
            'content' => $content,
            'editor_type' => ContentEditorType::HTML,
            'storage_type' => ContentStorageType::DATABASE,
            'status' => ContentStatus::PUBLISHED,
        ]);
    }

    private function member(string $name, MemberRole $role): Member
    {
        return Member::create([
            'account_name' => $name,
            'display_name' => ucfirst($name),
            'email' => "{$name}@example.com",
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
            'role' => $role,
            'status' => MemberStatus::Active,
        ]);
    }
}
