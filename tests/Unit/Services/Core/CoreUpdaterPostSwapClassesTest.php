<?php

/**
 * This file is part of Dixlase.
 *
 * Copyright (C) 2026 exc-D inc. and Dixlase contributors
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

declare(strict_types=1);

namespace Tests\Unit\Services\Core;

use App\Services\Core\CoreUpdater;
use PhpToken;
use ReflectionClassConstant;
use Tests\TestCase;

/**
 * #614: CoreUpdater replaces the files of the process that runs it. A core
 * class first loaded after applyToLiveTree() would come from the new
 * release while the rest of the process keeps the old one, so every core
 * class the updater refers to is loaded before the swap.
 *
 * This test keeps that list honest: it reads the classes CoreUpdater.php
 * refers to (new, ::, instanceof, catch) and fails when one in the App\
 * namespace is missing from CoreUpdater::POST_SWAP_CLASSES, or when the list
 * names a class the file no longer uses.
 */
class CoreUpdaterPostSwapClassesTest extends TestCase
{
    public function test_every_core_class_the_updater_refers_to_is_preloaded(): void
    {
        $referenced = $this->referencedCoreClasses();
        $preloaded = $this->preloadedClasses();

        $this->assertNotEmpty($referenced);
        $this->assertSame(
            [],
            array_values(array_diff($referenced, $preloaded)),
            'CoreUpdater refers to these core classes but does not load them before the source swap. Add them to POST_SWAP_CLASSES.'
        );
        $this->assertSame(
            [],
            array_values(array_diff($preloaded, $referenced)),
            'POST_SWAP_CLASSES names classes CoreUpdater no longer refers to. Remove them.'
        );
    }

    public function test_every_preloaded_class_exists(): void
    {
        foreach ($this->preloadedClasses() as $class) {
            $this->assertTrue(
                class_exists($class) || interface_exists($class),
                "{$class} in POST_SWAP_CLASSES cannot be loaded; the update would stop before the swap."
            );
        }
    }

    public function test_the_classes_are_loaded_right_before_the_swap(): void
    {
        $source = $this->source();

        $preload = strpos($source, '$this->preloadPostSwapClasses();');
        $apply = strpos($source, '$this->applyToLiveTree($payloadRoot);');

        $this->assertNotFalse($preload, 'update() must call preloadPostSwapClasses().');
        $this->assertNotFalse($apply);
        $this->assertLessThan($apply, $preload, 'The classes must be loaded before the tree is replaced.');
    }

    public function test_the_update_seeder_is_looked_up_after_the_swap(): void
    {
        $this->assertNotContains(
            'Database\Seeders\UpdateSeeder',
            $this->preloadedClasses(),
            'Whether an UpdateSeeder exists is for the new release to decide; it must not be loaded from the old tree.'
        );
    }

    /**
     * @return list<string>
     */
    private function preloadedClasses(): array
    {
        $constant = new ReflectionClassConstant(CoreUpdater::class, 'POST_SWAP_CLASSES');

        /** @var list<string> $classes */
        $classes = $constant->getValue();
        sort($classes);

        return $classes;
    }

    /**
     * Core (App\) classes CoreUpdater.php dereferences, resolved against its
     * namespace and imports.
     *
     * @return list<string>
     */
    private function referencedCoreClasses(): array
    {
        // The list itself is made of ::class references; leave it out, or
        // every entry would count as a use of the class it names.
        $source = (string) preg_replace('/private const POST_SWAP_CLASSES = \[.*?\];/s', '', $this->source(), 1, $removed);
        $this->assertSame(1, $removed, 'POST_SWAP_CLASSES was not found in CoreUpdater.php.');

        $tokens = PhpToken::tokenize($source);
        $namespace = '';
        $imports = [];
        $inClass = false;
        $found = [];

        foreach ($tokens as $i => $token) {
            if ($token->is(T_NAMESPACE)) {
                $namespace = $this->next($tokens, $i)->text;
            } elseif ($token->is(T_CLASS)) {
                $inClass = true;
            } elseif ($token->is(T_USE) && ! $inClass) {
                $name = ltrim($this->next($tokens, $i)->text, '\\');
                $imports[substr((string) strrchr('\\'.$name, '\\'), 1)] = $name;
            }
        }

        foreach ($tokens as $i => $token) {
            if (! $token->is([T_STRING, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED])) {
                continue;
            }
            $beforeIndex = $this->previousIndex($tokens, $i);
            $before = $beforeIndex === null ? null : $tokens[$beforeIndex];
            $after = $this->next($tokens, $i);
            $inCatch = $before?->text === '(' && $beforeIndex !== null
                && ($catchIndex = $this->previousIndex($tokens, $beforeIndex)) !== null
                && $tokens[$catchIndex]->is(T_CATCH);
            $dereferenced = $after?->is(T_DOUBLE_COLON)
                || $before?->is([T_NEW, T_INSTANCEOF])
                || $inCatch;
            if (! $dereferenced || in_array(strtolower($token->text), ['self', 'static', 'parent'], true)) {
                continue;
            }

            $name = $token->text;
            if ($token->is(T_NAME_FULLY_QUALIFIED)) {
                $class = ltrim($name, '\\');
            } else {
                $first = explode('\\', $name)[0];
                $class = isset($imports[$first])
                    ? $imports[$first].substr($name, strlen($first))
                    : $namespace.'\\'.$name;
            }

            if (str_starts_with($class, 'App\\') && $class !== CoreUpdater::class) {
                $found[$class] = true;
            }
        }

        $classes = array_keys($found);
        sort($classes);

        return $classes;
    }

    /**
     * @param  array<int, PhpToken>  $tokens
     */
    private function next(array $tokens, int $index): ?PhpToken
    {
        for ($j = $index + 1; isset($tokens[$j]); $j++) {
            if (! $tokens[$j]->is([T_WHITESPACE, T_COMMENT, T_DOC_COMMENT])) {
                return $tokens[$j];
            }
        }

        return null;
    }

    /**
     * @param  array<int, PhpToken>  $tokens
     */
    private function previousIndex(array $tokens, int $index): ?int
    {
        for ($j = $index - 1; $j >= 0; $j--) {
            if (! $tokens[$j]->is([T_WHITESPACE, T_COMMENT, T_DOC_COMMENT])) {
                return $j;
            }
        }

        return null;
    }

    private function source(): string
    {
        return (string) file_get_contents(app_path('Services/Core/CoreUpdater.php'));
    }
}
