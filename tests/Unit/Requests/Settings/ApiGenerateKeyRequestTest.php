<?php

/**
 * This file is part of Dixlase.
 *
 * Copyright (C) 2026 exc-D inc.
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

namespace Tests\Unit\Requests\Settings;

use App\Http\Requests\Admin\Settings\Systems\AdminSystemApiGenerateKeyRequest;
use App\Models\ApiKey;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class ApiGenerateKeyRequestTest extends TestCase
{
    private function validate(array $data): \Illuminate\Validation\Validator
    {
        $request = new AdminSystemApiGenerateKeyRequest();

        return Validator::make($data, $request->rules());
    }

    /**
     * Validate the way a real request is: rules, messages and the after hook.
     */
    private function validateRequest(array $data): \Illuminate\Validation\Validator
    {
        $request = AdminSystemApiGenerateKeyRequest::create('/', 'POST', $data);
        $validator = Validator::make($data, $request->rules(), $request->messages());
        $request->withValidator($validator);

        return $validator;
    }

    public function test_valid_data_passes(): void
    {
        $validator = $this->validate([
            'name' => 'My API Key',
            'environment' => 'live',
            'scopes' => ['read:content'],
            'rate_limit' => 1000,
            'expires_at' => now()->addYear()->format('Y-m-d'),
        ]);

        $this->assertTrue($validator->passes());
    }

    public function test_name_is_required(): void
    {
        $validator = $this->validate([
            'environment' => 'live',
        ]);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('name', $validator->errors()->toArray());
    }

    public function test_name_max_100_characters(): void
    {
        $validator = $this->validate([
            'name' => str_repeat('a', 101),
            'environment' => 'live',
        ]);

        $this->assertTrue($validator->fails());
    }

    public function test_environment_must_be_live_or_test(): void
    {
        $validator = $this->validate([
            'name' => 'Key',
            'environment' => 'production',
        ]);

        $this->assertTrue($validator->fails());
    }

    public function test_rate_limit_cannot_exceed_10000(): void
    {
        $validator = $this->validate([
            'name' => 'Key',
            'environment' => 'live',
            'rate_limit' => 10001,
        ]);

        $this->assertTrue($validator->fails());
    }

    public function test_expires_at_must_be_future_date(): void
    {
        $validator = $this->validate([
            'name' => 'Key',
            'environment' => 'live',
            'expires_at' => now()->subDay()->format('Y-m-d'),
        ]);

        $this->assertTrue($validator->fails());
    }

    public function test_description_max_500_characters(): void
    {
        $validator = $this->validate([
            'name' => 'Key',
            'environment' => 'live',
            'description' => str_repeat('a', 501),
        ]);

        $this->assertTrue($validator->fails());
    }

    // #1582: an empty limit means the default one, and 0 would refuse every request

    public function test_rate_limit_zero_is_refused(): void
    {
        $validator = $this->validate([
            'name' => 'Key',
            'environment' => 'live',
            'rate_limit' => 0,
        ]);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('rate_limit', $validator->errors()->toArray());
    }

    public function test_rate_limit_of_one_and_empty_pass(): void
    {
        $this->assertTrue($this->validate(['name' => 'Key', 'environment' => 'live', 'rate_limit' => 1])->passes());
        $this->assertTrue($this->validate(['name' => 'Key', 'environment' => 'live', 'rate_limit' => null])->passes());
    }

    // #1585: scopes and allowed IPs are checked when a key is created

    public function test_every_available_scope_passes(): void
    {
        $validator = $this->validateRequest([
            'name' => 'Key',
            'environment' => 'live',
            'scopes' => array_keys(ApiKey::availableScopes()),
        ]);

        $this->assertTrue($validator->passes());
    }

    public function test_an_unknown_scope_is_refused_by_name(): void
    {
        $validator = $this->validateRequest([
            'name' => 'Key',
            'environment' => 'live',
            'scopes' => [ApiKey::SCOPE_READ_CONTENT, 'content:raed'],
        ]);

        $this->assertTrue($validator->fails());
        $errors = $validator->errors()->toArray();
        $this->assertArrayHasKey('scopes.1', $errors);
        $this->assertArrayNotHasKey('scopes.0', $errors);
        $this->assertStringContainsString('content:raed', $errors['scopes.1'][0]);
    }

    public function test_ip_addresses_and_cidr_ranges_pass(): void
    {
        $validator = $this->validateRequest([
            'name' => 'Key',
            'environment' => 'live',
            'allowed_ips' => '192.168.1.1, 10.0.0.0/8, 2001:db8::1, 2001:db8::/32',
        ]);

        $this->assertTrue($validator->passes());
    }

    public function test_empty_allowed_ips_pass(): void
    {
        $this->assertTrue($this->validateRequest(['name' => 'Key', 'environment' => 'live', 'allowed_ips' => ''])->passes());
        $this->assertTrue($this->validateRequest(['name' => 'Key', 'environment' => 'live'])->passes());
    }

    public function test_invalid_allowed_ips_are_refused_by_name(): void
    {
        $validator = $this->validateRequest([
            'name' => 'Key',
            'environment' => 'live',
            'allowed_ips' => '192.168.1.1, 192.168.1.300, 10.0.0.0/33, example.com',
        ]);

        $this->assertTrue($validator->fails());
        $message = $validator->errors()->first('allowed_ips');
        $this->assertStringContainsString('192.168.1.300', $message);
        $this->assertStringContainsString('10.0.0.0/33', $message);
        $this->assertStringContainsString('example.com', $message);
        $this->assertStringNotContainsString('192.168.1.1,', $message);
    }
}
