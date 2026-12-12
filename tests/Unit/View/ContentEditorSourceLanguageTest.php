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
 */

namespace Tests\Unit\View;

use App\Contracts\I18n\LocaleUrlRouting;
use App\Contracts\TranslationResolver;
use App\Http\Requests\Concerns\ValidatesSourceLanguageChange;
use App\Services\I18n\SourceLanguageChange;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class SourceLanguageProbe extends Model
{
    protected $guarded = [];

    public $exists = true;
}

/**
 * Translations held in memory: [field][locale] => value.
 */
class InMemoryTranslationResolver implements TranslationResolver
{
    /** @var array<string, array<string, mixed>> */
    public array $values = [];

    public function resolve(Model $model, string $field, string $locale): mixed
    {
        return $this->values[$field][$locale] ?? null;
    }

    public function store(Model $model, string $field, mixed $value, string $locale): void
    {
        $this->values[$field][$locale] = $value;
    }

    public function all(Model $model, string $field): array
    {
        return $this->values[$field] ?? [];
    }

    public function exists(Model $model, string $field, string $locale): bool
    {
        return array_key_exists($locale, $this->values[$field] ?? []);
    }

    public function delete(Model $model, string $field, ?string $locale = null): void
    {
        if ($locale === null) {
            unset($this->values[$field]);
        } else {
            unset($this->values[$field][$locale]);
        }
    }

    public function getAvailableLocales(Model $model): array
    {
        return [];
    }

    public function copy(Model $source, Model $target, ?array $fields = null, ?array $locales = null): void {}
}

class SourceLanguageProbeRequest extends FormRequest
{
    use ValidatesSourceLanguageChange;

    public ?Model $probe = null;

    public function check(\Illuminate\Validation\Validator $validator): void
    {
        $this->checkSourceLanguageChange($validator, $this->probe, 'ja', ['title']);
    }
}

/**
 * <x-content-editor.source-language>, its request concern and the service
 * that asks TranslationResolver which languages a record is translated in.
 */
class ContentEditorSourceLanguageTest extends TestCase
{
    private InMemoryTranslationResolver $resolver;

    protected function setUp(): void
    {
        parent::setUp();

        // The form components read the shared error bag, which only the
        // web middleware shares on a real request.
        view()->share('errors', new ViewErrorBag());
        app()->setLocale('en');

        $this->resolver = new InMemoryTranslationResolver();
        app()->instance(TranslationResolver::class, $this->resolver);
    }

    protected function tearDown(): void
    {
        app()->offsetUnset(TranslationResolver::class);
        app()->offsetUnset(LocaleUrlRouting::class);

        parent::tearDown();
    }

    private function multilingual(): void
    {
        app()->instance(LocaleUrlRouting::class, new class implements LocaleUrlRouting
        {
            public function isEnabled(): bool
            {
                return true;
            }
        });
    }

    private function render(array $data): string
    {
        return Blade::render(
            '<x-content-editor.source-language :model="$model" :fields="[\'title\']" :sourceLocale="$sourceLocale" :value="$value" :options="[\'ja\' => \'Japanese\', \'en\' => \'English\']" />',
            $data + ['model' => null, 'sourceLocale' => null, 'value' => null],
        );
    }

    public function test_it_renders_nothing_while_locale_routing_is_off(): void
    {
        $this->assertSame('', trim($this->render(['value' => 'ja'])));
    }

    public function test_on_create_it_shows_the_select_without_a_confirmation(): void
    {
        $this->multilingual();

        $html = $this->render(['value' => 'en']);

        $this->assertStringContainsString('name="lang"', $html);
        $this->assertMatchesRegularExpression('/<option value="en"\s+selected/', $html);
        $this->assertStringNotContainsString('contentSourceLanguage', $html);
        $this->assertStringNotContainsString('confirm_lang_change', $html);
    }

    public function test_on_edit_it_passes_the_translated_locales(): void
    {
        $this->multilingual();
        $this->resolver->values['title']['en'] = 'Hello';

        $html = $this->render(['model' => new SourceLanguageProbe(), 'sourceLocale' => 'ja', 'value' => 'ja']);

        $this->assertStringContainsString('x-data="contentSourceLanguage"', $html);
        $this->assertStringContainsString('data-current="ja"', $html);
        $this->assertStringContainsString('data-translated="en"', $html);
        $this->assertStringContainsString('name="confirm_lang_change"', $html);
    }

    public function test_an_unconfirmed_change_to_an_untranslated_language_is_refused(): void
    {
        $refused = $this->validate(['lang' => 'en']);
        $this->assertTrue($refused->errors()->has('lang'));

        $this->assertFalse($this->validate(['lang' => 'en', 'confirm_lang_change' => '1'])->errors()->has('lang'));
        $this->assertFalse($this->validate(['lang' => 'ja'])->errors()->has('lang'));

        $this->resolver->values['title']['en'] = 'Hello';
        $this->assertFalse($this->validate(['lang' => 'en'])->errors()->has('lang'));
    }

    public function test_move_puts_the_new_languages_translation_under_the_old_one(): void
    {
        $this->resolver->values['title']['en'] = 'Hello';

        app(SourceLanguageChange::class)->move(new SourceLanguageProbe(), ['title'], 'ja', 'en');

        $this->assertSame(['ja' => 'Hello'], $this->resolver->values['title']);
    }

    private function validate(array $input): \Illuminate\Validation\Validator
    {
        $request = SourceLanguageProbeRequest::create('/', 'POST', $input);
        $request->probe = new SourceLanguageProbe();

        $validator = Validator::make($input, ['lang' => ['required', 'string']]);
        $request->check($validator);
        $validator->fails();

        return $validator;
    }
}
