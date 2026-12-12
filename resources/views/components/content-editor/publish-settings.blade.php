{{--
This file is part of Dixlase.

Copyright (C) 2026 exc-D inc. and Dixlase contributors
https://exc-d.com

@api Available for plugins/themes as <x-content-editor.publish-settings />

Dixlase is dual-licensed. You may use this file under either:

  (a) the GNU Affero General Public License version 3 or later, as
      published by the Free Software Foundation, together with the
      Dixlase Plugin and Theme Exception (see
      LICENSE-EXCEPTIONS for full exception terms); or

  (b) a commercial license agreement obtained from exc-D inc.
      (see LICENSE-COMMERCIAL, or contact info@dixlase.org).

Unless you have entered into a commercial license agreement, this
file is governed by the AGPL terms below.

This program is free software: you can redistribute it and/or modify
it under the terms of the GNU Affero General Public License as published by
the Free Software Foundation, either version 3 of the License, or
(at your option) any later version.

This program is distributed in the hope that it will be useful,
but WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
GNU Affero General Public License for more details.

You should have received a copy of the GNU Affero General Public License
along with this program. If not, see <https://www.gnu.org/licenses/>.

{{--
The "Publish settings" section of a content editor's right sidebar: the
status, the publish date and, optionally, an end date, inside a
<x-content-editor.sidebar-section> whose summary reads the status (or
"Scheduled: <date>") while it is closed.

The dates are datetime-local fields through <x-form-datetime>, shown in the
site's display timezone (or the viewer's, with context "viewer"). Read them
back with App\Http\Requests\Concerns\ValidatesPublishWindow in the same
context, and test visibility with App\Traits\HasPublishWindow.

status          Current status: a ContentStatus or its slug
statuses        Statuses to offer (ContentStatus or slugs); all by default.
                A status the record already has is always offered, so it
                still reads correctly
publishedAt     Current publish date (stored UTC value, or old() input)
endName         Name of the end-date field; no end date without it
endAt           Current end date
endLabel        Label of the end-date field
endHelp         Help text under the end-date field
draftsOnlyHint  Shown under the status, e.g. for a member who may not publish
context         "site" (default) or "viewer": whose timezone the dates use
statusName / publishedAtName  Field names, "status" / "published_at"
title / open / rememberKey / divider  Passed to the sidebar section
--}}

@props([
    'status' => null,
    'statuses' => null,
    'publishedAt' => null,
    'endName' => null,
    'endAt' => null,
    'endLabel' => null,
    'endHelp' => null,
    'draftsOnlyHint' => null,
    'context' => 'site',
    'statusName' => 'status',
    'publishedAtName' => 'published_at',
    'title' => null,
    'open' => true,
    'rememberKey' => null,
    'divider' => true,
])

@php
    $toSlug = fn ($value): ?string => $value instanceof \App\Enums\ContentStatus
        ? $value->slug()
        : (is_string($value) && \App\Enums\ContentStatus::tryFromSlug($value) !== null ? $value : null);

    $currentSlug = $toSlug($status) ?? \App\Enums\ContentStatus::DRAFT->slug();

    $allowed = $statuses === null
        ? array_map(fn ($case) => $case->slug(), \App\Enums\ContentStatus::cases())
        : array_values(array_filter(array_map($toSlug, (array) $statuses)));
    if (! in_array($currentSlug, $allowed, true)) {
        $allowed[] = $currentSlug;
    }

    $options = [];
    foreach (\App\Enums\ContentStatus::cases() as $case) {
        if (in_array($case->slug(), $allowed, true)) {
            $options[$case->slug()] = $case->label();
        }
    }

    $summary = $options[$currentSlug] ?? '';
    if ($currentSlug === \App\Enums\ContentStatus::SCHEDULED->slug() && filled($publishedAt)) {
        $zone = \App\Helpers\DateTimeHelper::fieldTimezone(null, $context);
        $summary = __('components/content-editor.publish_summary_scheduled', [
            'date' => str_replace('T', ' ', (string) \App\Helpers\DateTimeHelper::forInput($publishedAt, $zone)),
        ]);
    }

    $errorFields = array_values(array_filter([$statusName, $publishedAtName, $endName]));
@endphp

<x-content-editor.sidebar-section
    :title="$title ?? __('components/content-editor.publish_section')"
    icon="fas fa-calendar-check"
    :open="$open"
    :summary="$summary"
    :errorFields="$errorFields"
    :rememberKey="$rememberKey"
    :divider="$divider"
    {{ $attributes }}
>
    <div>
        <x-form-label :for="$statusName" :text="__('components/content-editor.publish_status')" :required="true" />
        <x-form-select :id="$statusName" :name="$statusName" :options="$options" :value="$currentSlug" />
        <x-form-error :name="$statusName" />
        @if (filled($draftsOnlyHint))
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ $draftsOnlyHint }}</p>
        @endif
    </div>

    <div class="mt-4">
        <x-form-label :for="$publishedAtName" :text="__('components/content-editor.publish_published_at')" />
        <x-form-datetime :name="$publishedAtName" :value="$publishedAt" :context="$context" />
        <x-form-help-text :text="__('components/content-editor.publish_published_at_help')" />
        <x-form-error :name="$publishedAtName" />
    </div>

    @if (filled($endName))
        <div class="mt-4">
            <x-form-label :for="$endName" :text="$endLabel ?? __('components/content-editor.publish_end_at')" />
            <x-form-datetime :name="$endName" :value="$endAt" :context="$context" />
            @if (filled($endHelp))
                <x-form-help-text :text="$endHelp" />
            @endif
            <x-form-error :name="$endName" />
        </div>
    @endif

    {{ $slot }}
</x-content-editor.sidebar-section>
