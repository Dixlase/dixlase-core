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

namespace App\Http\Requests\Admin\Media;

use App\Models\MediaSetting;
use App\Services\Media\MediaUploadLimits;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;

class AdminMediaStoreRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $allowedFileTypes = $this->getAllowedFileTypes();
        $mimes = implode(',', $allowedFileTypes);

        // Supports both multiple file upload (files[]) and single file (file).
        // Each file is held to the size limit for its own type (#1179).
        if ($this->hasFile('files')) {
            $rules = [
                'files' => 'required|array|min:1',
                'files.*' => 'file|mimes:'.$mimes,
            ];

            foreach ((array) $this->file('files') as $index => $file) {
                if ($file instanceof UploadedFile) {
                    $rules['files.'.$index] = 'file|mimes:'.$mimes.'|max:'.$this->maxFileSizeKbFor($file);
                }
            }

            return $rules;
        }

        $file = $this->file('file');
        $maxFileSize = $file instanceof UploadedFile ? $this->maxFileSizeKbFor($file) : $this->getMaxFileSize();

        return [
            'file' => 'required|file|mimes:'.$mimes.'|max:'.$maxFileSize,
        ];
    }

    public function messages()
    {
        $file = $this->file('file');
        $maxFileSize = $file instanceof UploadedFile ? $this->maxFileSizeKbFor($file) : $this->getMaxFileSize();

        $validFile = __('http/requests/admin/media/admin_media_store_request.please_upload_valid_file');
        // With every type switched off, no list of types can be named (#1506)
        $allowedTypes = $this->getAllowedFileTypes() === []
            ? __('http/requests/admin/media/admin_media_store_request.no_file_types_allowed')
            : __('http/requests/admin/media/admin_media_store_request.allowed_file_types_are').implode(', ', $this->allowedTypes()).__('http/requests/admin/media/admin_media_store_request.period');

        $messages = [
            'file.required' => __('http/requests/admin/media/admin_media_store_request.file_is_required'),
            'file.file' => $validFile,
            'file.mimes' => $allowedTypes,
            'file.max' => $this->sizeExceeded($maxFileSize),
            // The upload screen sends files[], so its refusals need the
            // same wording as the single file's (#1180)
            'files.required' => __('http/requests/admin/media/admin_media_store_request.file_is_required'),
            'files.*.file' => $validFile,
            'files.*.mimes' => $allowedTypes,
        ];

        // Each file has the limit of its own type, so each gets its own number
        foreach ((array) $this->file('files') as $index => $upload) {
            if ($upload instanceof UploadedFile) {
                $messages['files.'.$index.'.file'] = $validFile;
                $messages['files.'.$index.'.mimes'] = $allowedTypes;
                $messages['files.'.$index.'.max'] = $this->sizeExceeded($this->maxFileSizeKbFor($upload));
            }
        }

        return $messages;
    }

    /**
     * The "too large" message for a limit given in KB.
     */
    protected function sizeExceeded(int $limitKb): string
    {
        return __('http/requests/admin/media/admin_media_store_request.file_size_exceeds_limit', [
            'maxFileSizeMB' => round($limitKb / 1024),
        ]);
    }

    protected function allowedTypes()
    {
        return json_decode(MediaSetting::where('name', 'allowed_file_types')->value('value'), true);
    }

    /**
     * Get allowed file types from settings
     */
    protected function getAllowedFileTypes(): array
    {
        return app(MediaUploadLimits::class)->allowedFileTypes();
    }

    /**
     * Get max file size from settings (in KB)
     */
    protected function getMaxFileSize(): int
    {
        return app(MediaUploadLimits::class)->maxFileSizeKb();
    }

    /**
     * Size limit for this file's type, from the settings (in KB)
     */
    protected function maxFileSizeKbFor(UploadedFile $file): int
    {
        return app(MediaUploadLimits::class)->maxFileSizeKbFor($file->getClientOriginalExtension());
    }

    /**
     * Record a refused upload, then refuse it.
     *
     * A file that is too large or of a type that is not allowed is an
     * ordinary mistake, already explained on screen. It is kept in the log
     * at info level, so it does not count as a system error and does not
     * mail the administrators (#1181).
     */
    public function failedValidation(\Illuminate\Contracts\Validation\Validator $validator)
    {
        Log::info('Media upload refused by validation', [
            'errors' => $validator->errors()->toArray(),
        ]);

        parent::failedValidation($validator);
    }
}
