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

use App\Enums\SettingScope;
use App\Helpers\ConfigHelper;
use App\Models\GlobalSetting;
use App\Models\Site;
use App\Services\Site\SettingDefinition;
use App\Services\Site\SettingDefinitionRegistry;
use App\Services\Site\SettingResolver;
use App\Settings\SecretSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

/**
 * The dls:settings:get command (#1434).
 */
class SettingsGetCommandTest extends TestCase
{
    use RefreshDatabase;

    /** Every registered core setting that holds a secret. */
    private const SECRETS = [
        'captcha_google_enterprise_secret_key',
        'captcha_google_enterprise_site_key',
        'captcha_google_secret_key',
        'captcha_google_site_key',
        'captcha_secret_key',
        'captcha_site_key',
        'captcha_turnstile_secret_key',
        'captcha_turnstile_site_key',
        'mail_password',
        'mail_verification_token',
    ];

    public function test_the_list_shows_every_registered_setting(): void
    {
        $settings = $this->readJson([]);

        $keys = array_column($settings, 'key');
        $registered = array_keys(app(SettingDefinitionRegistry::class)->all());
        sort($registered);
        $this->assertSame($registered, $keys);

        $this->assertSame(0, Artisan::call('dls:settings:get'));
        $this->assertStringContainsString('login_attempt_max_attempts', Artisan::output());
    }

    public function test_one_key_prints_its_value_alone(): void
    {
        $resolver = app(SettingResolver::class);
        $resolver->set('login_attempt_max_attempts', 3);
        $resolver->set('force_ssl', true);
        $resolver->set('admin_login_notice', 'Read the <info>notice</info>');

        $this->assertSame("3\n", $this->readText('login_attempt_max_attempts'));
        $this->assertSame("true\n", $this->readText('force_ssl'));
        $this->assertSame("Read the <info>notice</info>\n", $this->readText('admin_login_notice'));
        $this->assertSame('Read the <info>notice</info>', $this->readJson(['key' => 'admin_login_notice'])['value']);
    }

    public function test_the_source_follows_the_scope_and_the_site(): void
    {
        $second = $this->secondSite();
        $resolver = app(SettingResolver::class);
        GlobalSetting::query()->where('name', 'mail_host')->delete();

        $setting = $this->readJson(['key' => 'mail_host']);
        $this->assertSame(['default', true, 'overridable'], [$setting['source'], $setting['is_default'], $setting['scope']]);

        $resolver->setGlobal('mail_host', 'smtp.global.test');
        $resolver->setForSite('mail_host', 'smtp.second.test', (int) $second->getKey());

        $setting = $this->readJson(['key' => 'mail_host']);
        $this->assertSame(['global', 'smtp.global.test'], [$setting['source'], $setting['value']]);

        foreach (['second', (string) $second->getKey()] as $site) {
            $setting = $this->readJson(['key' => 'mail_host', '--site' => $site]);
            $this->assertSame(['site', 'smtp.second.test'], [$setting['source'], $setting['value']]);
        }
    }

    public function test_a_setting_without_a_stored_value_or_a_default_falls_back_to_config(): void
    {
        app(SettingResolver::class)->delete('recent_auth_minutes');
        config(['security.recent_auth.minutes' => 7]);

        $setting = $this->readJson(['key' => 'recent_auth_minutes']);

        $this->assertSame(['config', 7, false], [$setting['source'], $setting['value'], $setting['is_default']]);

        // Nothing in config either: the value ConfigHelper falls back to
        app(SettingResolver::class)->delete('display_timezone');
        config(['app.display_timezone' => null]);

        $setting = $this->readJson(['key' => 'display_timezone']);

        $this->assertSame(['default', ConfigHelper::getDisplayTimezone(), true], [$setting['source'], $setting['value'], $setting['is_default']]);
        $this->assertNotSame('', $setting['value']);
    }

    public function test_the_secret_settings_are_exactly_the_known_ones(): void
    {
        $registry = new SettingDefinitionRegistry();
        \App\Settings\CoreSettingDefinitions::register($registry);
        \App\Settings\SecuritySettingDefinitions::register($registry);
        \App\Settings\ApiSettingDefinitions::register($registry);
        \App\Settings\BackupSettingDefinitions::register($registry);

        $secrets = array_keys(array_filter($registry->all(), SecretSettings::isSecret(...)));
        sort($secrets);

        $this->assertSame(self::SECRETS, $secrets);
    }

    public function test_no_output_contains_a_secret(): void
    {
        $registry = app(SettingDefinitionRegistry::class);
        $registry->register(new SettingDefinition('acme.apiKeys', SettingScope::Global, type: 'array'));
        $registry->register(new SettingDefinition('acme.connection', SettingScope::Global, type: 'array'));
        $resolver = app(SettingResolver::class);
        foreach (self::SECRETS as $key) {
            $resolver->set($key, 'hunter2');
        }
        $resolver->set('acme.apiKeys', ['hunter2']);
        $resolver->set('acme.connection', ['host' => 'acme.test', 'auth' => ['client_secret' => 'hunter2']]);

        foreach ([...self::SECRETS, 'acme.apiKeys'] as $key) {
            $this->assertSame("********\n", $this->readText($key));
            $setting = $this->readJson(['key' => $key]);
            $this->assertSame(['********', true], [$setting['value'], $setting['secret']]);
        }
        $this->assertSame(
            ['host' => 'acme.test', 'auth' => ['client_secret' => '********']],
            $this->readJson(['key' => 'acme.connection'])['value'],
        );

        foreach ([[], ['--json' => true]] as $options) {
            $this->assertSame(0, Artisan::call('dls:settings:get', $options));
            $this->assertStringNotContainsString('hunter2', Artisan::output());
        }

        // A number under a key named after a secret is not one
        $resolver->set('admin_mode_visibilities', ['settings.security.password' => 2]);
        $this->assertSame(['settings.security.password' => 2], $this->readJson(['key' => 'admin_mode_visibilities'])['value']);

        // An empty secret stays visible as not set
        $resolver->set('mail_password', '');
        $this->assertSame("\n", $this->readText('mail_password'));
    }

    public function test_an_unknown_key_or_site_fails(): void
    {
        $this->assertSame(1, Artisan::call('dls:settings:get', ['key' => 'no_such_setting']));
        $this->assertStringContainsString('no_such_setting', Artisan::output());
        $this->assertSame(1, Artisan::call('dls:settings:get', ['--site' => 'no-such-site']));
        $this->assertStringContainsString('no-such-site', Artisan::output());
    }

    /**
     * @param  array<string, string>  $arguments
     * @return array<mixed>
     */
    private function readJson(array $arguments): array
    {
        $this->assertSame(0, Artisan::call('dls:settings:get', [...$arguments, '--json' => true]));

        return json_decode(Artisan::output(), true, 512, JSON_THROW_ON_ERROR);
    }

    private function readText(string $key): string
    {
        $this->assertSame(0, Artisan::call('dls:settings:get', ['key' => $key]));

        return Artisan::output();
    }

    private function secondSite(): Site
    {
        return Site::create([
            'slug' => 'second',
            'name' => 'Second Site',
            'primary_locale' => 'en',
            'timezone' => 'UTC',
            'is_primary' => false,
            'is_active' => true,
        ]);
    }
}
