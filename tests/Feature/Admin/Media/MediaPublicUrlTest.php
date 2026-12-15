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
 */

namespace Tests\Feature\Admin\Media;

use App\Contracts\Repositories\MediaRepositoryInterface;
use App\DTO\Media\MediaDTO;
use App\Models\Media;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * One public URL for a media item, however its `path` was stored, and the
 * DTO extensions read it through (#1102).
 */
class MediaPublicUrlTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function paths(): array
    {
        return [
            'file name alone' => ['photo.jpg', 'media/photo.jpg'],
            'with the media directory' => ['media/photo.jpg', 'media/photo.jpg'],
            'a name that starts like the directory' => ['media-kit.jpg', 'media/media-kit.jpg'],
        ];
    }

    #[DataProvider('paths')]
    public function test_the_model_builds_one_url_for_both_forms_of_path(string $path, string $stored): void
    {
        $media = Media::factory()->make(['path' => $path]);

        $this->assertSame($stored, $media->storedPath());
        $this->assertSame(asset('storage/'.$stored), $media->publicUrl());
    }

    #[DataProvider('paths')]
    public function test_the_library_card_and_the_picker_show_that_url(string $path, string $stored): void
    {
        $media = Media::factory()->create(['path' => $path, 'type' => 'image/jpeg']);
        $url = asset('storage/'.$stored);

        $this->view('admin.media.partials.card', ['file' => $media])
            ->assertSee('src="'.$url.'"', false)
            ->assertSee('data-media-url="'.$url.'"', false);

        $this->blade('<x-media.picker name="photo" :media="$media" />', ['media' => $media])
            ->assertSee('src="'.$url.'"', false);
    }

    public function test_a_media_item_can_be_read_by_id_as_a_dto(): void
    {
        $media = Media::factory()->create([
            'name' => 'Photo.jpg',
            'path' => 'photo.jpg',
            'type' => 'image/jpeg',
            'alt_text' => 'A harbour at dusk',
            'caption' => '',
            'file_size' => 2048,
            'width' => 800,
            'height' => 600,
        ]);

        $dto = app(MediaRepositoryInterface::class)->findDto($media->id);

        $this->assertInstanceOf(MediaDTO::class, $dto);
        $this->assertSame([
            'id' => $media->id,
            'name' => 'Photo.jpg',
            'url' => asset('storage/media/photo.jpg'),
            'alt' => 'A harbour at dusk',
            'caption' => null,
            'mime' => 'image/jpeg',
            'width' => 800,
            'height' => 600,
            'file_size' => 2048,
        ], $dto->toArray());
        $this->assertSame(json_encode($dto->toArray()), json_encode($dto));
    }

    public function test_a_deleted_or_unknown_item_has_no_dto(): void
    {
        $media = Media::factory()->create();
        $id = $media->id;
        $media->delete();

        $repository = app(MediaRepositoryInterface::class);

        $this->assertNull($repository->findDto($id));
        $this->assertNull($repository->findDto(999999));
    }
}
