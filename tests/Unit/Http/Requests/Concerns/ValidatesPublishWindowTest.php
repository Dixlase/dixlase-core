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

namespace Tests\Unit\Http\Requests\Concerns;

use App\Http\Requests\Concerns\ValidatesPublishWindow;
use App\Models\SiteSetting;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class PublishWindowProbeRequest extends FormRequest
{
    use ValidatesPublishWindow;

    public function read(array $fields, string $context = 'site'): void
    {
        $this->readPublishWindowDates($fields, null, $context);
    }

    public function rulesFor(?string $end = null, bool $future = false): array
    {
        return $this->publishWindowRules(end: $end, futureWhenScheduled: $future);
    }
}

/**
 * ValidatesPublishWindow reads the datetime-local wall clocks in the site's
 * display timezone and checks them after conversion.
 */
class ValidatesPublishWindowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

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

    public function test_a_wall_clock_is_read_in_the_display_timezone_and_stored_as_utc(): void
    {
        $request = PublishWindowProbeRequest::create('/', 'POST', [
            'published_at' => '2026-12-20T10:00',
            'closed_at' => '',
        ]);

        $request->read(['published_at', 'closed_at', 'absent_at']);

        $this->assertSame('2026-12-20 01:00:00', $request->input('published_at'));
        $this->assertNull($request->input('closed_at'));
        $this->assertFalse($request->has('absent_at'));
    }

    public function test_an_unparseable_value_is_left_for_the_date_rule(): void
    {
        $request = PublishWindowProbeRequest::create('/', 'POST', ['status' => 'draft', 'published_at' => 'not a date']);
        $request->read(['published_at']);

        $this->assertSame('not a date', $request->input('published_at'));
        $this->assertTrue(Validator::make($request->all(), $request->rulesFor())->errors()->has('published_at'));
    }

    public function test_a_scheduled_item_needs_a_date_and_the_end_follows_it(): void
    {
        $rules = (new PublishWindowProbeRequest())->rulesFor('closed_at');

        $this->assertTrue(Validator::make(['status' => 'scheduled', 'published_at' => null], $rules)->fails());
        $this->assertTrue(Validator::make(['status' => 'draft', 'published_at' => null], $rules)->passes());
        $this->assertTrue(Validator::make([
            'status' => 'published',
            'published_at' => '2026-12-20 01:00:00',
            'closed_at' => '2026-12-19 00:00:00',
        ], $rules)->errors()->has('closed_at'));
    }

    public function test_a_scheduled_date_must_lie_ahead_after_conversion(): void
    {
        Carbon::setTestNow('2026-12-20 00:30:00');

        // 09:00 in Tokyo is 00:00 UTC: already past, though the wall clock
        // read as UTC would not be.
        $past = PublishWindowProbeRequest::create('/', 'POST', ['status' => 'scheduled', 'published_at' => '2026-12-20T09:00']);
        $past->read(['published_at']);
        $this->assertTrue(Validator::make($past->all(), $past->rulesFor(future: true))->errors()->has('published_at'));

        $ahead = PublishWindowProbeRequest::create('/', 'POST', ['status' => 'scheduled', 'published_at' => '2026-12-20T10:00']);
        $ahead->read(['published_at']);
        $this->assertTrue(Validator::make($ahead->all(), $ahead->rulesFor(future: true))->passes());

        Carbon::setTestNow();
    }
}
