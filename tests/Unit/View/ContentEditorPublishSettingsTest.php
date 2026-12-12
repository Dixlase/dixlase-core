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

use App\Enums\ContentStatus;
use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

/**
 * <x-content-editor.publish-settings> renders the status, the publish date
 * in the display timezone, an optional end date, and the closed summary.
 */
class ContentEditorPublishSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // The form components read the shared error bag, which only the
        // web middleware shares on a real request.
        view()->share('errors', new ViewErrorBag());

        // ConfigHelper reads display_timezone from the database only when
        // INSTALLED is true; phpunit.xml sets it false in all three channels.
        putenv('INSTALLED=true');
        $_ENV['INSTALLED'] = 'true';
        $_SERVER['INSTALLED'] = 'true';

        SiteSetting::setValue('display_timezone', 'Asia/Tokyo');
    }

    protected function tearDown(): void
    {
        SiteSetting::query()->where('name', 'display_timezone')->delete();
        putenv('INSTALLED=false');
        $_ENV['INSTALLED'] = 'false';
        $_SERVER['INSTALLED'] = 'false';

        parent::tearDown();
    }

    public function test_it_renders_the_status_and_the_publish_date_in_the_display_timezone(): void
    {
        app()->setLocale('en');

        $html = Blade::render('<x-content-editor.publish-settings status="published" publishedAt="2026-12-20 01:00:00" />');

        $this->assertStringContainsString('Publish settings', $html);
        $this->assertStringContainsString('name="status"', $html);
        $this->assertMatchesRegularExpression('/<option value="published"\s+selected/', $html);
        $this->assertStringContainsString('name="published_at"', $html);
        $this->assertStringContainsString('value="2026-12-20T10:00"', $html);
        $this->assertStringContainsString('Asia/Tokyo', $html);
        $this->assertStringNotContainsString('End at', $html);
    }

    public function test_a_scheduled_item_summarises_its_date(): void
    {
        app()->setLocale('en');

        $html = Blade::render('<x-content-editor.publish-settings :status="$status" publishedAt="2026-12-20 01:00:00" />', [
            'status' => ContentStatus::SCHEDULED,
        ]);

        $this->assertStringContainsString('Scheduled: 2026-12-20 10:00', $html);
    }

    public function test_the_statuses_can_be_limited_but_the_current_one_stays(): void
    {
        $html = Blade::render('<x-content-editor.publish-settings status="draft" :statuses="[\'draft\']" draftsOnlyHint="Drafts only" />');
        $this->assertStringContainsString('value="draft"', $html);
        $this->assertStringNotContainsString('value="published"', $html);
        $this->assertStringContainsString('Drafts only', $html);

        $live = Blade::render('<x-content-editor.publish-settings status="published" :statuses="[\'draft\']" />');
        $this->assertStringContainsString('value="published"', $live);
        $this->assertStringNotContainsString('value="scheduled"', $live);
    }

    public function test_an_end_date_field_is_named_and_labelled_by_the_caller(): void
    {
        $html = Blade::render('<x-content-editor.publish-settings status="published" endName="list_until" endLabel="List until" endHelp="Drops it from lists" endAt="2026-12-31 15:00:00" />');

        $this->assertStringContainsString('name="list_until"', $html);
        $this->assertStringContainsString('List until', $html);
        $this->assertStringContainsString('Drops it from lists', $html);
        $this->assertStringContainsString('value="2027-01-01T00:00"', $html);
    }

    public function test_japanese_labels(): void
    {
        app()->setLocale('ja');

        $html = Blade::render('<x-content-editor.publish-settings status="draft" />');

        $this->assertStringContainsString('公開設定', $html);
        $this->assertStringContainsString('公開日時', $html);
    }
}
