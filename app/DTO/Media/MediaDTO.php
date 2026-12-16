<?php

/**
 * This file is part of Dixlase.
 *
 * Copyright (C) 2026 exc-D inc. and Dixlase contributors
 * https://exc-d.com
 *
 * @api Stable API available for plugins/themes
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

namespace App\DTO\Media;

use App\Models\Media;
use JsonSerializable;

/**
 * A media item as extensions see it: where the file is served from and what
 * describes it, without the model's columns
 *
 * Get one with MediaRepositoryInterface::findDto(). toArray() is the shape a
 * media reference has in an API resource's `fields`.
 */
final readonly class MediaDTO implements JsonSerializable
{
    /**
     * @param  string  $name  The uploaded file's name
     * @param  string  $url  Absolute public URL
     * @param  string|null  $alt  Alternative text, null when none was written
     * @param  string  $mime  MIME type, e.g. `image/png`
     * @param  int|null  $width  In pixels; null for anything but a raster image
     * @param  int|null  $height  In pixels; null for anything but a raster image
     * @param  int|null  $fileSize  In bytes
     */
    public function __construct(
        public int $id,
        public string $name,
        public string $url,
        public ?string $alt,
        public ?string $caption,
        public string $mime,
        public ?int $width,
        public ?int $height,
        public ?int $fileSize,
    ) {}

    public static function fromModel(Media $media): self
    {
        return new self(
            id: (int) $media->getKey(),
            name: (string) $media->getAttribute('name'),
            url: $media->publicUrl(),
            alt: self::text($media->getAttribute('alt_text')),
            caption: self::text($media->getAttribute('caption')),
            mime: (string) $media->getAttribute('type'),
            width: self::integer($media->getAttribute('width')),
            height: self::integer($media->getAttribute('height')),
            fileSize: self::integer($media->getAttribute('file_size')),
        );
    }

    /**
     * `image`, `video` or `document`, as the media selector's type filter
     * names them; null for any other file
     */
    public function kind(): ?string
    {
        return match (true) {
            str_starts_with($this->mime, 'image/') => 'image',
            str_starts_with($this->mime, 'video/') => 'video',
            in_array($this->mime, Media::DOCUMENT_MIME_TYPES, true) => 'document',
            default => null,
        };
    }

    /**
     * @return array{id: int, name: string, url: string, alt: string|null, caption: string|null, mime: string, width: int|null, height: int|null, file_size: int|null}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'url' => $this->url,
            'alt' => $this->alt,
            'caption' => $this->caption,
            'mime' => $this->mime,
            'width' => $this->width,
            'height' => $this->height,
            'file_size' => $this->fileSize,
        ];
    }

    /**
     * @return array{id: int, name: string, url: string, alt: string|null, caption: string|null, mime: string, width: int|null, height: int|null, file_size: int|null}
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    private static function text(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? $value : null;
    }

    private static function integer(mixed $value): ?int
    {
        return is_numeric($value) ? (int) $value : null;
    }
}
