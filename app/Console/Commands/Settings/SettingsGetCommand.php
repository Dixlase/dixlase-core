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

namespace App\Console\Commands\Settings;

use App\Console\Traits\PrintsJson;
use App\Console\Traits\SelectsSite;
use App\Contracts\Site\SiteContextInterface;
use App\Helpers\ConfigHelper;
use App\Models\GlobalSetting;
use App\Models\SiteSetting;
use App\Services\Site\SettingDefinition;
use App\Services\Site\SettingDefinitionRegistry;
use App\Services\Site\SettingResolver;
use App\Settings\SecretSettings;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Symfony\Component\Console\Formatter\OutputFormatter;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Read the registered settings (#1434). Changes nothing and masks secrets.
 *
 * There is no generic counterpart that writes: each settings page validates
 * its input and does its own work after saving, which a generic write would
 * skip.
 *
 * Examples:
 *   php artisan dls:settings:get
 *   php artisan dls:settings:get mail_host --site=2
 *   php artisan dls:settings:get --json
 */
class SettingsGetCommand extends Command
{
    use PrintsJson;
    use SelectsSite;

    /**
     * The settings with no registered default, for which ConfigHelper falls
     * back to config() and then to a value of its own: its getter and the
     * config key it reads.
     */
    private const CONFIG_FALLBACKS = [
        'locale' => ['getAppLocale', 'app.locale'],
        'display_timezone' => ['getDisplayTimezone', 'app.display_timezone'],
        'recent_auth_minutes' => ['getRecentAuthMinutes', 'security.recent_auth.minutes'],
    ];

    protected $signature = 'dls:settings:get
                            {key? : The setting to read (all of them when left out)}
                            {--site= : The site, by slug or ID (the current site when left out)}
                            {--json : Print the settings as JSON}';

    protected $description = 'Show the current value of the settings, with secrets masked';

    public function handle(SettingDefinitionRegistry $registry): int
    {
        if (! $this->selectSite()) {
            return self::FAILURE;
        }

        $key = $this->argument('key');
        if ($key !== null) {
            $definition = $registry->get((string) $key);
            if ($definition === null) {
                $this->error(__('admin/command/settings.unknown_key', ['key' => OutputFormatter::escape((string) $key)]));

                return self::FAILURE;
            }

            $setting = $this->read([$definition])[0];
            if ($this->wantsJson()) {
                $this->printJson($setting);
            } else {
                $this->output->writeln($this->asText($setting['value']), OutputInterface::OUTPUT_RAW);
            }

            return self::SUCCESS;
        }

        $definitions = $registry->all();
        ksort($definitions);
        $settings = $this->read(array_values($definitions));

        if ($this->wantsJson()) {
            $this->printJson($settings);

            return self::SUCCESS;
        }

        $this->table(
            array_map(
                fn (string $column): string => (string) __("admin/command/settings.column_{$column}"),
                ['key', 'scope', 'type', 'value', 'source', 'default'],
            ),
            array_map(fn (array $setting): array => [
                $setting['key'],
                $setting['scope'],
                $setting['type'] ?? '-',
                OutputFormatter::escape(Str::limit(Str::squish($this->asText($setting['value'])), 60)),
                $setting['source'],
                $setting['is_default'] ? 'Y' : '',
            ], $settings),
        );

        return self::SUCCESS;
    }

    /**
     * @param  list<SettingDefinition>  $definitions
     * @return list<array{key: string, scope: string, type: ?string, value: mixed, source: string, is_default: bool, secret: bool}>
     */
    private function read(array $definitions): array
    {
        $resolver = app(SettingResolver::class);
        $names = array_map(fn (SettingDefinition $definition): string => $definition->name, $definitions);
        $onSite = SiteSetting::query()
            ->withoutGlobalScope('belongs_to_site')
            ->where('site_id', app(SiteContextInterface::class)->currentSiteId())
            ->whereIn('name', $names)
            ->pluck('name')
            ->flip();
        $global = GlobalSetting::query()->whereIn('name', $names)->pluck('name')->flip();

        $settings = [];
        foreach ($definitions as $definition) {
            $name = $definition->name;
            $value = $resolver->get($name);
            $source = match (true) {
                $definition->acceptsPerSite() && $onSite->has($name) => 'site',
                $definition->acceptsGlobal() && $global->has($name) => 'global',
                default => 'default',
            };

            if ($value === null && isset(self::CONFIG_FALLBACKS[$name])) {
                [$getter, $configKey] = self::CONFIG_FALLBACKS[$name];
                $value = ConfigHelper::$getter();
                $source = config($configKey) !== null ? 'config' : 'default';
            }

            $settings[] = [
                'key' => $name,
                'scope' => $definition->scope->value,
                'type' => $definition->type,
                'value' => SecretSettings::mask($definition, $value),
                'source' => $source,
                'is_default' => $source === 'default' || $value === $definition->default,
                'secret' => SecretSettings::isSecret($definition),
            ];
        }

        return $settings;
    }

    private function asText(mixed $value): string
    {
        return match (true) {
            is_bool($value) => $value ? 'true' : 'false',
            is_array($value) => (string) json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            default => (string) $value,
        };
    }
}
