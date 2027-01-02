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

namespace Tests\Unit\Services\Media;

use App\Services\Media\MediaSecurityService;
use App\Services\Media\MediaUploadLimits;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;
use ReflectionProperty;
use Tests\TestCase;

/**
 * Every file type the media screens name can be allowed in the media
 * settings, or is no longer named (Dixlase/dixlase-core#1507).
 */
class MediaFileTypeOptionsTest extends TestCase
{
    public function test_every_size_category_extension_can_be_allowed(): void
    {
        $selectable = config('admin.files.fileExtensions');
        $categories = (new ReflectionProperty(MediaSecurityService::class, 'fileTypeCategories'))
            ->getValue(app(MediaSecurityService::class));

        foreach ($categories as $category => $extensions) {
            foreach ($extensions as $extension) {
                // jpeg has no switch of its own: an allowed jpg accepts it
                $type = $extension === 'jpeg' ? 'jpg' : $extension;
                $this->assertContains($type, $selectable, "{$category} names {$extension}, which the settings cannot allow");
            }
        }
    }

    public function test_an_allowed_jpg_also_accepts_a_jpeg_file(): void
    {
        $file = UploadedFile::fake()->image('photo.jpeg', 32, 32);

        $this->assertTrue(Validator::make(['file' => $file], ['file' => 'mimes:jpg'])->passes());
        $this->assertSame('image', app(MediaSecurityService::class)->getFileCategory('jpeg'));
    }

    /**
     * The file pickers offer .jpeg whenever jpg is allowed (#1579).
     */
    public function test_the_accept_attribute_adds_jpeg_to_an_allowed_jpg(): void
    {
        $this->assertSame('.jpg,.png,.jpeg', MediaUploadLimits::acceptAttribute(['jpg', 'png']));
        $this->assertSame('.jpg,.jpeg', MediaUploadLimits::acceptAttribute(['JPG']));
        $this->assertSame('.jpg,.jpeg', MediaUploadLimits::acceptAttribute(['jpg', 'jpeg']));
        $this->assertSame('.png,.pdf', MediaUploadLimits::acceptAttribute(['png', 'pdf']));
        $this->assertSame('', MediaUploadLimits::acceptAttribute([]));
    }

    /**
     * No audio type can be allowed (#1507), so dls:media:list no longer
     * names one (#1580).
     */
    public function test_the_list_command_names_no_audio_type(): void
    {
        $option = Artisan::all()['dls:media:list']->getDefinition()->getOption('type');

        $this->assertStringNotContainsString('audio', $option->getDescription());
        $this->assertStringContainsString('document', $option->getDescription());
    }

    /**
     * The settings these keys mirrored were removed (#1508), and nothing
     * read the keys (#1580).
     */
    public function test_the_files_config_has_no_unused_keys(): void
    {
        $this->assertArrayNotHasKey('maxFileSize', config('admin.files'));
        $this->assertArrayNotHasKey('generateThumbnails', config('admin.files'));
    }

    public function test_the_media_list_offers_no_audio_filter(): void
    {
        $view = (string) file_get_contents(resource_path('views/admin/media/index.blade.php'));

        $this->assertStringNotContainsString("'audio' =>", $view);
    }

    public function test_the_settings_screen_has_no_tex_warning(): void
    {
        $view = (string) file_get_contents(resource_path('views/admin/media/settings.blade.php'));
        $script = (string) file_get_contents(resource_path('src/admin/media/js/settings.js'));

        $this->assertStringNotContainsString("'tex'", $view);
        $this->assertStringNotContainsString('riskyTypes.tex', $view);
        $this->assertStringNotContainsString("'tex'", $script);

        $controller = (string) file_get_contents(app_path('Http/Controllers/Admin/Media/AdminMediaController.php'));
        $this->assertStringNotContainsString('tex_warning', $controller);
    }
}
