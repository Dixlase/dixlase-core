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

namespace App\Http\Requests\Admin\Settings\Systems;

use App\Actions\Api\GenerateApiKeyAction;
use App\Helpers\IpAccessControlHelper;
use App\Models\ApiKey;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class AdminSystemApiGenerateKeyRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // Convert empty strings to null
        $data = [];

        if ($this->rate_limit === '') {
            $data['rate_limit'] = null;
        }

        if ($this->expires_at === '') {
            $data['expires_at'] = null;
        }

        if ($this->description === '') {
            $data['description'] = null;
        }

        if (! empty($data)) {
            $this->merge($data);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:100',
            'environment' => 'required|in:live,test',
            'scopes' => 'nullable|array',
            // A scope the API does not know would be saved silently and only
            // show up later as refused requests.
            'scopes.*' => ['string', Rule::in(array_keys(ApiKey::availableScopes()))],
            // Empty means the default rate limit applies. 0 would refuse every
            // request, so the smallest limit a key can have is 1.
            'rate_limit' => 'nullable|integer|min:1|max:10000',
            'allowed_ips' => 'nullable|string',
            'expires_at' => 'nullable|date|after:today',
            'description' => 'nullable|string|max:500',
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'scopes.*.in' => __('admin/settings/systems/api.invalid_scope'),
        ];
    }

    /**
     * Check every allowed IP entry, split the way GenerateApiKeyAction stores
     * them, and name the entries that are not an IP address or CIDR range.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $raw = $this->input('allowed_ips');

            if (! is_string($raw)) {
                return;
            }

            $invalid = array_values(array_filter(
                GenerateApiKeyAction::parseAllowedIps($raw) ?? [],
                static fn (string $entry): bool => ! IpAccessControlHelper::isValidIpOrCidr($entry),
            ));

            if ($invalid !== []) {
                $validator->errors()->add(
                    'allowed_ips',
                    __('admin/settings/systems/api.invalid_allowed_ips', ['entries' => implode(', ', $invalid)]),
                );
            }
        });
    }
}
