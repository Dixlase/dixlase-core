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

namespace App\Console\Commands\FrontPage;

use App\Actions\FrontPage\UpdateFrontPageAction;
use App\Console\Commands\FrontPage\Concerns\WorksWithFrontPage;
use App\Services\Content\FileContentPublisher;
use App\Services\FrontPageContentService;
use App\Services\FrontPageRevisionService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

/**
 * Update the front page's body and custom JS / CSS (#1430) through the
 * action the admin panel uses. The language, editor and storage are fixed
 * at creation, as in the admin panel.
 */
class FrontPageUpdateCommand extends Command
{
    use WorksWithFrontPage;

    protected $signature = 'dls:front:update
                            {--content-file= : The new body: a file path, or - for standard input}
                            {--js-file= : New custom JavaScript, for the html editor (a path, or -); left out keeps the current one}
                            {--css-file= : New custom CSS, for the html editor (a path, or -); left out keeps the current one}
                            {--clear-js : Remove the custom JavaScript}
                            {--clear-css : Remove the custom CSS}
                            {--as= : The member doing it (ID, e-mail address or account name)}';

    protected $description = 'Update the front page';

    public function handle(FrontPageContentService $contentService, FileContentPublisher $publisher): int
    {
        $actor = $this->resolveActor();
        if ($actor === null) {
            return self::FAILURE;
        }

        $page = $this->frontPage();
        if ($page === null) {
            $this->error(__('admin/command/front-page.none'));

            return self::FAILURE;
        }

        // As in the admin panel (#1386): a save while the files hold a
        // change made outside the admin would take it in or lose it
        $publisher->check($page);
        if ($publisher->pendingChanges($page) !== []) {
            $this->error(__('admin/command/front-page.pending_file_changes'));

            return self::FAILURE;
        }

        $content = $this->readOption('content-file');
        if ($content === false) {
            return self::FAILURE;
        }
        if ($content === null) {
            $this->error(__('admin/command/front-page.content_required'));

            return self::FAILURE;
        }

        $data = ['content' => $content];
        foreach (['custom_js' => 'js', 'custom_css' => 'css'] as $key => $kind) {
            $text = $this->option("clear-{$kind}") ? null : $this->readOption("{$kind}-file");
            if ($text === false) {
                return self::FAILURE;
            }
            $data[$key] = ($text === null && ! $this->option("clear-{$kind}")) ? $page->getAttribute($key) : $text;
        }

        $result = $this->attempt(function () use ($actor, $data, $page, $contentService) {
            $validated = Validator::make($data, [
                'content' => ['nullable', 'string', 'max:500000'],
                'custom_js' => ['nullable', 'string', 'max:500000'],
                'custom_css' => ['nullable', 'string', 'max:500000'],
            ])->validate();

            return (new UpdateFrontPageAction($page, $contentService, app(FrontPageRevisionService::class)))->execute($actor, $validated);
        });

        if ($result === null || ! $result->success) {
            if ($result !== null) {
                $this->error((string) $result->message);
            }

            return self::FAILURE;
        }

        $this->info(__('admin/command/front-page.updated'));

        return self::SUCCESS;
    }
}
