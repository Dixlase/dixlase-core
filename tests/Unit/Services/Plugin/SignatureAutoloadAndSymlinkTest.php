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

namespace Tests\Unit\Services\Plugin;

use App\Services\Plugin\AuthorityPublicKeyResolver;
use App\Services\Plugin\CoreSignatureVerifier;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Two kinds of file the application loads used to fall out of the signature
 * comparison: an `autoload.files` entry without a PHP extension, once the
 * unsigned .gitignore excluded it, and anything below a symlinked directory,
 * which the walk never descended.
 *
 * Fixtures live under storage/framework/testing, never in plugins/.
 */
class SignatureAutoloadAndSymlinkTest extends TestCase
{
    private string $plugin;

    private string $outside;

    protected function setUp(): void
    {
        parent::setUp();

        $id = uniqid();
        $this->plugin = storage_path('framework/testing/signed-plugin-'.$id);
        $this->outside = storage_path('framework/testing/outside-'.$id);
        File::ensureDirectoryExists($this->plugin.'/app');
        File::ensureDirectoryExists($this->plugin.'/lib');
        File::ensureDirectoryExists($this->outside);
        File::put($this->plugin.'/app/Provider.php', "<?php\n");
        File::put($this->plugin.'/lib/helpers.inc', "<?php function helper() {}\n");
        File::put($this->plugin.'/composer.json', json_encode([
            'name' => 'example/plugin',
            'autoload' => ['files' => ['./lib/helpers.inc']],
        ]));
        File::put($this->plugin.'/.gitignore', "/node_modules\n");
        File::put($this->outside.'/loader.php', "<?php\n");
    }

    protected function tearDown(): void
    {
        foreach ([$this->plugin.'/app/linked', $this->plugin.'/linked', $this->plugin.'/node_modules/pkg'] as $link) {
            if (is_link($link)) {
                unlink($link);
            }
        }
        File::deleteDirectory($this->plugin);
        File::deleteDirectory($this->outside);

        parent::tearDown();
    }

    private function verifier(): CoreSignatureVerifier
    {
        return new class(app(AuthorityPublicKeyResolver::class)) extends CoreSignatureVerifier
        {
            /** @return array<string, string> */
            public function signedFiles(string $path): array
            {
                return $this->collectFileHashes($path);
            }

            /** @return array{valid: bool, mismatched: array<string>, missing: array<string>, extra: array<string>} */
            public function check(string $path, array $expected): array
            {
                return $this->verifyFileHashes($path, $expected);
            }
        };
    }

    public function test_the_untouched_plugin_verifies(): void
    {
        $verifier = $this->verifier();

        $this->assertTrue($verifier->check($this->plugin, $verifier->signedFiles($this->plugin))['valid']);
    }

    public function test_a_changed_non_php_autoload_file_is_reported_even_when_gitignored(): void
    {
        $verifier = $this->verifier();
        $signed = $verifier->signedFiles($this->plugin);

        File::append($this->plugin.'/.gitignore', "lib/helpers.inc\n");
        File::put($this->plugin.'/lib/helpers.inc', "<?php function helper() { return 1; }\n");

        $result = $verifier->check($this->plugin, $signed);

        $this->assertFalse($result['valid']);
        $this->assertContains('lib/helpers.inc', $result['mismatched']);
    }

    public function test_an_added_non_php_autoload_file_is_reported_even_when_gitignored(): void
    {
        $verifier = $this->verifier();
        File::delete($this->plugin.'/lib/helpers.inc');
        $signed = $verifier->signedFiles($this->plugin);

        File::append($this->plugin.'/.gitignore', "lib/helpers.inc\n");
        File::put($this->plugin.'/lib/helpers.inc', "<?php\n");

        $this->assertContains('lib/helpers.inc', $verifier->check($this->plugin, $signed)['extra']);
    }

    public function test_a_gitignored_non_php_file_outside_autoload_stays_out_of_the_comparison(): void
    {
        $verifier = $this->verifier();
        $signed = $verifier->signedFiles($this->plugin);

        File::append($this->plugin.'/.gitignore', "/notes\n");
        File::ensureDirectoryExists($this->plugin.'/notes');
        File::put($this->plugin.'/notes/todo.inc', 'anything');

        $this->assertTrue($verifier->check($this->plugin, $signed)['valid']);
    }

    public function test_a_symlinked_directory_is_reported(): void
    {
        $verifier = $this->verifier();
        $signed = $verifier->signedFiles($this->plugin);

        symlink($this->outside, $this->plugin.'/app/linked');

        $result = $verifier->check($this->plugin, $signed);

        $this->assertFalse($result['valid']);
        $this->assertContains('app/linked', $result['extra']);
    }

    public function test_a_symlinked_directory_is_reported_even_when_gitignored(): void
    {
        $verifier = $this->verifier();
        $signed = $verifier->signedFiles($this->plugin);

        File::append($this->plugin.'/.gitignore', "/linked\n");
        symlink($this->outside, $this->plugin.'/linked');

        $this->assertContains('linked', $verifier->check($this->plugin, $signed)['extra']);
    }

    public function test_a_symlinked_directory_in_node_modules_stays_out_of_the_comparison(): void
    {
        $verifier = $this->verifier();
        $signed = $verifier->signedFiles($this->plugin);

        File::ensureDirectoryExists($this->plugin.'/node_modules');
        symlink($this->outside, $this->plugin.'/node_modules/pkg');

        $this->assertTrue($verifier->check($this->plugin, $signed)['valid']);
    }
}
