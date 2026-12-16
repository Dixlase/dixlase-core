{{--
This file is part of Dixlase.

Copyright (C) 2026 exc-D inc. and Dixlase contributors
https://exc-d.com

@api Available for plugins/themes as <x-ui-admin-bar />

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
--}}

{{--
Admin bar displayed only when administrator is logged in.
Pass `isAdminLayout="true"` when mounting inside the admin panel layout.

A front page can offer an edit link for its content by setting Blade
sections in its view, only when the signed-in member may edit it:
  @section('admin_bar_edit_url', route('...edit', $item))
  @section('admin_bar_edit_label', __('...'))   (optional; "Edit")
  @section('admin_bar_edit_closes', '1')        (optional; a preview)

A preview opened in its own tab (window.Dixlase.newTabPreview() /
openPreviewTab()) sets admin_bar_edit_closes: the link then reads "Back
to the editor" and closes the preview tab, returning to the editor's tab
with what is still being typed there. It opens the edit URL only when the
browser keeps the tab open (#1079).

Core's own front page sets no sections — a theme renders it — so the bar
offers that page's link itself, below. A view that sets the sections
still wins.
--}}
@props(['isAdminLayout' => false])

@php
    // The member signed in to the admin panel, which the member guard
    // cannot see from a front page: the admin login lives in
    // `members_sessions` and a front request opens `sessions`, under the
    // same cookie. The resolver reads the member behind the shared
    // session id, and answers null when there is no database at all (an
    // uninstalled or torn-down site).
    $signedInMember = app(\App\Services\Auth\SignedInMemberResolver::class)->resolve();
    $isAuthenticated = $signedInMember !== null;

    // Pick a logout endpoint that matches the session table the current
    // page was rendered against. Admin-layout pages run with the member
    // guard's session (`members_sessions`), so the standard
    // `admin.logout` route — which sits behind the admin URL prefix and
    // therefore also resolves to the member guard — validates the
    // form's CSRF token against the same session and works. Front-end
    // pages run with the web guard's session (`sessions`), so the form
    // must post to a web-mounted endpoint; otherwise the token rendered
    // here and the token validated against `members_sessions` belong to
    // different rows and every submit fails with 419.
    $logoutAction = $isAdminLayout ? route('admin.logout') : route('admin-bar.logout');

    // An edit link for the content on this front page. The page's view
    // sets the sections, and only when the member may edit that content:
    //   @section('admin_bar_edit_url', route('...edit', $post))
    //   @section('admin_bar_edit_label', __('...'))   (optional)
    // The inline @section form escapes its value, so it is decoded here
    // and escaped again on output. Only http(s) and root-relative URLs.
    $editUrl = $isAdminLayout ? '' : html_entity_decode(trim(\Illuminate\Support\Facades\View::yieldContent('admin_bar_edit_url')), ENT_QUOTES | ENT_HTML5);
    if ($editUrl !== '' && ! preg_match('~^(https?://|/(?!/))~i', $editUrl)) {
        $editUrl = '';
    }
    // A preview tab's link goes back to the editor by closing the tab.
    $editCloses = $editUrl !== '' && trim(\Illuminate\Support\Facades\View::yieldContent('admin_bar_edit_closes')) !== '';
    $editLabel = html_entity_decode(trim(\Illuminate\Support\Facades\View::yieldContent('admin_bar_edit_label')), ENT_QUOTES | ENT_HTML5)
        ?: ($editCloses ? __('components/ui-admin-bar.back_to_editor') : __('components/ui-admin-bar.edit'));

    // The site's own front page is rendered by the active theme, so no
    // core view is in a position to set the sections above for it. The
    // bar therefore offers that one link itself, as a default only: a
    // view that set the sections keeps them. The second route name is
    // the locale-prefixed mount of the same controller, which a
    // multilingual provider registers. A site where another extension
    // serves `/` matches neither, which is right — core's front page is
    // not what renders there. `front` is the menu key the editor sits
    // behind, so a member who may not open it is offered nothing.
    if ($editUrl === '' && ! $isAdminLayout && request()->routeIs('welcome', 'welcome.localized')) {
        $frontRole = $signedInMember?->getMemberRole();

        if ($frontRole !== null && \App\Services\PermissionRegistry::canAccess('front', $frontRole)) {
            $editUrl = route('admin.front.edit');
            $editLabel = __('components/ui-admin-bar.edit_front_page');
        }
    }
@endphp

@if($isAuthenticated)

{{-- Outer wrapper holds the Alpine scope for the whole component. It has NO
     backdrop-filter and no positioning, so the drawer children below can render
     as `position: fixed` against the viewport. If backdrop-filter (or any
     transform/filter/perspective) sat on this element, its `position: fixed`
     descendants would use it as their containing block and get clipped to its
     box — which is exactly what happened when the drawers lived inside the
     bar div directly. The visible bar is now an inner element. --}}
<div x-data="adminBar()" x-init="init()">
<div id="admin-bar" class="{{ $isAdminLayout ? 'fixed top-0 left-0 right-0' : 'w-full' }} backdrop-blur-md text-gray-700 dark:text-white bg-white/85 dark:bg-gray-900/85 border-b border-gray-300 dark:border-gray-700 shadow-md" style="z-index: 9900;">
    {{-- Extra left padding on mobile only (admin layout), to keep the site logo
         clear of the sidebar-open tab button that peeks out at x=0..~24 when
         the drawer is closed (see the `sm:hidden` tab inside
         admin.partials.sidebar). Front layout keeps the tighter px-4. --}}
    <div class="w-full mx-auto {{ $isAdminLayout ? 'pl-8 pr-4 sm:px-4' : 'px-4' }}">
        <div class="flex items-center justify-between h-12">
            {{-- Left side: Site name and menu --}}
            {{-- space-x-1 sm:space-x-4 applies to both layouts: keeps mobile children close so
                 the right group stays fully on-screen. mr-4 on logo/divider is scoped to sm+
                 (admin layout) so the desktop appearance is unchanged. --}}
            <div class="flex items-center min-w-0 space-x-1 sm:space-x-4">
                {{-- Site name/logo --}}
                <a href="{{ route('admin.dashboard') }}" class="flex items-center space-x-2 hover:opacity-80 transition-opacity {{ $isAdminLayout ? 'sm:mr-4' : '' }}">
                    <x-application-logo
                        class="text-gray-900 dark:text-white"
                        :site_name="config('app.name')"
                        size="h-6 w-6"
                    />
                    <span class="font-semibold hidden sm:inline">{{ config('app.name') }}</span>
                </a>

                {{-- Divider --}}
                <div class="h-6 w-px bg-gray-700 hidden sm:block {{ $isAdminLayout ? 'sm:mr-4' : '' }}"></div>

                {{-- Menu items (always visible) --}}
                {{-- Nav labels show only at lg+ (1024px). Below lg the sidebar carries the
                     labels, and stuffing them into the admin bar too was causing the
                     tablet-width wrap into two rows. whitespace-nowrap is defensive against
                     narrow container widths at md-lg. --}}
                <nav class="flex items-center space-x-1">
                    {{-- Dashboard --}}
                    <a href="{{ route('admin.dashboard') }}" class="px-3 py-1.5 rounded hover:bg-gray-200 dark:hover:bg-gray-700 transition-colors text-sm whitespace-nowrap">
                        <i class="fas fa-home mr-1"></i>
                        <span class="hidden lg:inline">{{ __('components/ui-admin-bar.dashboard') }}</span>
                    </a>

                    {{-- Edit the content on this page (admin_bar_edit_url) --}}
                    @if($editUrl !== '')
                        {{-- The label shows from sm up, earlier than the other
                             links: it names what this page offers, not a fixed
                             place. --}}
                        @if($editCloses)
                        <a href="{{ $editUrl }}" aria-label="{{ $editLabel }}" title="{{ $editLabel }}" data-admin-bar-edit data-admin-bar-edit-closes @click.prevent="backToEditor" class="px-3 py-1.5 rounded hover:bg-gray-200 dark:hover:bg-gray-700 transition-colors text-sm whitespace-nowrap">
                            <i class="fas fa-arrow-left mr-1" aria-hidden="true"></i>
                        @else
                        <a href="{{ $editUrl }}" aria-label="{{ $editLabel }}" title="{{ $editLabel }}" data-admin-bar-edit class="px-3 py-1.5 rounded hover:bg-gray-200 dark:hover:bg-gray-700 transition-colors text-sm whitespace-nowrap">
                            <i class="fas fa-pen-to-square mr-1" aria-hidden="true"></i>
                        @endif
                            <span class="hidden sm:inline">{{ $editLabel }}</span>
                        </a>
                    @endif

                    {{-- Theme settings (displayed only when route exists) --}}
                    @if(Route::has('admin.settings.themes.settings'))
                        <a href="{{ route('admin.settings.themes.settings') }}" class="px-3 py-1.5 rounded hover:bg-gray-200 dark:hover:bg-gray-700 transition-colors text-sm whitespace-nowrap">
                            <i class="fas fa-palette mr-1"></i>
                            <span class="hidden lg:inline">{{ __('components/ui-admin-bar.theme_settings') }}</span>
                        </a>
                    @endif
                </nav>

                {{-- Environment/debug badge --}}
                @php
                    $currentEnv = app()->environment();
                    $envBadgeClass = match ($currentEnv) {
                        'production' => 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200',
                        'staging' => 'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200',
                        'local' => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-200',
                        default => 'bg-gray-200 text-gray-800 dark:bg-gray-700 dark:text-gray-200',
                    };
                    $envLabelKey = 'components/ui-admin-bar.env_'.$currentEnv;
                    $envLabel = __($envLabelKey);
                    if ($envLabel === $envLabelKey) {
                        $envLabel = ucfirst($currentEnv);
                    }
                    $envTooltip = __('components/ui-admin-bar.env_tooltip', ['env' => $envLabel]);
                    $debugEnabled = (bool) config('app.debug');
                    // The badge links to the environment settings only for a
                    // role that can open them; otherwise it is a plain label
                    // (#1233).
                    $envRole = $signedInMember?->getMemberRole();
                    $envHref = Route::has('admin.settings.security.environment')
                        && $envRole !== null
                        && \App\Services\PermissionRegistry::canAccess('settings.security.environment', $envRole)
                        ? route('admin.settings.security.environment')
                        : null;
                @endphp

                {{-- Badge labels hidden until lg+ to align with the nav labels above and
                     avoid the tablet-width wrap. Icons alone remain from sm+. --}}
                <div class="hidden sm:flex items-center space-x-2 ml-2">
                    @if($envHref)
                        <a href="{{ $envHref }}"
                           title="{{ $envTooltip }}"
                           class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium whitespace-nowrap {{ $envBadgeClass }} hover:opacity-80 transition-opacity">
                            <i class="fas fa-server mr-1"></i>
                            <span class="hidden lg:inline">{{ $envLabel }}</span>
                        </a>
                    @else
                        <span title="{{ $envTooltip }}"
                              class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium whitespace-nowrap {{ $envBadgeClass }}">
                            <i class="fas fa-server mr-1"></i>
                            <span class="hidden lg:inline">{{ $envLabel }}</span>
                        </span>
                    @endif

                    @if($debugEnabled)
                        @if($envHref)
                            <a href="{{ $envHref }}"
                               title="{{ __('components/ui-admin-bar.debug_tooltip') }}"
                               class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium whitespace-nowrap bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200 hover:opacity-80 transition-opacity">
                                <i class="fas fa-bug mr-1"></i>
                                <span class="hidden lg:inline">{{ __('components/ui-admin-bar.debug_label') }}</span>
                            </a>
                        @else
                            <span title="{{ __('components/ui-admin-bar.debug_tooltip') }}"
                                  class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium whitespace-nowrap bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200">
                                <i class="fas fa-bug mr-1"></i>
                                <span class="hidden lg:inline">{{ __('components/ui-admin-bar.debug_label') }}</span>
                            </span>
                        @endif
                    @endif
                </div>
            </div>

            {{-- Right side: User info --}}
            {{-- space-x-2 sm:space-x-4: tighter gap on mobile so the user avatar/menu trigger
                 stays fully on-screen alongside the left group in a ~370px viewport. --}}
            <div class="flex items-center space-x-2 sm:space-x-4">
                {{-- View site --}}
                <a href="{{ url('/') }}" class="px-3 py-1.5 rounded hover:bg-gray-200 dark:hover:bg-gray-700 transition-colors text-sm flex items-center">
                    <i class="fas fa-external-link-alt mr-1"></i>
                    <span class="hidden lg:inline">{{ __('common.view_site') }}</span>
                </a>

                {{-- Mobile user menu toggle.
                     Unified for admin and front layouts: both open the right slide-in
                     drawer (which includes the correct logoutAction for each layout),
                     so front-page mobile users get the same "profile + logout" surface
                     instead of being punted straight to the admin panel. --}}
                <button @click="openUserMenu = true"
                        class="sm:hidden inline-flex items-center justify-center rounded-md hover:text-gray-800 hover:bg-gray-200 dark:hover:bg-gray-700 focus:outline-none transition"
                        aria-label="Open user menu">
                    <i class="fas fa-user-circle text-2xl" aria-hidden="true"></i>
                </button>

                {{-- Desktop user menu --}}
                {{-- Display-name span promoted to lg+ so it does not wrap onto a second line
                     alongside "@if($isAdminLayout)" nav labels on tablet-width viewports. --}}
                <div class="hidden sm:block relative">
                    <button @click="userMenuOpen = !userMenuOpen" @click.away="userMenuOpen = false" class="flex items-center space-x-2 px-3 py-1.5 rounded hover:bg-gray-200 dark:hover:bg-gray-700 transition-colors">
                        <i class="fas fa-user-circle text-xl"></i>
                        <span class="text-sm hidden lg:inline whitespace-nowrap">{{ $signedInMember->display_name ?? $signedInMember->account_name }}</span>
                        <i class="fas fa-chevron-down text-xs"></i>
                    </button>
                    <div x-show="userMenuOpen"
                         x-cloak
                         x-transition:enter="transition ease-out duration-100"
                         x-transition:enter-start="transform opacity-0 scale-95"
                         x-transition:enter-end="transform opacity-100 scale-100"
                         x-transition:leave="transition ease-in duration-75"
                         x-transition:leave-start="transform opacity-100 scale-100"
                         x-transition:leave-end="transform opacity-0 scale-95"
                         class="absolute right-0 mt-2 w-64 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-md shadow-lg overflow-hidden z-50">
                        {{-- User info --}}
                        <div class="px-4 py-3 flex items-center space-x-3 border-b border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900">
                            <i class="fas fa-user-circle text-3xl text-gray-600 dark:text-gray-400"></i>
                            <div>
                                <div class="font-medium text-base text-gray-900 dark:text-white">{{ $signedInMember->display_name ?? $signedInMember->account_name }}</div>
                                <div class="text-sm text-gray-900 dark:text-gray-400">{{ $signedInMember->email }}</div>
                            </div>
                        </div>
                        {{-- Menu items --}}
                        <div class="bg-white dark:bg-black">
                            <a href="{{ route('admin.profile') }}" class="flex items-center px-4 py-2 text-sm text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 transition">
                                <i class="fas fa-user w-5 text-center mr-2 text-gray-500 dark:text-gray-400"></i>
                                <span>{{ __('components/ui-admin-bar.profile') }}</span>
                            </a>
                        </div>
                        <div class="border-t border-gray-200 dark:border-gray-700"></div>
                        <div class="bg-white dark:bg-black">
                            <form method="POST" action="{{ $logoutAction }}">
                                @csrf
                                <button type="submit" class="flex items-center w-full text-left px-4 py-2 text-sm text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 transition">
                                    <i class="fas fa-sign-out-alt w-5 text-center mr-2 text-gray-500 dark:text-gray-400"></i>
                                    <span>{{ __('common.logout') }}</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>{{-- end inner #admin-bar (backdrop-filter layer) --}}

    {{-- Mobile drawers — siblings of #admin-bar, still inside x-data="adminBar()"
         but NOT nested inside the backdrop-filter layer, so their `position: fixed`
         computes against the viewport rather than getting clipped to the bar's box.
         An earlier attempt used <template x-teleport="body"> which caused Alpine
         to initialize adminBar() twice and de-sync the button and drawer scopes
         on the front layout. Keeping drawers inline avoids that. --}}
    {{-- Overlay: persistent visible state is encoded in the base class
         (opacity + backdrop-blur-sm), because Alpine removes enter/enter-end
         classes once the transition finishes — if the blur only lived in
         enter-end, it would snap off the moment the animation ended. Only
         enter-start / leave-end define the animated-away state. --}}
    <div x-show="openSidebar || openUserMenu"
         x-transition:enter="transition-all ease-out duration-300"
         x-transition:enter-start="opacity-0 backdrop-blur-none"
         x-transition:leave="transition-all ease-in duration-200"
         x-transition:leave-end="opacity-0 backdrop-blur-none"
         @click="closeDrawers()"
         x-cloak
         class="fixed inset-0 bg-black/40 backdrop-blur-sm z-[10005]"
         aria-hidden="true"></div>

    @if($isAdminLayout)
        {{-- Left slide-in sidebar (mobile, admin layout only). Container spans
             top-0..h-full so the sidebar's own translucent bg carries all the way
             to the top of the viewport (matching the right user-menu drawer);
             the admin bar (z-9900) still shows through its 85% translucent bar
             bg — the sidebar's bar-area shows the admin bar tinted rather than
             replacing it. --}}
        <div x-cloak
             id="admin-mobile-sidebar"
             class="sm:hidden fixed top-0 left-0 h-full transform transition-transform duration-300 ease-in-out z-[10010]"
             :class="{ '-translate-x-64': !openSidebar, 'translate-x-0': openSidebar }">
            <div class="flex-1 h-full ">
                @include('admin.partials.sidebar', [
                    'route_name' => Route::currentRouteName()
                ])
            </div>
        </div>
    @endif

    {{-- Right slide-in user menu (mobile, both layouts).
         Translucent + backdrop-blur "glass" background matches the admin bar
         itself and the theme's own mobile drawer so all overlays feel like
         one system. --}}
    <div x-cloak
         class="fixed right-0 top-0 w-64 h-full shadow-lg transform transition-transform duration-300 ease-in-out z-[10010] bg-white/85 dark:bg-gray-900/85 backdrop-blur-md border-l border-gray-300 dark:border-gray-700"
         :class="{ 'translate-x-full': !openUserMenu, 'translate-x-0': openUserMenu }">
                {{-- Close button below the h-12 admin bar zone so the ✕ tap
                     target isn't hidden behind the bar. --}}
                <button @click="openUserMenu = false" class="absolute top-14 right-4 p-2 text-gray-700 dark:text-gray-300">
                    <i class="fas fa-times text-xl"></i>
                </button>

                <div class="pt-16 px-4">
                    <div class="flex items-center space-x-3 mb-6 pb-6 border-b border-gray-200 dark:border-gray-700">
                        <i class="fas fa-user-circle text-3xl text-gray-600 dark:text-gray-300"></i>
                        <div>
                            <div class="font-medium text-base text-gray-900 dark:text-gray-100">{{ $signedInMember->display_name ?? $signedInMember->account_name }}</div>
                            <div class="font-medium text-sm text-gray-600 dark:text-gray-400">{{ $signedInMember->email }}</div>
                        </div>
                    </div>

                    <div class="space-y-2">
                        <a href="{{ route('admin.profile') }}"
                           class="flex items-center px-4 py-3 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-md transition">
                            <i class="fas fa-user w-5 text-center mr-3 text-gray-500 dark:text-gray-400"></i>
                            <span>{{ __('components/ui-admin-bar.profile') }}</span>
                        </a>

                        <form method="POST" action="{{ $logoutAction }}">
                            @csrf
                            <button type="submit"
                                    class="w-full flex items-center px-4 py-3 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-md transition text-left">
                                <i class="fas fa-sign-out-alt w-5 text-center mr-3 text-gray-500 dark:text-gray-400"></i>
                                <span>{{ __('common.logout') }}</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
</div>{{-- end outer x-data="adminBar()" --}}
@endif
