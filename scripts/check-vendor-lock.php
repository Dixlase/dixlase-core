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
 *
 * Standalone script that checks vendor/ holds exactly what composer.lock
 * locks. Exits 0 when it does, 1 when it does not (and says why), 2 when
 * composer.lock cannot be read. Runs without the Laravel framework or
 * Composer, so the deploy can call it before deciding to run Composer.
 *
 * Usage: php scripts/check-vendor-lock.php [--no-dev] [<root>]
 *
 * Why it is needed: the deploy used to run Composer only when composer.lock
 * changed in that run. When an install failed half way, the tree was
 * already at the new tag, so the next run saw an unchanged lock and skipped
 * Composer, leaving the old packages in place while reporting success
 * (#1065). vendor/composer/installed.json is what Composer writes after a
 * successful install, so comparing it with the lock tells whether one is
 * still owed.
 */
$args = array_slice($argv, 1);
$noDev = in_array('--no-dev', $args, true);
$paths = array_values(array_filter($args, fn (string $arg): bool => ! str_starts_with($arg, '--')));
$root = rtrim($paths[0] ?? dirname(__DIR__), '/');

$lock = json_decode((string) @file_get_contents("{$root}/composer.lock"), true);

if (! is_array($lock)) {
    fwrite(STDERR, "Could not read {$root}/composer.lock.\n");
    exit(2);
}

/**
 * Name => "version@reference" for each package in a list.
 *
 * @param  array<int, mixed>  $packages
 * @return array<string, string>
 */
function dls_locked_packages(array $packages): array
{
    $map = [];

    foreach ($packages as $package) {
        if (! is_array($package) || ! isset($package['name'])) {
            continue;
        }

        $reference = $package['dist']['reference'] ?? $package['source']['reference'] ?? '';
        $map[(string) $package['name']] = ($package['version'] ?? '').'@'.$reference;
    }

    ksort($map);

    return $map;
}

$expected = dls_locked_packages(array_merge(
    $lock['packages'] ?? [],
    $noDev ? [] : ($lock['packages-dev'] ?? []),
));

if (! is_file("{$root}/vendor/autoload.php")) {
    echo "vendor/autoload.php is missing.\n";
    exit(1);
}

$installed = json_decode((string) @file_get_contents("{$root}/vendor/composer/installed.json"), true);

if (! is_array($installed)) {
    echo "vendor/composer/installed.json is missing or unreadable.\n";
    exit(1);
}

// Composer 1 wrote a bare list; Composer 2 wraps it in "packages".
$actual = dls_locked_packages(array_is_list($installed) ? $installed : ($installed['packages'] ?? []));

$differences = [];

foreach ($expected as $name => $version) {
    if (! isset($actual[$name])) {
        $differences[] = "{$name}: locked {$version}, not installed";
    } elseif ($actual[$name] !== $version) {
        $differences[] = "{$name}: locked {$version}, installed {$actual[$name]}";
    }
}

foreach (array_diff_key($actual, $expected) as $name => $version) {
    $differences[] = "{$name}: installed {$version}, not locked";
}

if ($differences !== []) {
    echo count($differences)." package(s) in vendor/ differ from composer.lock:\n";
    foreach (array_slice($differences, 0, 20) as $line) {
        echo "  {$line}\n";
    }
    exit(1);
}

echo 'vendor/ matches composer.lock ('.count($expected)." packages).\n";
exit(0);
