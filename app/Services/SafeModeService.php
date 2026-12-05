<?php

/**
 * This file is part of Dixlase.
 *
 * Copyright (C) 2026 exc-D inc. and Dixlase contributors
 * https://exc-d.com
 *
 * Dixlase is dual-licensed. You may use this file under either:
 *
 *   (a) the GNU Affero General Public License version 3 or later, as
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

namespace App\Services;

use App\Enums\SafeMode;
use App\Services\Auth\SignedInMemberResolver;
use Illuminate\Support\Facades\Log;

/**
 * @internal For Core use only. Do not reference from plugins/themes
 *
 * Safe mode management service
 *
 * Manages enabling/disabling of session-based safe mode
 * Operates on session only, no database writes
 *
 * Safe mode is kept in the admin session only: it is turned on from the
 * confirmation page and off from the banner, both admin pages. A front
 * request reads it from there (SignedInMemberResolver::adminSessionValue()),
 * because under the guard-aware driver the front has a session row of its
 * own.
 */
class SafeModeService
{
    /** Session key holding the modes a `?safe=` link asked for, until the member confirms. */
    public const PENDING_SESSION_KEY = 'safe_mode_pending';

    /**
     * Enable the specified safe mode
     */
    public function activate(SafeMode $mode): void
    {
        session([$mode->sessionKey() => true]);

        Log::channel('admin_activity')->warning(__('services/safe_mode_service.safe_mode_enabled').$mode->value, [
            'mode' => $mode->value,
            'user_id' => auth()->id(),
            'user_name' => auth()->user()->name ?? 'unknown',
            'ip' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'url' => request()->fullUrl(),
            'timestamp' => now(),
        ]);
    }

    /**
     * Disable the specified safe mode
     */
    public function deactivate(SafeMode $mode): void
    {
        session()->forget($mode->sessionKey());

        Log::channel('admin_activity')->info(__('services/safe_mode_service.safe_mode_disabled').$mode->value, [
            'mode' => $mode->value,
            'user_id' => auth()->id(),
            'user_name' => auth()->user()->name ?? 'unknown',
            'ip' => request()->ip(),
            'timestamp' => now(),
        ]);
    }

    /**
     * Disable all safe modes
     */
    public function deactivateAll(): void
    {
        foreach (SafeMode::cases() as $mode) {
            if ($this->isActive($mode)) {
                $this->deactivate($mode);
            }
        }
    }

    /**
     * Whether the specified safe mode is enabled
     */
    public function isActive(SafeMode $mode): bool
    {
        return (bool) app(SignedInMemberResolver::class)->adminSessionValue($mode->sessionKey());
    }

    /**
     * Get list of enabled safe modes
     *
     * @return SafeMode[]
     */
    public function getActiveModes(): array
    {
        $activeModes = [];

        foreach (SafeMode::cases() as $mode) {
            if ($this->isActive($mode)) {
                $activeModes[] = $mode;
            }
        }

        return $activeModes;
    }

    /**
     * Whether any safe mode is enabled
     */
    public function hasAnyActive(): bool
    {
        foreach (SafeMode::cases() as $mode) {
            if ($this->isActive($mode)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Remember the modes a `?safe=` link asked for, and where to go once they
     * are turned on. Nothing is switched on until the member confirms.
     *
     * @param  SafeMode[]  $modes
     */
    public function requestActivation(array $modes, string $returnUrl): void
    {
        session([self::PENDING_SESSION_KEY => [
            'modes' => array_values(array_map(fn (SafeMode $mode): string => $mode->value, $modes)),
            'return' => $returnUrl,
        ]]);
    }

    /**
     * The activation waiting for confirmation, or null when there is none.
     *
     * @return array{modes: SafeMode[], return: string}|null
     */
    public function pendingActivation(): ?array
    {
        $pending = session(self::PENDING_SESSION_KEY);

        if (! is_array($pending) || ! is_array($pending['modes'] ?? null) || ! is_string($pending['return'] ?? null)) {
            return null;
        }

        $modes = array_values(array_filter(array_map(
            fn ($value): ?SafeMode => is_string($value) ? SafeMode::tryFrom($value) : null,
            $pending['modes'],
        )));

        return $modes === [] ? null : ['modes' => $modes, 'return' => $pending['return']];
    }

    /**
     * Forget the activation waiting for confirmation.
     */
    public function clearPendingActivation(): void
    {
        session()->forget(self::PENDING_SESSION_KEY);
    }
}
