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

namespace Tests\Feature\Console;

use App\Enums\ContentEditorType;
use App\Enums\MemberRole;
use App\Enums\MemberStatus;
use App\Models\AuditLog;
use App\Models\FrontPage;
use App\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * The dls:front:* commands (#1430). Database storage only, so nothing is
 * written outside storage/framework/testing/.
 */
class FrontPageCommandsTest extends TestCase
{
    use RefreshDatabase;

    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dir = storage_path('framework/testing/front-page-'.uniqid());
        File::ensureDirectoryExists($this->dir);
        $this->member('owner', MemberRole::ADMIN);
        $this->member('writer', MemberRole::CONTRIBUTOR);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dir);
        parent::tearDown();
    }

    public function test_create_then_show_then_refuse_a_second_one(): void
    {
        $lang = (string) array_key_first(config('language.languages'));
        $body = $this->file('body.md', '# Welcome');

        $this->assertSame(0, Artisan::call('dls:front:create', ['--lang' => $lang, '--content-file' => $body, '--as' => 'owner']));
        $page = FrontPage::findByType('main_content');
        $this->assertSame('# Welcome', $page->content);
        $this->assertSame(ContentEditorType::MARKDOWN, $page->editor_type);
        $this->assertTrue(AuditLog::where('action', 'front_page.created')->exists());

        Artisan::call('dls:front:show', ['--json' => true]);
        $this->assertSame($lang, json_decode(Artisan::output(), true)['lang']);
        Artisan::call('dls:front:show', ['--content' => true]);
        $this->assertSame('# Welcome', trim(Artisan::output()));

        $this->assertSame(1, Artisan::call('dls:front:create', ['--lang' => $lang, '--content-file' => $body, '--as' => 'owner']));
        $this->assertSame(1, FrontPage::count());
    }

    public function test_create_is_refused_without_permission_or_with_bad_options(): void
    {
        $lang = (string) array_key_first(config('language.languages'));
        $body = $this->file('body.md', 'x');

        $this->assertSame(1, Artisan::call('dls:front:create', ['--lang' => $lang, '--content-file' => $body]));
        $this->assertSame(1, Artisan::call('dls:front:create', ['--lang' => $lang, '--content-file' => $body, '--as' => 'writer']));
        $this->assertSame(1, Artisan::call('dls:front:create', ['--lang' => 'xx', '--content-file' => $body, '--as' => 'owner']));
        $this->assertSame(1, Artisan::call('dls:front:create', ['--lang' => $lang, '--editor' => 'blade', '--content-file' => $body, '--as' => 'owner']));
        $this->assertSame(1, Artisan::call('dls:front:create', ['--lang' => $lang, '--content-file' => $this->dir.'/missing.md', '--as' => 'owner']));
        $this->assertSame(0, FrontPage::count());
    }

    public function test_update_keeps_or_clears_the_custom_code(): void
    {
        $lang = (string) array_key_first(config('language.languages'));
        $this->assertSame(0, Artisan::call('dls:front:create', [
            '--lang' => $lang, '--editor' => 'html', '--as' => 'owner',
            '--content-file' => $this->file('a.html', '<p>A</p>'),
            '--js-file' => $this->file('a.js', 'console.log(1);'),
            '--css-file' => $this->file('a.css', 'p{color:red}'),
        ]));

        $this->assertSame(1, Artisan::call('dls:front:update', ['--as' => 'owner']));

        $this->assertSame(0, Artisan::call('dls:front:update', ['--content-file' => $this->file('b.html', '<p>B</p>'), '--clear-css' => true, '--as' => 'owner']));
        $page = FrontPage::findByType('main_content');
        $this->assertSame('<p>B</p>', $page->content);
        $this->assertSame('console.log(1);', $page->custom_js);
        $this->assertNull($page->custom_css);
        $this->assertTrue(AuditLog::where('action', 'front_page.updated')->exists());
    }

    private function file(string $name, string $text): string
    {
        file_put_contents($this->dir.'/'.$name, $text);

        return $this->dir.'/'.$name;
    }

    private function member(string $name, MemberRole $role): Member
    {
        return Member::create([
            'account_name' => $name,
            'display_name' => ucfirst($name),
            'email' => $name.'@example.com',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
            'role' => $role,
            'status' => MemberStatus::Active,
        ]);
    }
}
