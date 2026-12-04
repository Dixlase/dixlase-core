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

namespace App\Http\Controllers\Admin;

use App\Enums\MemberRole;
use App\Enums\SafeMode;
use App\Services\SafeModeService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Safe mode management controller
 *
 * Turns safe mode on (after the confirmation a `?safe=` link leads to) and off
 */
class SafeModeController extends AdminLoggedInController
{
    public function __construct(
        protected SafeModeService $safeModeService
    ) {
        parent::__construct();
    }

    /**
     * Disable the specified safe mode
     */
    public function disable(Request $request): RedirectResponse
    {
        $modeValue = $request->input('mode');
        $mode = SafeMode::tryFrom($modeValue);

        if ($mode === null) {
            return redirect()->back()
                ->with('error', __('admin/safe-mode.invalid_mode'));
        }

        $this->safeModeService->deactivate($mode);

        return redirect()->back()
            ->with('success', __('admin/safe-mode.disabled', ['mode' => __('admin/safe-mode.'.$mode->value.'_label')]));
    }

    /**
     * Disable all safe modes
     */
    public function disableAll(Request $request): RedirectResponse
    {
        $this->safeModeService->deactivateAll();

        return redirect()->back()
            ->with('success', __('admin/safe-mode.all_disabled'));
    }

    /**
     * The confirmation a `?safe=` link leads to. Deliberately plain: a form
     * and a link, no script and nothing from a plugin, so it works while the
     * admin panel is broken.
     */
    public function confirm(Request $request): View|RedirectResponse
    {
        $this->ensureSuperAdmin($request);

        $returnUrl = $this->sameSiteUrl($request->query('return'));
        $modes = array_values(array_filter(
            SafeMode::fromUrlParam((string) $request->query('modes', '')),
            fn (SafeMode $mode): bool => ! $this->safeModeService->isActive($mode),
        ));

        if ($modes === []) {
            $this->safeModeService->clearPendingActivation();

            return redirect()->to($returnUrl);
        }

        // Kept in the admin session, where the POST below finds it; the query
        // alone turns nothing on.
        $this->safeModeService->requestActivation($modes, $returnUrl);

        return view('admin.safe-mode.confirm', [
            'modes' => $modes,
            'returnUrl' => $returnUrl,
        ]);
    }

    /**
     * Turn on the modes waiting for confirmation, then go back to the page
     * the link pointed at.
     */
    public function enable(Request $request): RedirectResponse
    {
        $this->ensureSuperAdmin($request);

        $pending = $this->safeModeService->pendingActivation();
        $this->safeModeService->clearPendingActivation();

        if ($pending === null) {
            return redirect()->route('admin.dashboard');
        }

        foreach ($pending['modes'] as $mode) {
            if (! $this->safeModeService->isActive($mode)) {
                $this->safeModeService->activate($mode);
            }
        }

        return redirect()->to($pending['return']);
    }

    /**
     * The page to go back to: a URL on this site, or the dashboard.
     */
    private function sameSiteUrl(mixed $url): string
    {
        $fallback = route('admin.dashboard');

        if (! is_string($url) || $url === '' || str_contains($url, '\\')) {
            return $fallback;
        }

        $target = parse_url($url);
        $site = parse_url(url('/'));

        if (! is_array($target) || ! is_array($site)) {
            return $fallback;
        }

        foreach (['scheme', 'host'] as $part) {
            if (! isset($target[$part], $site[$part]) || strcasecmp($target[$part], $site[$part]) !== 0) {
                return $fallback;
            }
        }

        return ($target['port'] ?? null) === ($site['port'] ?? null) ? $url : $fallback;
    }

    /**
     * Only the site operator turns safe mode on (see the SafeMode middleware).
     */
    private function ensureSuperAdmin(Request $request): void
    {
        abort_unless($request->user('member')?->getAttribute('role') === MemberRole::SUPER_ADMIN, 403);
    }
}
