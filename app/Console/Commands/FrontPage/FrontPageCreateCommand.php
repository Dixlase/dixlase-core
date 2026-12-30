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

use App\Actions\FrontPage\CreateFrontPageAction;
use App\Console\Commands\FrontPage\Concerns\WorksWithFrontPage;
use App\Services\Content\ScriptAuthoringPolicy;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Create the front page (#1430) through the action the admin panel uses,
 * with the admin form's rules.
 */
class FrontPageCreateCommand extends Command
{
    use WorksWithFrontPage;

    protected $signature = 'dls:front:create
                            {--lang= : The language of the page (a code from the site\'s languages)}
                            {--editor=markdown : markdown, or html (ADMIN and above)}
                            {--storage=database : database, or file}
                            {--content-file= : The body: a file path, or - for standard input}
                            {--js-file= : Custom JavaScript, for the html editor (a path, or -)}
                            {--css-file= : Custom CSS, for the html editor (a path, or -)}
                            {--as= : The member doing it (ID, e-mail address or account name)}';

    protected $description = 'Create the front page';

    public function handle(): int
    {
        $actor = $this->resolveActor();
        if ($actor === null) {
            return self::FAILURE;
        }

        if ($this->frontPage() !== null) {
            $this->error(__('admin/command/front-page.exists'));

            return self::FAILURE;
        }

        $data = [
            'lang' => (string) $this->option('lang'),
            'editor_type' => (string) $this->option('editor'),
            'storage_type' => (string) $this->option('storage'),
        ];
        foreach (['content' => 'content-file', 'custom_js' => 'js-file', 'custom_css' => 'css-file'] as $key => $option) {
            $text = $this->readOption($option);
            if ($text === false) {
                return self::FAILURE;
            }
            $data[$key] = $text;
        }

        $result = $this->attempt(function () use ($actor, $data) {
            $validated = Validator::make($data, [
                'lang' => ['required', 'string', Rule::in(array_keys(config('language.languages', [])))],
                'editor_type' => ['required', 'string', Rule::in(ScriptAuthoringPolicy::creatableEditorSlugs($actor->getMember()))],
                'storage_type' => ['required', 'string', Rule::in(['database', 'file'])],
                'content' => ['nullable', 'string', 'max:500000'],
                'custom_js' => ['nullable', 'string', 'max:500000'],
                'custom_css' => ['nullable', 'string', 'max:500000'],
            ])->validate();

            return app(CreateFrontPageAction::class)->execute($actor, $validated);
        });

        if ($result === null || ! $result->success) {
            if ($result !== null) {
                $this->error((string) $result->message);
            }

            return self::FAILURE;
        }

        $this->info(__('admin/command/front-page.created', ['lang' => $data['lang']]));

        return self::SUCCESS;
    }
}
