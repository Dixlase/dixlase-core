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

namespace Tests\Unit\Traits;

use App\Enums\ContentStatus;
use App\Traits\HasPublishWindow;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PublishWindowProbe extends Model
{
    use HasPublishWindow;

    protected $table = 'test_publish_window_probes';

    protected $guarded = [];

    public $timestamps = false;

    protected $casts = [
        'status' => ContentStatus::class,
        'published_at' => 'datetime',
        'closed_at' => 'datetime',
    ];

    protected function publishWindowEndColumn(): ?string
    {
        return 'closed_at';
    }
}

class PublishWindowProbeWithoutEnd extends Model
{
    use HasPublishWindow;

    protected $table = 'test_publish_window_probes';

    protected $guarded = [];

    public $timestamps = false;

    protected $casts = ['published_at' => 'datetime'];
}

/**
 * HasPublishWindow: published or scheduled, publish date passed, end date
 * not reached — the same answer from the model and from the query.
 */
class HasPublishWindowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-12 12:00:00');

        Schema::create('test_publish_window_probes', function ($table) {
            $table->id();
            $table->string('name');
            $table->unsignedTinyInteger('status');
            $table->dateTime('published_at')->nullable();
            $table->dateTime('closed_at')->nullable();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('test_publish_window_probes');
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_the_model_and_the_query_agree(): void
    {
        $cases = [
            'published' => [ContentStatus::PUBLISHED, '2026-12-01 00:00:00', null, true],
            'published-no-date' => [ContentStatus::PUBLISHED, null, null, false],
            'draft' => [ContentStatus::DRAFT, '2026-12-01 00:00:00', null, false],
            'scheduled-due' => [ContentStatus::SCHEDULED, '2026-12-12 11:59:00', null, true],
            'scheduled-later' => [ContentStatus::SCHEDULED, '2026-12-13 00:00:00', null, false],
            'closed' => [ContentStatus::PUBLISHED, '2026-12-01 00:00:00', '2026-12-12 12:00:00', false],
            'closing-later' => [ContentStatus::PUBLISHED, '2026-12-01 00:00:00', '2026-12-31 00:00:00', true],
        ];

        foreach ($cases as $name => [$status, $publishedAt, $closedAt, $visible]) {
            $probe = PublishWindowProbe::create([
                'name' => $name,
                'status' => $status,
                'published_at' => $publishedAt,
                'closed_at' => $closedAt,
            ]);
            $this->assertSame($visible, $probe->fresh()->isCurrentlyVisible(), $name);
        }

        $visibleNames = PublishWindowProbe::query()->currentlyVisible()->orderBy('id')->pluck('name')->all();
        $this->assertSame(['published', 'scheduled-due', 'closing-later'], $visibleNames);
    }

    public function test_without_an_end_column_the_end_date_is_ignored(): void
    {
        PublishWindowProbe::create([
            'name' => 'closed',
            'status' => ContentStatus::PUBLISHED,
            'published_at' => '2026-12-01 00:00:00',
            'closed_at' => '2026-12-02 00:00:00',
        ]);

        $probe = PublishWindowProbeWithoutEnd::query()->firstOrFail();

        $this->assertTrue($probe->isCurrentlyVisible(), 'an integer status is read as ContentStatus');
        $this->assertSame(1, PublishWindowProbeWithoutEnd::query()->currentlyVisible()->count());
    }

    public function test_scheduled_and_past_window_helpers(): void
    {
        $later = new PublishWindowProbe(['status' => ContentStatus::SCHEDULED, 'published_at' => '2026-12-13 00:00:00']);
        $this->assertTrue($later->isScheduledForLater());
        $this->assertFalse($later->isPastPublishWindow());

        $ended = new PublishWindowProbe(['status' => ContentStatus::PUBLISHED, 'published_at' => '2026-12-01 00:00:00', 'closed_at' => '2026-12-11 00:00:00']);
        $this->assertFalse($ended->isScheduledForLater());
        $this->assertTrue($ended->isPastPublishWindow());
    }
}
