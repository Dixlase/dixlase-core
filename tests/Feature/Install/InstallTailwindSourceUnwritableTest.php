<?php

/**
 * This file is part of Dixlase.
 *
 * Copyright (C) 2026 exc-D inc. and Dixlase contributors
 * https://exc-d.com
 *
 * Dixlase is dual-licensed. You may use this file under either:
 *
 *   (a) the GNU Affero General Public License version 3 or later, as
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

namespace Tests\Feature\Install;

use App\Services\Install\InstallRunner;
use App\Services\Tailwind\PluginSourceAggregator;
use ErrorException;
use Illuminate\Support\Facades\Log;
use Mockery;
use Psr\Log\LoggerInterface;
use ReflectionMethod;
use Tests\TestCase;

/**
 * The Tailwind plugin-source file is only an input for a later asset
 * build. Failing to write it used to abort the installation between the
 * migrations and the seeders (#1246).
 */
class InstallTailwindSourceUnwritableTest extends TestCase
{
    public function test_an_unwritable_directory_is_logged_and_does_not_stop_the_run(): void
    {
        $aggregator = Mockery::mock(PluginSourceAggregator::class);
        $aggregator->shouldReceive('regenerate')->once()
            ->andThrow(new ErrorException('file_put_contents(): Permission denied'));
        $this->app->instance(PluginSourceAggregator::class, $aggregator);

        $logger = Mockery::mock(LoggerInterface::class);
        $logger->shouldReceive('warning')->once()->withArgs(
            fn (string $message, array $context): bool => $context['directory'] === base_path('resources/src/common/css')
                && str_contains($context['error'], 'Permission denied')
        );
        Log::shouldReceive('channel')->with('install')->andReturn($logger);

        (new ReflectionMethod(InstallRunner::class, 'generateTailwindPluginSources'))
            ->invoke($this->app->make(InstallRunner::class));
    }

    public function test_the_run_has_no_unguarded_call(): void
    {
        $source = (string) file_get_contents(app_path('Services/Install/InstallRunner.php'));

        $this->assertStringNotContainsString("Artisan::call('dls:tailwind:regenerate-plugin-sources'", $source);
        $this->assertSame(1, substr_count($source, '$this->generateTailwindPluginSources();'));
    }
}
