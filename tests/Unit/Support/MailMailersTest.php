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

namespace Tests\Unit\Support;

use App\Http\Requests\Admin\Settings\Base\AdminBaseMailUpdateRequest;
use App\Http\Requests\Install\InstallMailRequest;
use App\Http\Requests\MailServerRequest;
use App\Support\MailMailers;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The mailer select offers exactly what the requests accept
 */
class MailMailersTest extends TestCase
{
    public function test_the_options_are_the_supported_mailers_with_labels(): void
    {
        $options = MailMailers::options();

        $this->assertSame(MailMailers::KEYS, array_keys($options));
        foreach ($options as $key => $label) {
            $this->assertNotSame("mail-server/config.mailers.{$key}", $label, "{$key} has no label");
        }
    }

    /**
     * @return array<string, array{class-string}>
     */
    public static function requests(): array
    {
        return [
            'mail settings' => [AdminBaseMailUpdateRequest::class],
            'mail tests' => [MailServerRequest::class],
            'installer' => [InstallMailRequest::class],
        ];
    }

    /**
     * @param  class-string  $class
     */
    #[DataProvider('requests')]
    public function test_every_request_takes_the_offered_mailers_and_nothing_else(string $class): void
    {
        $rules = ['mail_mailer' => (new $class())->rules()['mail_mailer']];

        foreach (MailMailers::KEYS as $mailer) {
            $this->assertFalse(Validator::make(['mail_mailer' => $mailer], $rules)->fails(), "{$class} refused {$mailer}");
        }
        foreach (['ses', 'postmark', 'mailgun', 'failover', 'array'] as $mailer) {
            $this->assertTrue(Validator::make(['mail_mailer' => $mailer], $rules)->fails(), "{$class} accepted {$mailer}");
        }
    }
}
