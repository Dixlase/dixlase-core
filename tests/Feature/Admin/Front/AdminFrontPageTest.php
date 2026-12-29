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

/**
 * This file is part of Dixlase.
 *
 * Copyright (C) 2026 exc-D inc.
 * https://exc-d.com
 *
 * フロントページ管理のフィーチャーテスト
 */

namespace Tests\Feature\Admin\Front;

use App\Enums\ContentEditorType;
use App\Enums\ContentStatus;
use App\Enums\ContentStorageType;
use App\Enums\MemberRole;
use App\Enums\MemberStatus;
use App\Http\Middleware\EnsureEmailIsVerified;
use App\Models\FrontPage;
use App\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

class AdminFrontPageTest extends TestCase
{
    use RefreshDatabase;

    private Member $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(EnsureEmailIsVerified::class);

        // 管理画面のビューネームスペースを登録
        $adminTheme = config('themes.admin_theme', 'admin');
        $customFilesDir = base_path(config('custom.custom_files_dir', 'custom'));
        View::addNamespace('admin', [
            base_path("{$customFilesDir}/resources/views/{$adminTheme}"),
            resource_path("views/{$adminTheme}"),
        ]);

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

    // =========================================================
    // Index
    // =========================================================

    public function test_index_shows_empty_state_when_no_content(): void
    {
        $response = $this->actingAs($this->admin, 'member')
            ->get(route('admin.front.index'));

        $response->assertOk();
        $response->assertViewIs('admin::front.index');
        $response->assertViewHas('frontPage', null);
    }

    public function test_index_shows_content_info_when_content_exists(): void
    {
        FrontPage::create([
            'page_type' => 'main_content',
            'lang' => 'en',
            'content' => '<h1>Test</h1>',
            'editor_type' => ContentEditorType::HTML,
            'storage_type' => ContentStorageType::DATABASE,
            'status' => ContentStatus::PUBLISHED,
        ]);

        $response = $this->actingAs($this->admin, 'member')
            ->get(route('admin.front.index'));

        $response->assertOk();
        $response->assertViewHas('frontPage');
        $response->assertViewHas('editorTypeLabel');
        $response->assertViewHas('storageTypeLabel');
        $response->assertViewHas('langName');
    }

    // =========================================================
    // Create
    // =========================================================

    public function test_create_form_is_accessible(): void
    {
        $response = $this->actingAs($this->admin, 'member')
            ->get(route('admin.front.create'));

        $response->assertOk();
        $response->assertViewIs('admin::front.create');
        $response->assertViewHas('languages');
        $response->assertViewHas('editorCardOptions');
        $response->assertViewHas('editorOptions');
        $response->assertViewHas('storageOptions');
        $response->assertViewHas('templates');
        // The shared editor, with the preview and the CSS / JS tabs.
        $response->assertSee('x-data="contentEditor"', false);
        $response->assertSee('x-ref="previewIframe"', false);
        $response->assertSee('name="custom_css"', false);
    }

    public function test_create_redirects_to_edit_when_content_exists(): void
    {
        FrontPage::create([
            'page_type' => 'main_content',
            'lang' => 'en',
            'content' => '<h1>Test</h1>',
            'editor_type' => ContentEditorType::HTML,
            'storage_type' => ContentStorageType::DATABASE,
            'status' => ContentStatus::PUBLISHED,
        ]);

        $response = $this->actingAs($this->admin, 'member')
            ->get(route('admin.front.create'));

        $response->assertRedirect(route('admin.front.edit'));
    }

    // =========================================================
    // Store
    // =========================================================

