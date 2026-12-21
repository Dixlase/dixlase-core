{{--
This file is part of Dixlase.

Copyright (C) 2026 exc-D inc. and Dixlase contributors
https://exc-d.com

This program is free software: you can redistribute it and/or modify
it under the terms of the GNU Affero General Public License as published by
the Free Software Foundation, version 3 of the License.

This program is distributed in the hope that it will be useful,
but WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
GNU Affero General Public License for more details.

You should have received a copy of the GNU Affero General Public License
along with this program. If not, see <https://www.gnu.org/licenses/>.
--}}

@extends('layouts.admin')

@php
    // See cache.blade.php for the CheckMenuAccess contract.
    $viewOnly = ! ($menuEditable ?? true);
    $tooltipText = $viewOnly ? __('common.view_only_action_disabled') : '';
@endphp

@section('content')
<section>
    <h2>{{ __('admin/settings/systems/backup/index.heading') }}</h2>
    <p class="mb-6 text-gray-600 dark:text-gray-300">
        {{ __('admin/settings/systems/backup/index.description') }}
    </p>

    {{-- A backup is being created in the background; the page reloads until it is done (#1323) --}}
    @if($backupRun !== null)
        <div class="mb-6 p-4 rounded-lg border border-blue-200 dark:border-blue-800 bg-blue-50 dark:bg-blue-900/20 text-blue-800 dark:text-blue-200" role="status">
            <p class="font-medium">
                <i class="fas fa-spinner fa-spin mr-2" aria-hidden="true"></i>{{ __('admin/settings/systems/backup/index.run.title') }}
            </p>
            <p class="mt-1 text-sm">{{ __('admin/settings/systems/backup/index.run.message') }}</p>
        </div>
    @endif

    {{-- Create new button --}}
    <div class="mb-6">
        <x-form-button
            type="button"
            variant="primary"
            :label="__('admin/settings/systems/backup/index.create_button')"
            icon="fas fa-plus"
            :disabled="$viewOnly || $backupRun !== null"
            :title="$tooltipText"
            @click="$openModal('createBackupModal')"
        />
    </div>

    {{-- Backup list --}}
    @if($records->isEmpty())
        <div class="bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg p-8 text-center">
            <i class="fas fa-archive text-4xl text-gray-400 dark:text-gray-500 mb-3"></i>
            <p class="text-gray-600 dark:text-gray-400">
                {{ __('admin/settings/systems/backup/index.table.no_records') }}
            </p>
        </div>
    @else
        <x-ui-pagination-controls
            :paginator="$records"
            :perPageOptions="$perPageOptions"
            :currentPerPage="$currentPerPage"
        />

        <div class="overflow-x-auto">
            <table class="min-w-full text-sm border-collapse" aria-label="{{ __('admin/settings/systems/backup/index.table.caption') }}">
                <caption class="sr-only">{{ __('admin/settings/systems/backup/index.table.caption') }}</caption>
                <thead class="bg-gray-100 dark:bg-gray-700">
                    <tr>
                        <th class="px-4 py-2 text-left">{{ __('admin/settings/systems/backup/index.table.created_at') }}</th>
                        <th class="px-4 py-2 text-left">{{ __('admin/settings/systems/backup/index.table.targets') }}</th>
                        <th class="px-4 py-2 text-right">{{ __('admin/settings/systems/backup/index.table.size') }}</th>
                        <th class="px-4 py-2 text-left">{{ __('admin/settings/systems/backup/index.table.status') }}</th>
                        <th class="px-4 py-2 text-left">{{ __('admin/settings/systems/backup/index.table.signature') }}</th>
                        <th class="px-4 py-2 text-left">{{ __('admin/settings/systems/backup/index.table.hash') }}</th>
                        <th class="px-4 py-2 text-right">{{ __('admin/settings/systems/backup/index.table.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($records as $record)
                        <tr>
                            <td class="px-4 py-2 whitespace-nowrap"><x-ui-datetime :value="$record->created_at" format="full" /></td>
                            <td class="px-4 py-2">
                                <div class="flex flex-wrap gap-1">
                                    @foreach($record->targets ?? [] as $target)
                                        <span class="px-2 py-0.5 text-xs rounded bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300">
                                            {{ __('admin/settings/systems/backup/index.targets.' . $target) }}
                                        </span>
                                    @endforeach
                                </div>
                            </td>
                            <td class="px-4 py-2 text-right whitespace-nowrap font-mono text-xs">
                                {{ $record->file_size ? number_format($record->file_size / 1048576, 2) . ' MB' : '-' }}
                            </td>
                            <td class="px-4 py-2">
                                @if($record->status === 'completed')
                                    <span class="px-2 py-0.5 text-xs rounded bg-green-100 dark:bg-green-900 text-green-700 dark:text-green-200">
                                        <i class="fas fa-check mr-1"></i>{{ __('admin/settings/systems/backup/index.statuses.completed') }}
                                    </span>
                                @elseif($record->status === 'failed')
                                    <span class="px-2 py-0.5 text-xs rounded bg-red-100 dark:bg-red-900 text-red-700 dark:text-red-200">
                                        <i class="fas fa-times mr-1"></i>{{ __('admin/settings/systems/backup/index.statuses.failed') }}
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 text-xs rounded bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300">
                                        {{ __('admin/settings/systems/backup/index.statuses.' . $record->status) }}
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-2">
                                @php
                                    $rowSignature = $signatureStatuses[$record->id] ?? 'not_checked';
                                    [$signatureIcon, $signatureColor] = match ($rowSignature) {
                                        'valid' => ['fa-check-circle', 'text-green-600 dark:text-green-400'],
                                        'not_checked' => ['fa-minus-circle', 'text-gray-400 dark:text-gray-500'],
                                        default => ['fa-exclamation-triangle', 'text-yellow-600 dark:text-yellow-400'],
                                    };
                                @endphp
                                <span class="whitespace-nowrap {{ $signatureColor }}" title="{{ __('admin/settings/systems/backup/index.signature_statuses.' . $rowSignature) }}">
                                    <i class="fas {{ $signatureIcon }} mr-1" aria-hidden="true"></i>{{ __('admin/settings/systems/backup/index.signature_labels.' . $rowSignature) }}
                                </span>
                            </td>
                            <td class="px-4 py-2 font-mono text-xs text-gray-500 dark:text-gray-400">
                                {{ $record->hash ? substr($record->hash, 0, 12) . '...' : '-' }}
                            </td>
                            <td class="px-4 py-2 text-right whitespace-nowrap">
                                <div class="flex justify-end gap-3">
                                    <a href="{{ route('admin.settings.systems.backup.show', $record) }}"
                                       class="text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white"
                                       title="{{ __('admin/settings/systems/backup/index.actions.detail') }}">
                                        <i class="fas fa-circle-info"></i>
                                    </a>
                                    @if($record->status === 'completed')
                                        <a href="{{ route('admin.settings.systems.backup.download', $record) }}" data-recent-auth
                                           class="text-indigo-600 hover:text-indigo-800 dark:text-indigo-400 dark:hover:text-indigo-300"
                                           title="{{ __('admin/settings/systems/backup/index.actions.download') }}">
                                            <i class="fas fa-download"></i>
                                        </a>
                                        <button type="button"
                                                @if($viewOnly) disabled @endif
                                                @click="$openModal('restoreBackupModal{{ $record->id }}')"
                                                class="text-amber-600 hover:text-amber-800 dark:text-amber-400 dark:hover:text-amber-300 disabled:opacity-50 disabled:cursor-not-allowed"
                                                title="{{ $viewOnly ? $tooltipText : __('admin/settings/systems/backup/index.actions.restore') }}">
                                            <i class="fas fa-rotate-left"></i>
                                        </button>
                                    @endif
                                    <button type="button"
                                            @if($viewOnly) disabled @endif
                                            @click="$openModal('deleteBackupModal{{ $record->id }}')"
                                            class="text-red-600 hover:text-red-800 dark:text-red-400 dark:hover:text-red-300 disabled:opacity-50 disabled:cursor-not-allowed"
                                            title="{{ $viewOnly ? $tooltipText : __('admin/settings/systems/backup/index.actions.delete') }}">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        {{-- Storage path / file name detail row --}}
                        <tr class="border-b border-gray-200 dark:border-gray-700">
                            <td colspan="7" class="px-4 pt-0 pb-2 text-xs text-gray-500 dark:text-gray-400">
                                <div class="flex flex-wrap gap-x-6 gap-y-1">
                                    <span>
                                        {{ __('admin/settings/systems/backup/index.table.path') }}:
                                        <span class="font-mono">{{ $record->file_path ? dirname($record->file_path) : '-' }}</span>
                                    </span>
                                    <span>
                                        {{ __('admin/settings/systems/backup/index.table.file_name') }}:
                                        <span class="font-mono">{{ $record->file_name ?: '-' }}</span>
                                    </span>
                                </div>
                                @if($record->note)
                                    <div class="mt-1 flex items-start gap-1">
                                        <i class="fas fa-pen-to-square mt-0.5"></i>
                                        <span>{{ \Illuminate\Support\Str::limit($record->note, 120) }}</span>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <x-ui-pagination
            :pagination="[
                'current_page' => $records->currentPage(),
                'last_page' => $records->lastPage(),
                'per_page' => $records->perPage(),
                'total' => $records->total(),
                'from' => $records->firstItem(),
                'to' => $records->lastItem(),
                'has_more_pages' => $records->hasMorePages(),
                'prev_page' => $records->currentPage() > 1 ? $records->currentPage() - 1 : null,
                'next_page' => $records->hasMorePages() ? $records->currentPage() + 1 : null,
            ]"
            route="admin.settings.systems.backup.index"
            :routeParams="request()->except(['page'])"
            :mobilePageRange="0"
            :desktopPageRange="2"
        />
    @endif
</section>
@endsection

@section('modals')
    {{-- Create new modal --}}
    <x-ui-modal
        id="createBackupModal"
        :title="__('admin/settings/systems/backup/index.create_modal.title')"
        :message="__('admin/settings/systems/backup/index.create_modal.message')"
        :confirm-label="__('admin/settings/systems/backup/index.create_modal.confirm_label')"
        :cancel-label="__('admin/settings/systems/backup/index.create_modal.cancel_label')"
        icon-type="info"
        confirm-color="blue"
        form="createBackupForm"
    >
        <form id="createBackupForm"
              action="{{ route('admin.settings.systems.backup.create') }}"
              method="POST"
              class="text-left">
            @csrf

            <div class="mb-4">
                <p class="block text-sm font-medium mb-2 text-gray-700 dark:text-gray-200">
                    {{ __('admin/settings/systems/backup/index.create_modal.targets_label') }}
                </p>
                <div class="space-y-2">
                    @foreach($availableTargets as $target)
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox"
                                   name="targets[]"
                                   value="{{ $target }}"
                                   class="checkbox-common"
                                   @if(in_array($target, $defaultTargets, true)) checked @endif>
                            <span class="text-sm text-gray-700 dark:text-gray-200">
                                {{ __('admin/settings/systems/backup/index.targets.' . $target) }}
                            </span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="mb-2">
                <label for="retentionDaysInput" class="block text-sm font-medium mb-1 text-gray-700 dark:text-gray-200">
                    {{ __('admin/settings/systems/backup/index.create_modal.retention_label') }}
                </label>
                <input type="number"
                       id="retentionDaysInput"
                       name="retention_days"
                       min="1"
                       max="3650"
                       value="{{ old('retention_days', $defaultRetentionDays) }}"
                       class="input-common input-md">
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                    <i class="fas fa-info-circle mr-1"></i>
                    {{ __('admin/settings/systems/backup/index.create_modal.retention_help') }}
                </p>
            </div>
        </form>
    </x-ui-modal>

    {{-- Restore form + restore confirmation modal (completed records only) --}}
    @foreach($records as $record)
        @if($record->status === 'completed')
            @php
                // A backup whose signature does not verify with this site's
                // integrity key is refused unless the confirmation says so (#635).
                $signatureStatus = $signatureStatuses[$record->id] ?? 'not_checked';
                $signatureRefused = ! in_array($signatureStatus, ['valid', 'not_checked'], true);
                $restoreMessage = $signatureRefused
                    ? __('admin/settings/systems/backup/index.restore_modal.unverified_message', ['reason' => __('admin/settings/systems/backup/index.signature_statuses.' . $signatureStatus)])
                    : __('admin/settings/systems/backup/index.restore_modal.message');
                // Only one of database and core source, from another core version (#1322).
                if (isset($versionMismatches[$record->id])) {
                    $restoreMessage = __('admin/settings/systems/backup/index.restore_modal.version_warning', $versionMismatches[$record->id]) . ' ' . $restoreMessage;
                }
            @endphp
            <form id="restoreBackupForm{{ $record->id }}"
                  action="{{ route('admin.settings.systems.backup.restore', $record) }}"
                  method="POST"
                  class="hidden">
                @csrf
                @if($signatureRefused)
                    <input type="hidden" name="allow_unverified_signature" value="1">
                @endif
            </form>

            <x-ui-modal
                id="restoreBackupModal{{ $record->id }}"
                :title="__('admin/settings/systems/backup/index.restore_modal.title')"
                :message="$restoreMessage"
                :confirm-label="$signatureRefused
                    ? __('admin/settings/systems/backup/index.restore_modal.unverified_confirm_label')
                    : __('admin/settings/systems/backup/index.restore_modal.confirm_label')"
                :cancel-label="__('admin/settings/systems/backup/index.restore_modal.cancel_label')"
                icon-type="warning"
                confirm-color="yellow"
                form="restoreBackupForm{{ $record->id }}"
            />
        @endif
    @endforeach

    {{-- Delete form + delete confirmation modal (per record) --}}
    @foreach($records as $record)
        <form id="deleteBackupForm{{ $record->id }}"
              action="{{ route('admin.settings.systems.backup.destroy', $record) }}"
              method="POST"
              class="hidden">
            @csrf
            @method('DELETE')
        </form>

        <x-ui-modal
            id="deleteBackupModal{{ $record->id }}"
            :title="__('admin/settings/systems/backup/index.delete_modal.title')"
            :message="__('admin/settings/systems/backup/index.delete_modal.message')"
            :confirm-label="__('admin/settings/systems/backup/index.delete_modal.confirm_label')"
            :cancel-label="__('admin/settings/systems/backup/index.delete_modal.cancel_label')"
            icon-type="danger"
            confirm-color="red"
            form="deleteBackupForm{{ $record->id }}"
        />
    @endforeach
@endsection
