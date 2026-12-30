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

namespace Tests\Feature\Install;

use App\Support\Install\InstallRunLock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\Mime\Email;
use Tests\TestCase;

/**
 * The install wizard's test mail carries the site name entered in the wizard.
 *
 * APP_NAME is written only when the install runs, so the test mail used to
 * say "Dixlase" whatever site name had been entered (dixlase-core#1375).
 */
class InstallTestMailSiteNameTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        InstallRunLock::release();

        // The wizard accepts only the mailers the settings can save, so the
        // test posts `log` and points that mailer at an in-memory transport
        // to read the message back.
        config(['mail.mailers.log' => ['transport' => 'array']]);
    }

    protected function tearDown(): void
    {
        InstallRunLock::release();
        parent::tearDown();
    }

    public function test_the_test_mail_uses_the_site_name_from_the_wizard(): void
    {
        config(['app.name' => 'Dixlase']);

        $response = $this->withSession(['install_data' => $this->installSession()])
            ->postJson(route('install.mail.test-send'), $this->mailSettings());

        $response->assertOk()->assertJson(['success' => true]);

        $email = $this->sentEmail();
        $this->assertStringContainsString('[Example Shop]', (string) $email->getSubject());
        $this->assertStringContainsString('Example Shop', (string) $email->getHtmlBody());
        $this->assertSame('Example Shop', $email->getFrom()[0]->getName());
    }

    public function test_the_test_mail_falls_back_to_the_app_name_without_a_site_name(): void
    {
        config(['app.name' => 'Dixlase']);
        $session = $this->installSession();
        unset($session['site_name']);

        $this->withSession(['install_data' => $session])
            ->postJson(route('install.mail.test-send'), $this->mailSettings())
            ->assertOk();

        $this->assertStringContainsString('[Dixlase]', (string) $this->sentEmail()->getSubject());
    }

    /**
     * @return array<string, mixed>
     */
    private function installSession(): array
    {
        return [
            'install_mode' => 1,
            'site_name' => 'Example Shop',
            'admin_account_name' => 'admin',
            'admin_email' => 'admin@example.com',
            'admin_password' => 'password',
            'app_env' => 'production',
            'app_url' => 'https://example.com',
            'admin_url' => 'admin-custom',
            'app_timezone' => 'UTC',
            'force_ssl' => true,
            'db_connection' => 'sqlite',
            'db_host' => null,
            'db_port' => null,
            'db_database' => 'database/database.sqlite',
            'db_username' => null,
            'db_password' => null,
            'preserve_data' => false,
            'mail_connection_tested' => 1,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function mailSettings(): array
    {
        return [
            'mail_mailer' => 'log',
            'mail_host' => 'localhost',
            'mail_port' => 1025,
            'mail_encryption' => '',
            'mail_from_address' => 'noreply@example.com',
        ];
    }

    private function sentEmail(): Email
    {
        $messages = app('mail.manager')->mailer('log')->getSymfonyTransport()->messages();
        $this->assertCount(1, $messages);

        $email = $messages->first()->getOriginalMessage();
        $this->assertInstanceOf(Email::class, $email);

        return $email;
    }
}