    public function test_store_creates_content_with_database_storage(): void
    {
        $response = $this->actingAs($this->admin, 'member')
            ->post(route('admin.front.store'), [
                'lang' => 'en',
                'editor_type' => 'html',
                'storage_type' => 'database',
                'content' => '<h1>Hello World</h1>',
            ]);

        $response->assertRedirect(route('admin.front.edit'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('front_pages', [
            'page_type' => 'main_content',
            'lang' => 'en',
            'content' => '<h1>Hello World</h1>',
            'editor_type' => ContentEditorType::HTML,
            'storage_type' => ContentStorageType::DATABASE,
            'status' => ContentStatus::PUBLISHED,
        ]);
    }

    public function test_store_creates_content_with_file_storage(): void
    {
        Storage::fake('local');

        $response = $this->actingAs($this->admin, 'member')
            ->post(route('admin.front.store'), [
                'lang' => 'en',
                'editor_type' => 'markdown',
                'storage_type' => 'file',
                'content' => '# Hello World',
            ]);

        $response->assertRedirect(route('admin.front.edit'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('front_pages', [
            'page_type' => 'main_content',
            'lang' => 'en',
            'editor_type' => ContentEditorType::MARKDOWN,
            'storage_type' => ContentStorageType::FILE,
        ]);

        Storage::disk('local')->assertExists('core/front/content.md');
    }

    public function test_store_validates_required_fields(): void
    {
        $response = $this->actingAs($this->admin, 'member')
            ->post(route('admin.front.store'), []);

        $response->assertSessionHasErrors(['lang', 'editor_type', 'storage_type']);
    }

    public function test_store_validates_invalid_editor_type(): void
    {
        $response = $this->actingAs($this->admin, 'member')
            ->post(route('admin.front.store'), [
                'lang' => 'en',
                'editor_type' => 'gui',
                'storage_type' => 'database',
            ]);

        $response->assertSessionHasErrors(['editor_type']);
    }

    // =========================================================
    // Edit
    // =========================================================

    public function test_edit_form_shows_content(): void
    {
        FrontPage::create([
            'page_type' => 'main_content',
            'lang' => 'en',
            'content' => '<h1>Test Content</h1>',
            'editor_type' => ContentEditorType::HTML,
            'storage_type' => ContentStorageType::DATABASE,
            'status' => ContentStatus::PUBLISHED,
        ]);

        $response = $this->actingAs($this->admin, 'member')
            ->get(route('admin.front.edit'));

        $response->assertOk();
        $response->assertViewIs('admin::front.edit');
        $response->assertViewHas('frontPage');
        $response->assertViewHas('body', '<h1>Test Content</h1>');
        $response->assertViewHas('editorType', 'html');
    }

    public function test_edit_redirects_to_index_when_no_content(): void
    {
        $response = $this->actingAs($this->admin, 'member')
            ->get(route('admin.front.edit'));

        $response->assertRedirect(route('admin.front.index'));
    }

    // =========================================================
    // Update
    // =========================================================

    public function test_update_saves_content_changes(): void
    {
        FrontPage::create([
            'page_type' => 'main_content',
            'lang' => 'en',
            'content' => '<h1>Old Content</h1>',
            'editor_type' => ContentEditorType::HTML,
            'storage_type' => ContentStorageType::DATABASE,
            'status' => ContentStatus::PUBLISHED,
        ]);

        $response = $this->actingAs($this->admin, 'member')
            ->put(route('admin.front.edit.update'), [
                'storage_type' => 'database',
                'content' => '<h1>New Content</h1>',
            ]);

        $response->assertRedirect(route('admin.front.edit'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('front_pages', [
            'page_type' => 'main_content',
            'content' => '<h1>New Content</h1>',
        ]);
    }

    public function test_update_preserves_storage_type_after_creation(): void
    {
        // 保存形式は初回作成時のみ選択可能。編集時は既存の値が維持されること
        Storage::fake('local');

        FrontPage::create([
            'page_type' => 'main_content',
            'lang' => 'en',
            'content' => '<h1>Test</h1>',
            'editor_type' => ContentEditorType::HTML,
            'storage_type' => ContentStorageType::FILE,
            'status' => ContentStatus::PUBLISHED,
        ]);
        // The file matches the record, so no file change waits and the save
        // is not refused (#1386).
        Storage::disk('local')->put('core/front/content.html', '<h1>Test</h1>');

        $response = $this->actingAs($this->admin, 'member')
            ->put(route('admin.front.edit.update'), [
                'content' => '<h1>Updated</h1>',
            ]);

        $response->assertRedirect(route('admin.front.edit'));

        $this->assertDatabaseHas('front_pages', [
            'page_type' => 'main_content',
            'storage_type' => ContentStorageType::FILE,
            'content' => '<h1>Updated</h1>',
        ]);
    }

    public function test_update_redirects_when_no_content_exists(): void
    {
        $response = $this->actingAs($this->admin, 'member')
            ->put(route('admin.front.edit.update'), [
                'content' => 'test',
            ]);

        $response->assertRedirect(route('admin.front.index'));
    }

    // =========================================================
    // Destroy (Reset)
    // =========================================================

    public function test_destroy_deletes_content(): void
    {
        FrontPage::create([
            'page_type' => 'main_content',
            'lang' => 'en',
            'content' => '<h1>Test</h1>',
            'editor_type' => ContentEditorType::HTML,
            'storage_type' => ContentStorageType::DATABASE,
            'status' => ContentStatus::PUBLISHED,
        ]);

        $response = $this->actingAs($this->admin, 'member')
            ->delete(route('admin.front.destroy'));

        $response->assertRedirect(route('admin.front.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('front_pages', [
            'page_type' => 'main_content',
        ]);
    }

    public function test_destroy_deletes_file_when_file_storage(): void
    {
        Storage::fake('local');

        FrontPage::create([
            'page_type' => 'main_content',
            'lang' => 'en',
            'content' => '# Test',
            'editor_type' => ContentEditorType::MARKDOWN,
            'storage_type' => ContentStorageType::FILE,
            'status' => ContentStatus::PUBLISHED,
        ]);

        Storage::disk('local')->put('core/front/content.md', '# Test');

        $response = $this->actingAs($this->admin, 'member')
            ->delete(route('admin.front.destroy'));

        $response->assertRedirect(route('admin.front.index'));
        $response->assertSessionHas('success');

        Storage::disk('local')->assertMissing('core/front/content.md');
        $this->assertDatabaseMissing('front_pages', [
            'page_type' => 'main_content',
        ]);
    }

    public function test_destroy_handles_no_content_gracefully(): void
    {
        $response = $this->actingAs($this->admin, 'member')
            ->delete(route('admin.front.destroy'));

        $response->assertRedirect(route('admin.front.index'));
        $response->assertSessionHas('success');
    }

    // =========================================================
    // Store - JS/CSS (HTML editor)
    // =========================================================

    public function test_store_saves_custom_js_and_css_for_html_editor(): void
    {
        $response = $this->actingAs($this->admin, 'member')
            ->post(route('admin.front.store'), [
                'lang' => 'en',
                'editor_type' => 'html',
                'storage_type' => 'database',
                'content' => '<h1>Hello</h1>',
                'custom_js' => 'console.log("test");',
                'custom_css' => 'body { color: red; }',
            ]);

        $response->assertRedirect(route('admin.front.edit'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('front_pages', [
            'page_type' => 'main_content',
            'editor_type' => ContentEditorType::HTML,
            'custom_js' => 'console.log("test");',
            'custom_css' => 'body { color: red; }',
        ]);
    }

    public function test_store_ignores_custom_js_and_css_for_markdown_editor(): void
    {
        $response = $this->actingAs($this->admin, 'member')
            ->post(route('admin.front.store'), [
                'lang' => 'en',
                'editor_type' => 'markdown',
                'storage_type' => 'database',
                'content' => '# Hello',
                'custom_js' => 'console.log("test");',
                'custom_css' => 'body { color: red; }',
            ]);

        $response->assertRedirect(route('admin.front.edit'));

        $this->assertDatabaseHas('front_pages', [
            'page_type' => 'main_content',
            'editor_type' => ContentEditorType::MARKDOWN,
            'custom_js' => null,
            'custom_css' => null,
        ]);
    }

    public function test_store_saves_js_css_files_for_html_editor_with_file_storage(): void
    {
        Storage::fake('local');

        $response = $this->actingAs($this->admin, 'member')
            ->post(route('admin.front.store'), [
                'lang' => 'en',
                'editor_type' => 'html',
                'storage_type' => 'file',
                'content' => '<h1>Hello</h1>',
                'custom_js' => 'alert("hi");',
                'custom_css' => '.test { display: none; }',
            ]);

        $response->assertRedirect(route('admin.front.edit'));

        Storage::disk('local')->assertExists('core/front/content.html');
        Storage::disk('local')->assertExists('core/front/script.js');
        Storage::disk('local')->assertExists('core/front/style.css');
    }

    // =========================================================
    // Edit - JS/CSS view data
    // =========================================================

    public function test_edit_passes_js_css_for_html_editor(): void
    {
        FrontPage::create([
            'page_type' => 'main_content',
            'lang' => 'en',
            'content' => '<h1>Test</h1>',
            'custom_js' => 'console.log("edit");',
            'custom_css' => 'h1 { color: blue; }',
            'editor_type' => ContentEditorType::HTML,
            'storage_type' => ContentStorageType::DATABASE,
            'status' => ContentStatus::PUBLISHED,
        ]);

        $response = $this->actingAs($this->admin, 'member')
            ->get(route('admin.front.edit'));

        $response->assertOk();
        $response->assertViewHas('isHtmlEditor', true);
        $response->assertViewHas('customJs', 'console.log("edit");');
        $response->assertViewHas('customCss', 'h1 { color: blue; }');
        // The shared editor shows the CSS / JS tabs for HTML.
        $response->assertSee('x-data="contentEditor"', false);
        $response->assertSee('name="custom_css"', false);
        $response->assertSee('name="custom_js"', false);
    }

    public function test_edit_does_not_pass_js_css_for_markdown_editor(): void
    {
        FrontPage::create([
            'page_type' => 'main_content',
            'lang' => 'en',
            'content' => '# Test',
            'editor_type' => ContentEditorType::MARKDOWN,
            'storage_type' => ContentStorageType::DATABASE,
            'status' => ContentStatus::PUBLISHED,
        ]);

        $response = $this->actingAs($this->admin, 'member')
            ->get(route('admin.front.edit'));

        $response->assertOk();
        $response->assertViewHas('isHtmlEditor', false);
        $response->assertViewHas('customJs', null);
        $response->assertViewHas('customCss', null);
        $response->assertSee('x-data="contentEditor"', false);
        $response->assertDontSee('name="custom_css"', false);
    }

    // =========================================================
    // Update - JS/CSS
    // =========================================================

    public function test_update_saves_custom_js_and_css_for_html_editor(): void
    {
        FrontPage::create([
            'page_type' => 'main_content',
            'lang' => 'en',
            'content' => '<h1>Old</h1>',
            'editor_type' => ContentEditorType::HTML,
            'storage_type' => ContentStorageType::DATABASE,
            'status' => ContentStatus::PUBLISHED,
        ]);

        $response = $this->actingAs($this->admin, 'member')
            ->put(route('admin.front.edit.update'), [
                'storage_type' => 'database',
                'content' => '<h1>New</h1>',
                'custom_js' => 'console.log("updated");',
                'custom_css' => 'body { margin: 0; }',
            ]);

        $response->assertRedirect(route('admin.front.edit'));

        $this->assertDatabaseHas('front_pages', [
            'page_type' => 'main_content',
            'content' => '<h1>New</h1>',
            'custom_js' => 'console.log("updated");',
            'custom_css' => 'body { margin: 0; }',
        ]);
    }

    public function test_update_ignores_js_css_for_markdown_editor(): void
    {
        FrontPage::create([
            'page_type' => 'main_content',
            'lang' => 'en',
            'content' => '# Old',
            'editor_type' => ContentEditorType::MARKDOWN,
            'storage_type' => ContentStorageType::DATABASE,
            'status' => ContentStatus::PUBLISHED,
        ]);

        $response = $this->actingAs($this->admin, 'member')
            ->put(route('admin.front.edit.update'), [
                'storage_type' => 'database',
                'content' => '# New',
                'custom_js' => 'should be ignored',
                'custom_css' => 'should be ignored',
            ]);

        $response->assertRedirect(route('admin.front.edit'));

        $frontPage = FrontPage::findByType('main_content');
        $this->assertNull($frontPage->custom_js);
        $this->assertNull($frontPage->custom_css);
    }

    // Note: FILE → DB への切替テストは保存形式の初回固定化により削除。
    // 保存形式の変更は作成時のみ許可され、編集時は既存値が維持される。

    // =========================================================
    // Destroy - JS/CSS files
    // =========================================================

    public function test_destroy_deletes_js_css_files_for_html_editor(): void
    {
        Storage::fake('local');

        FrontPage::create([
            'page_type' => 'main_content',
            'lang' => 'en',
            'content' => '<h1>Test</h1>',
            'custom_js' => 'alert("hi");',
            'custom_css' => '.test {}',
            'editor_type' => ContentEditorType::HTML,
            'storage_type' => ContentStorageType::FILE,
            'status' => ContentStatus::PUBLISHED,
        ]);

        Storage::disk('local')->put('core/front/content.html', '<h1>Test</h1>');
        Storage::disk('local')->put('core/front/script.js', 'alert("hi");');
        Storage::disk('local')->put('core/front/style.css', '.test {}');

        $response = $this->actingAs($this->admin, 'member')
            ->delete(route('admin.front.destroy'));

        $response->assertRedirect(route('admin.front.index'));

        Storage::disk('local')->assertMissing('core/front/content.html');
        Storage::disk('local')->assertMissing('core/front/script.js');
        Storage::disk('local')->assertMissing('core/front/style.css');

        $this->assertDatabaseMissing('front_pages', [
            'page_type' => 'main_content',
        ]);
    }

    // =========================================================
    // Preview
    // =========================================================

    public function test_preview_returns_rendered_html_for_html_editor(): void
    {
        $response = $this->actingAs($this->admin, 'member')
            ->postJson(route('admin.front.preview'), [
                'content' => '<h1>Preview Test</h1>',
                'editor_type' => 'html',
            ]);

        $response->assertOk();
        $response->assertJson(['html' => '<h1>Preview Test</h1>']);
    }

    public function test_preview_returns_rendered_html_for_markdown_editor(): void
    {
        $response = $this->actingAs($this->admin, 'member')
            ->postJson(route('admin.front.preview'), [
                'content' => '# Hello World',
                'editor_type' => 'markdown',
            ]);

        $response->assertOk();
        $response->assertJsonStructure(['html']);
        $this->assertStringContainsString('<h1>Hello World</h1>', $response->json('html'));
    }

    public function test_preview_renders_markdown_ids_and_classes(): void
    {
        $response = $this->actingAs($this->admin, 'member')
            ->postJson(route('admin.front.preview'), [
                'content' => '## Overview {#overview .lead}',
                'editor_type' => 'markdown',
            ]);

        $response->assertOk();
        $this->assertStringContainsString('<h2 class="lead" id="overview">Overview</h2>', $response->json('html'));
    }

    public function test_preview_returns_empty_html_for_empty_content(): void
    {
        $response = $this->actingAs($this->admin, 'member')
            ->postJson(route('admin.front.preview'), [
                'content' => '',
                'editor_type' => 'html',
            ]);

        $response->assertOk();
        $response->assertJson(['html' => '']);
    }

    public function test_preview_returns_empty_html_for_invalid_editor_type(): void
    {
        $response = $this->actingAs($this->admin, 'member')
            ->postJson(route('admin.front.preview'), [
                'content' => '<p>Test</p>',
                'editor_type' => 'invalid',
            ]);

        $response->assertOk();
        $response->assertJson(['html' => '']);
    }

    public function test_edit_passes_preview_url_and_preview_frame_url(): void
    {
        FrontPage::create([
            'page_type' => 'main_content',
            'lang' => 'en',
            'content' => '<h1>Test</h1>',
            'editor_type' => ContentEditorType::HTML,
            'storage_type' => ContentStorageType::DATABASE,
            'status' => ContentStatus::PUBLISHED,
        ]);

        $response = $this->actingAs($this->admin, 'member')
            ->get(route('admin.front.edit'));

        $response->assertOk();
        $response->assertViewHas('previewUrl');
        $response->assertViewHas('previewFrameUrl');
        $response->assertViewHas('editorTypeValue', 'html');
        // The live preview renders on the server, as the page does.
        $response->assertSee('&quot;previewRender&quot;:&quot;server&quot;', false);
    }

    // =========================================================
    // Preview Frame (iframe)
    // =========================================================

    /**
     * Boot the bundled theme the way ThemeServiceProvider does for the active
     * theme: its view namespace *and* the providers theme.json declares.
     *
     * Registering only the namespace renders the theme's Blade with none of
     * its runtime. That passed for as long as the theme happened to declare
     * its helper file in composer.json's autoload.files, because composer
     * then loaded the functions whether or not the provider ever ran; once
     * the theme moved to require_once-ing them from its provider, the same
     * views died with "Call to undefined function
     * dls_onepage_localized_setting()".
     */
    private function bootBundledTheme(): void
    {
        $themePath = base_path('themes/DixlaseOnePage');

        View::addNamespace('themes', [$themePath.'/resources/views']);

        $manifest = json_decode((string) file_get_contents($themePath.'/theme.json'), true);

        foreach ((is_array($manifest) ? $manifest['providers'] ?? [] : []) as $provider) {
            // Assert rather than skip: an unregistrable provider is exactly
            // the failure this helper exists to catch, and ThemeServiceProvider
            // passes over it in silence at runtime. If this trips, the
            // autoloader does not map Themes\<Name>\App\ — run
            // `php scripts/sync-local-autoload.php && composer dump-autoload`.
            $this->assertTrue(
                is_string($provider) && class_exists($provider),
                "The bundled theme declares {$provider} but it is not autoloadable."
            );
            $this->app->register($provider);
        }
    }

    public function test_preview_frame_requires_authentication(): void
    {
        $response = $this->get(route('admin.front.preview-frame'));

        $response->assertRedirect();
    }

    public function test_preview_frame_returns_themed_page(): void
    {
        $this->bootBundledTheme();

        FrontPage::create([
            'page_type' => 'main_content',
            'lang' => 'en',
            'content' => '<h1>Preview Frame Test</h1>',
            'editor_type' => ContentEditorType::HTML,
            'storage_type' => ContentStorageType::DATABASE,
            'status' => ContentStatus::PUBLISHED,
        ]);

        $response = $this->actingAs($this->admin, 'member')
            ->get(route('admin.front.preview-frame'));

        $response->assertOk();
        $response->assertSee('preview-content-area');
        $response->assertSee('dixlase-preview-update');
        $response->assertSee('dixlase-preview-ready');
    }

    public function test_preview_frame_csp_allows_frame_ancestors_self(): void
    {
        $this->bootBundledTheme();

        FrontPage::create([
            'page_type' => 'main_content',
            'lang' => 'en',
            'content' => '<h1>Test</h1>',
            'editor_type' => ContentEditorType::HTML,
            'storage_type' => ContentStorageType::DATABASE,
            'status' => ContentStatus::PUBLISHED,
        ]);

        $response = $this->actingAs($this->admin, 'member')
            ->get(route('admin.front.preview-frame'));

        $response->assertOk();

        $csp = $response->headers->get('Content-Security-Policy', '');
        if (! empty($csp)) {
            $this->assertStringNotContainsString("frame-ancestors 'none'", $csp);
        }

        $this->assertEquals('SAMEORIGIN', $response->headers->get('X-Frame-Options'));
    }

    public function test_preview_frame_works_without_content(): void
    {
        $this->bootBundledTheme();

        $response = $this->actingAs($this->admin, 'member')
            ->get(route('admin.front.preview-frame'));

        $response->assertOk();
        $response->assertSee('preview-content-area');
    }

    // =========================================================
    // Settings
    // =========================================================

    public function test_settings_page_is_accessible(): void
    {
        $response = $this->actingAs($this->admin, 'member')
            ->get(route('admin.front.settings'));

        $response->assertOk();
        $response->assertViewIs('admin::front.settings');
    }

    public function test_settings_page_shows_the_front_page_display_control(): void
    {
        $response = $this->actingAs($this->admin, 'member')
            ->get(route('admin.front.settings'));

        $response->assertOk();
        $response->assertSee(__('admin/front.settings.front_page_display_label'));
        $response->assertSee('name="front_page_display"', false);
    }

    public function test_update_settings_redirects_with_success(): void
    {
        $response = $this->actingAs($this->admin, 'member')
            ->post(route('admin.front.settings.store'), ['publish_mode' => 'admin', 'front_page_display' => 'theme']);

        $response->assertRedirect(route('admin.front.settings'));
        $response->assertSessionHas('success');
    }
}
