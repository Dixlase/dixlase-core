<?php

/**
 * This file is part of Dixlase.
 *
 * Copyright (C) 2026 exc-D inc. and Dixlase contributors
 * https://exc-d.com
 *
 * @api Stable API available for plugins/themes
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

namespace Tests\Unit\Services\Security;

use App\Services\Security\EnvSecretProvider;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionClass;
use Tests\TestCase;

/**
 * EnvSecretProvider reads real process environment variables and never
 * Laravel's env() helper, so a secret it finds in development is still found
 * once `php artisan config:cache` has stopped the framework loading `.env`.
 */
class EnvSecretProviderTest extends TestCase
{
    private const KEY = 'DIXLASE_ENV_SECRET_PROVIDER_TEST';

    protected function tearDown(): void
    {
        putenv(self::KEY);
        unset($_ENV[self::KEY], $_SERVER[self::KEY]);

        parent::tearDown();
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function sources(): array
    {
        return ['getenv' => ['getenv'], '$_ENV' => ['env'], '$_SERVER' => ['server']];
    }

    #[DataProvider('sources')]
    public function test_a_value_in_the_process_environment_is_found(string $source): void
    {
        match ($source) {
            'getenv' => putenv(self::KEY.'=from-getenv'),
            'env' => $_ENV[self::KEY] = 'from-getenv',
            'server' => $_SERVER[self::KEY] = 'from-getenv',
        };

        $this->assertSame('from-getenv', (new EnvSecretProvider())->get(self::KEY));
    }

    public function test_getenv_wins_over_the_superglobals(): void
    {
        putenv(self::KEY.'=process');
        $_ENV[self::KEY] = 'env-array';
        $_SERVER[self::KEY] = 'server-array';

        $this->assertSame('process', (new EnvSecretProvider())->get(self::KEY));
    }

    public function test_an_unknown_key_gives_null_or_the_default(): void
    {
        $provider = new EnvSecretProvider();

        $this->assertNull($provider->get(self::KEY));
        $this->assertSame('fallback', $provider->get(self::KEY, 'fallback'));
    }

    public function test_an_empty_value_is_returned_as_set(): void
    {
        putenv(self::KEY.'=');

        $this->assertSame('', (new EnvSecretProvider())->get(self::KEY, 'fallback'));
    }

    public function test_a_non_string_superglobal_entry_is_not_cast(): void
    {
        $_SERVER[self::KEY] = ['not', 'a', 'secret'];

        $this->assertSame('fallback', (new EnvSecretProvider())->get(self::KEY, 'fallback'));
    }

    /**
     * env() is what makes the answer depend on config:cache, so the provider
     * must not grow a call to it back.
     */
    public function test_the_provider_does_not_read_through_env_helper(): void
    {
        $source = (string) file_get_contents((string) (new ReflectionClass(EnvSecretProvider::class))->getFileName());
        $code = preg_replace('#/\*.*?\*/#s', '', $source) ?? '';

        $this->assertDoesNotMatchRegularExpression('/(?<![\w>:$])env\s*\(/', $code);
    }
}
