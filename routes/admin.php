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

use App\Helpers\AdminHelper;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminLoginController;
use App\Http\Controllers\Admin\AdminLoginIdentifierCheckController;
use App\Http\Controllers\Admin\AdminPasskeyLoginController;
use App\Http\Controllers\Admin\AdminTwoFaController;
use App\Http\Controllers\Admin\Auth\AdminEmailVerificationNotificationController;
use App\Http\Controllers\Admin\Auth\AdminEmailVerificationPromptController;
use App\Http\Controllers\Admin\Auth\AdminNewPasswordController;
use App\Http\Controllers\Admin\Auth\AdminPasswordResetLinkController;
use App\Http\Controllers\Admin\Auth\AdminRecentAuthController;
use App\Http\Controllers\Admin\Front\AdminFrontController;
use App\Http\Controllers\Admin\Front\AdminFrontRevisionController;
use App\Http\Controllers\Admin\Media\AdminMediaController;
use App\Http\Controllers\Admin\Media\AdminMediaTagController;
use App\Http\Controllers\Admin\Members;
use App\Http\Controllers\Admin\Profile\AdminProfileAppearanceController;
use App\Http\Controllers\Admin\Profile\AdminProfileBasicController;
use App\Http\Controllers\Admin\Profile\AdminProfileController;
use App\Http\Controllers\Admin\Profile\AdminProfileNotificationsController;
use App\Http\Controllers\Admin\Profile\AdminProfilePasskeyPromptController;
use App\Http\Controllers\Admin\Profile\AdminProfilePasswordController;
use App\Http\Controllers\Admin\Profile\AdminProfileSidebarController;
use App\Http\Controllers\Admin\Profile\AdminProfileTwoFaController;
use App\Http\Controllers\Admin\Profile\AdminProfileTwoFaManagementController;
use App\Http\Controllers\Admin\SafeModeController;
use App\Http\Controllers\Admin\Settings\AdminExtensionThumbnailController;
use App\Http\Controllers\Admin\Settings\AdminPluginsSettingsController;
use App\Http\Controllers\Admin\Settings\AdminThemesSettingsController;
use App\Http\Controllers\Admin\Settings\Base;
use App\Http\Controllers\Admin\Settings\Security;
use App\Http\Controllers\Admin\Settings\Systems;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Get admin panel URL
$adminUrl = AdminHelper::getAdminUrl();

Route::prefix($adminUrl)->name('admin.')
    // `admin.no-cache` is applied at the outer group so it covers
    // login / password-reset / verification endpoints as well as the
    // authenticated inner group. Those pages carry CSRF tokens and
    // per-request state that must not be reused across visits.
    ->middleware(['admin.ip', 'admin.no-cache'])
    ->group(function () {
        Route::get('/', function () {
            $member = Auth::guard('member')->user();
            if ($member) {
                return redirect()->route('admin.dashboard');
            } else {
                return redirect()->route('admin.login');
            }
        });

        // Login and every authentication entry/completion endpoint.
        //
        // A `:login` lockdown is an emergency control that blocks NEW
        // authentications. Every route that can establish a session
        // (password, passkey, email 2FA, recovery code) or begin a password
        // reset must therefore sit inside this group — not just the password
        // form — otherwise an attacker holding a stolen passkey, a live 2FA
        // session, a recovery code, or a reset token could authenticate
        // through an uncovered endpoint while the lockdown is active.
        Route::middleware([\App\Http\Middleware\CheckLockdown::class.':login'])->group(function () {
            Route::get('/login', [AdminLoginController::class, 'create'])->name('login');
            Route::post('/login', [AdminLoginController::class, 'store'])->name('login.store');

            // Login identifier verification (check existence of email address/account name)
            Route::post('/login/check-identifier', [AdminLoginIdentifierCheckController::class, 'check'])->name('login.check-identifier');

            // Passkey login
            Route::post('/login/passkey/challenge', [AdminPasskeyLoginController::class, 'getChallenge'])->name('login.passkey.challenge');
            Route::post('/login/passkey/verify', [AdminPasskeyLoginController::class, 'verify'])->name('login.passkey.verify');

            // Two-factor authentication (email)
            Route::get('/two-fa-email', [AdminTwoFaController::class, 'showEmailChallenge'])->name('two-fa.email.show');
            Route::post('/two-fa-email/verify', [AdminTwoFaController::class, 'verifyEmail'])->name('two-fa.email.verify');
            Route::post('/two-fa-email/resend', [AdminTwoFaController::class, 'resendEmail'])->name('two-fa.email.resend');

            // Recovery code
            Route::get('/two-fa-recovery', [AdminTwoFaController::class, 'showRecoveryCodeChallenge'])->name('two-fa.recovery-code.show');
            Route::post('/two-fa-recovery', [AdminTwoFaController::class, 'verifyRecoveryCode'])->name('two-fa.recovery-code.confirm');

            // Password reset
            Route::get('/forgot-password', [AdminPasswordResetLinkController::class, 'create'])->name('password.request');
            Route::post('/forgot-password', [AdminPasswordResetLinkController::class, 'store'])->name('password.email');
            Route::get('/reset-password/{token}', [AdminNewPasswordController::class, 'create'])->name('password.reset');
            Route::post('/reset-password', [AdminNewPasswordController::class, 'store'])->name('password.store');
        });

        // Email verification (no authentication required, signed URL)
        Route::get('/verify-mail/{id}/{hash}', [AdminProfileController::class, 'verifyEmail'])
            ->name('verification.verify')
            ->middleware('signed');

        // Email verification notification (for logged-in, unverified users)
        Route::middleware(['auth:member', 'member.active'])->group(function () {
            Route::get('/email/verify', [AdminEmailVerificationPromptController::class, '__invoke'])->name('verification.notice');
            Route::post('/email/verification-notification', [AdminEmailVerificationNotificationController::class, 'store'])->name('verification.send');
        });

        // Authenticated routes
        Route::middleware([
            'auth:member',
            'member.active',
            'verified',
            'log.admin.activity',
            \App\Http\Middleware\CheckLockdown::class.':admin',
        ])->group(function () {
            // Dashboard (accessible to all)
            Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
            Route::post('/dashboard/dismiss-getting-started', [AdminDashboardController::class, 'dismissGettingStarted'])->name('dashboard.dismiss-getting-started');
            Route::post('/dashboard/visit-getting-started', [AdminDashboardController::class, 'visitGettingStartedStep'])->name('dashboard.visit-getting-started');

            // Safe mode management (accessible to all)
            Route::post('/safe-mode/disable', [SafeModeController::class, 'disable'])->name('safe-mode.disable');
            Route::post('/safe-mode/disable-all', [SafeModeController::class, 'disableAll'])->name('safe-mode.disable-all');
            // Turning it on: a ?safe= link leads to this confirmation (SUPER_ADMIN only, checked in the controller)
            Route::get('/safe-mode/enable', [SafeModeController::class, 'confirm'])->name('safe-mode.confirm');
            Route::post('/safe-mode/enable', [SafeModeController::class, 'enable'])->name('safe-mode.enable');

            // Front page management. The group lets in anyone who can use one
            // of the front page screens; each route then checks the screen it
            // belongs to, so a per-screen role restriction holds for its
            // actions too. Creating, previewing, publishing a file change,
            // resetting and the revisions all belong to the edit screen,
            // which is where they are reached from.
            Route::middleware('check.menu.access:front')->group(function () {
                Route::get('/front', [AdminFrontController::class, 'index'])
                    ->middleware('check.menu.access:front.index')
                    ->name('front.index');
                Route::get('/front/create', [AdminFrontController::class, 'create'])
                    ->middleware('check.menu.access:front.edit')
                    ->name('front.create');
                Route::post('/front/create', [AdminFrontController::class, 'store'])
                    ->middleware('check.menu.edit:front.edit')->name('front.store');
                Route::get('/front/edit', [AdminFrontController::class, 'edit'])
                    ->middleware('check.menu.access:front.edit')
                    ->name('front.edit');
                Route::get('/front/preview-frame', [AdminFrontController::class, 'previewFrame'])
                    ->middleware('check.menu.access:front.edit')
                    ->name('front.preview-frame');
                Route::post('/front/preview', [AdminFrontController::class, 'preview'])
                    ->middleware('check.menu.access:front.edit')->name('front.preview');
                Route::post('/front/preview-page', [AdminFrontController::class, 'previewForm'])
                    ->middleware('check.menu.access:front.edit')->name('front.preview-page');
                Route::put('/front/edit', [AdminFrontController::class, 'update'])
                    ->middleware('check.menu.edit:front.edit')->name('front.edit.update');
                Route::post('/front/publish-file', [AdminFrontController::class, 'publishFile'])
                    ->middleware('check.menu.edit:front.edit')->name('front.publish-file');
                Route::post('/front/discard-file', [AdminFrontController::class, 'discardFile'])
                    ->middleware('check.menu.edit:front.edit')->name('front.discard-file');
                Route::delete('/front/reset', [AdminFrontController::class, 'destroy'])
                    ->middleware('check.menu.edit:front.edit')->name('front.destroy');
                Route::get('/front/settings', [AdminFrontController::class, 'settings'])
                    ->middleware('check.menu.access:front.settings')
                    ->name('front.settings');
                Route::post('/front/settings', [AdminFrontController::class, 'updateSettings'])
                    ->middleware('check.menu.edit:front.settings')->name('front.settings.store');

                // Revisions (view, diff display, restore)
                Route::get('/front/revisions', [AdminFrontRevisionController::class, 'index'])
                    ->middleware('check.menu.access:front.edit')
                    ->name('front.revisions.index');
                Route::get('/front/revisions/{id}', [AdminFrontRevisionController::class, 'show'])
                    ->whereNumber('id')
                    ->middleware('check.menu.access:front.edit')
                    ->name('front.revisions.show');
                Route::post('/front/revisions/{id}/restore', [AdminFrontRevisionController::class, 'restore'])
                    ->whereNumber('id')
                    ->middleware('check.menu.edit:front.edit')
                    ->name('front.revisions.restore');
                Route::post('/front/revisions/{id}/note', [AdminFrontRevisionController::class, 'updateNote'])
                    ->whereNumber('id')
                    ->middleware('check.menu.edit:front.edit')
                    ->name('front.revisions.note');
                Route::post('/front/revisions/{id}/protect', [AdminFrontRevisionController::class, 'toggleProtection'])
                    ->whereNumber('id')
                    ->middleware('check.menu.edit:front.edit')
                    ->name('front.revisions.protect');
            });

            // Media management. The group lets in anyone who can use one of
            // the media screens; each route then checks the screen it belongs
            // to, so a per-screen role restriction holds for its actions too.
            Route::middleware('check.menu.access:media')->group(function () {
                Route::get('/media', [AdminMediaController::class, 'index'])
                    ->middleware('check.menu.access:media.index')
                    ->name('media.index');
                // Media API (for modal)
                Route::get('/media/api', [AdminMediaController::class, 'api'])
                    ->middleware('check.menu.access:media.index')
                    ->name('media.api');
                // Media upload
                Route::get('/media/upload', [AdminMediaController::class, 'upload'])
                    ->middleware('check.menu.access:media.upload')
                    ->name('media.upload');
                Route::post('/media/upload/', [AdminMediaController::class, 'store'])
                    ->middleware('check.menu.edit:media.upload')
                    ->name('media.store');
                // Media deletion
                Route::delete('/media/delete/{media}', [AdminMediaController::class, 'delete'])
                    ->middleware('check.menu.edit:media.index')
                    ->name('media.delete');
                // Bulk deletion (iPhone Photos-style multi-select)
                Route::post('/media/bulk-delete', [AdminMediaController::class, 'bulkDelete'])
                    ->middleware('check.menu.edit:media.index')
                    ->name('media.bulk-delete');
                // Media tags (#766)
                Route::get('/media/tags', [AdminMediaTagController::class, 'index'])
                    ->middleware('check.menu.access:media.index')
                    ->name('media.tags');
                Route::get('/media/tags/list', [AdminMediaTagController::class, 'list'])
                    ->middleware('check.menu.access:media.index')
                    ->name('media.tags.list');
                Route::post('/media/tags', [AdminMediaTagController::class, 'store'])
                    ->middleware('check.menu.edit:media.index')
                    ->name('media.tags.store');
                Route::post('/media/tags/bulk', [AdminMediaTagController::class, 'bulk'])
                    ->middleware('check.menu.edit:media.index')
                    ->name('media.tags.bulk');
                Route::put('/media/tags/{mediaTag}', [AdminMediaTagController::class, 'rename'])
                    ->middleware('check.menu.edit:media.index')
                    ->name('media.tags.rename');
                Route::delete('/media/tags/{mediaTag}', [AdminMediaTagController::class, 'destroy'])
                    ->middleware('check.menu.edit:media.index')
                    ->name('media.tags.destroy');
                // Media download
                Route::get('/media/download/{media}', [AdminMediaController::class, 'download'])
                    ->middleware('check.menu.access:media.index')
                    ->name('media.download');
                // Media preview
                Route::get('/media/preview/{media}', [AdminMediaController::class, 'preview'])
                    ->middleware('check.menu.access:media.index')
                    ->name('media.preview');
                // Update media information
                Route::put('/media/{media}', [AdminMediaController::class, 'updateMedia'])
                    ->middleware('check.menu.edit:media.index')
                    ->name('media.update');
                // Media settings (simple mode: Partial — security items are auto-configured)
                Route::get('/media/settings', [AdminMediaController::class, 'settings'])
                    ->middleware('check.menu.access:media.settings')
                    ->name('media.settings');
                Route::post('/media/settings', [AdminMediaController::class, 'update'])
                    ->middleware('check.menu.edit:media.settings')
                    ->name('media.settings.update');
            });

            // Confirm the member's identity before a sensitive operation
            // (`recent_auth` middleware, #675). These routes must not carry
            // that middleware themselves.
            Route::get('/confirm-access', [AdminRecentAuthController::class, 'show'])->name('recent-auth.show');
            Route::post('/confirm-access', [AdminRecentAuthController::class, 'confirmPassword'])
                ->middleware('throttle:20,1')->name('recent-auth.password');
            Route::post('/confirm-access/passkey/options', [AdminRecentAuthController::class, 'passkeyOptions'])
                ->middleware('throttle:20,1')->name('recent-auth.passkey.options');
            Route::post('/confirm-access/passkey/verify', [AdminRecentAuthController::class, 'passkeyVerify'])
                ->middleware('throttle:20,1')->name('recent-auth.passkey.verify');
            Route::post('/confirm-access/check', [AdminRecentAuthController::class, 'check'])
                ->middleware('throttle:120,1')->name('recent-auth.check');

            // Profile settings (accessible to all)
            Route::get('/profile', [AdminProfileController::class, 'index'])->name('profile');

            // Basic information
            Route::get('/profile/basic', [AdminProfileBasicController::class, 'index'])->name('profile.basic');
            Route::post('/profile/basic', [AdminProfileBasicController::class, 'update'])->middleware('recent_auth')->name('profile.basic.update');

            // Password settings
            Route::get('/profile/password', [AdminProfilePasswordController::class, 'index'])->name('profile.password');
            Route::post('/profile/password', [AdminProfilePasswordController::class, 'update'])->middleware('recent_auth')->name('profile.password.update');

            // Appearance settings
            Route::get('/profile/appearance', [AdminProfileAppearanceController::class, 'index'])->name('profile.appearance');
            Route::post('/profile/appearance', [AdminProfileAppearanceController::class, 'update'])->name('profile.appearance.update');

            // Notification settings
            Route::get('/profile/notifications', [AdminProfileNotificationsController::class, 'index'])->name('profile.notifications');
            Route::post('/profile/notifications', [AdminProfileNotificationsController::class, 'update'])->name('profile.notifications.update');

            // Two-factor authentication settings
            Route::get('/profile/two-fa', [AdminProfileTwoFaController::class, 'index'])->name('profile.two-fa');
            Route::post('/profile/two-fa', [AdminProfileTwoFaController::class, 'update'])->middleware('recent_auth')->name('profile.two-fa.update');

            // Two-factor authentication management (passkey/code)
            Route::get('/profile/two-fa-management', [AdminProfileTwoFaManagementController::class, 'index'])->name('profile.two-fa-management');

            // Passkey management
            Route::post('/profile/passkey/register-options', [AdminProfileTwoFaManagementController::class, 'passkeyRegisterOptions'])->middleware('recent_auth')->name('profile.passkey.register-options');
            Route::post('/profile/passkey/register', [AdminProfileTwoFaManagementController::class, 'passkeyRegister'])->middleware('recent_auth')->name('profile.passkey.register');
            Route::delete('/profile/passkey/{credentialId}', [AdminProfileTwoFaManagementController::class, 'revokePasskey'])->middleware('recent_auth')->name('profile.passkey.revoke');
            Route::delete('/profile/passkey/all', [AdminProfileTwoFaManagementController::class, 'revokeAllPasskeys'])->middleware('recent_auth')->name('profile.passkey.revoke-all');

            // Recovery code management
            Route::post('/profile/recovery-codes/generate', [AdminProfileTwoFaManagementController::class, 'generateRecoveryCodes'])->middleware('recent_auth')->name('profile.recovery-codes.generate');
            Route::post('/profile/recovery-codes/regenerate', [AdminProfileTwoFaManagementController::class, 'regenerateRecoveryCodes'])->middleware('recent_auth')->name('profile.recovery-codes.regenerate');
            Route::post('/profile/recovery-codes/clear-session', [AdminProfileTwoFaManagementController::class, 'clearRecoveryCodesSession'])->name('profile.recovery-codes.clear-session');

            // Passkey registration prompt modal settings
            Route::post('/profile/passkey-prompt/dismiss', [AdminProfilePasskeyPromptController::class, 'dismiss'])->name('profile.passkey-prompt.dismiss');
            Route::post('/profile/passkey-prompt/reset', [AdminProfilePasskeyPromptController::class, 'reset'])->name('profile.passkey-prompt.reset');

            // Sidebar menu display settings
            Route::post('/profile/sidebar/update', [AdminProfileSidebarController::class, 'update'])->name('profile.sidebar.update');
            Route::post('/profile/sidebar/reset', [AdminProfileSidebarController::class, 'reset'])->name('profile.sidebar.reset');

            // Member management (with permission check)
            Route::middleware('check.menu.access:members')->prefix('members')->name('members.')->group(function () {
                // Member list
                Route::get('/', [Members\AdminMemberController::class, 'index'])
                    ->middleware('check.menu.access:members.index')
                    ->name('index');

                // Member CRUD
                Route::get('/create', [Members\AdminMemberFormController::class, 'create'])
                    ->middleware('check.menu.access:members.create_edit')
                    ->name('create');
                Route::post('/', [Members\AdminMemberFormController::class, 'store'])
                    ->middleware(['check.menu.access:members.create_edit', 'check.menu.edit:members.create_edit'])
                    ->middleware('recent_auth')->name('store');
                Route::get('/edit/{member}', [Members\AdminMemberFormController::class, 'edit'])
                    ->middleware('check.menu.access:members.create_edit')
                    ->name('edit');
                Route::post('/update/{member}', [Members\AdminMemberFormController::class, 'update'])
                    ->middleware(['check.menu.access:members.create_edit', 'check.menu.edit:members.create_edit'])
                    ->middleware('recent_auth')->name('update');
                Route::delete('/destroy/{member}', [Members\AdminMemberFormController::class, 'destroy'])
                    ->middleware('check.menu.edit:members.index')
                    ->middleware('recent_auth')->name('destroy');

                // Security operations
                Route::delete('/passkey/{member}/{credentialId}', [Members\AdminMemberSecurityController::class, 'revokePasskey'])
                    ->middleware('check.menu.edit:members.index')
                    ->middleware('recent_auth')->name('passkey.revoke');
                Route::delete('/passkey/{member}/all', [Members\AdminMemberSecurityController::class, 'revokeAllPasskeys'])
                    ->middleware('check.menu.edit:members.index')
                    ->middleware('recent_auth')->name('passkey.revoke-all');
                Route::delete('/recovery-codes/{member}', [Members\AdminMemberSecurityController::class, 'revokeRecoveryCodes'])
                    ->middleware('check.menu.edit:members.index')
                    ->middleware('recent_auth')->name('recovery-codes.revoke');
                Route::post('/force-logout/{member}', [Members\AdminMemberSecurityController::class, 'forceLogout'])
                    ->middleware('check.menu.edit:members.index')
                    ->name('force-logout');
                Route::post('/unlock-lockout/{member}', [Members\AdminMemberSecurityController::class, 'unlockTwoFa'])
                    ->middleware('check.menu.edit:members.index')
                    ->middleware('recent_auth')->name('unlock-lockout');
                Route::post('/force-logout-all', [Members\AdminMemberSecurityController::class, 'forceLogoutAll'])
                    ->middleware('check.menu.edit:members.index')
                    ->name('force-logout-all');
                Route::post('/{member}/send-verification-email', [Members\AdminMemberSecurityController::class, 'sendVerificationEmail'])
                    ->middleware('check.menu.edit:members.index')
                    ->name('send-verification-email');

                // Active sessions (#674)
                Route::get('/sessions', [Members\AdminMemberSessionController::class, 'index'])
                    ->middleware('check.menu.access:members.index')
                    ->name('sessions');
                Route::post('/sessions/{member}/{session}/revoke', [Members\AdminMemberSessionController::class, 'revoke'])
                    ->middleware('check.menu.edit:members.index')
                    ->where('session', '[0-9a-f]{32}')
                    ->name('sessions.revoke');

                // Permission settings
                Route::get('/roles', [Members\AdminMemberRolesController::class, 'index'])
                    ->middleware('check.menu.access:members.roles')
                    ->name('roles');
                Route::post('/roles', [Members\AdminMemberRolesController::class, 'update'])
                    ->middleware('check.menu.edit:members.roles')
                    ->middleware('recent_auth')->name('roles.update');
            });

            // Privacy (subject access export/erasure) — super-admin stub
            Route::prefix('privacy/users')->name('privacy.users.')->group(function () {
                Route::get('/', [\App\Http\Controllers\Admin\Privacy\UserDataController::class, 'index'])
                    ->name('index');
                Route::get('/{id}/export', [\App\Http\Controllers\Admin\Privacy\UserDataController::class, 'export'])
                    ->whereNumber('id')
                    ->middleware('recent_auth')->name('export');
                Route::post('/{id}/delete', [\App\Http\Controllers\Admin\Privacy\UserDataController::class, 'delete'])
                    ->whereNumber('id')
                    ->middleware('recent_auth')->name('delete');
            });

            // Global settings
            // Basic settings (with permission check)
            Route::middleware('check.menu.access:settings.base')->prefix('settings/base')->name('settings.base.')->group(function () {
                // Overview
                Route::get('/', [Base\AdminBaseIndexController::class, 'index'])
                    ->middleware('check.menu.access:settings.base.index')
                    ->name('index');

                // Site settings
                Route::get('/site', [Base\AdminBaseSiteController::class, 'index'])
                    ->middleware('check.menu.access:settings.base.site')
                    ->name('site');
                Route::post('/site', [Base\AdminBaseSiteController::class, 'update'])
                    ->middleware('check.menu.edit:settings.base.site')
                    ->name('site.update');

                // Admin panel settings
                Route::get('/admin', [Base\AdminBaseAdminController::class, 'index'])
                    ->middleware('check.menu.access:settings.base.admin')
                    ->name('admin');
                Route::post('/admin', [Base\AdminBaseAdminController::class, 'update'])
                    ->middleware('check.menu.edit:settings.base.admin')
                    ->middleware('recent_auth')->name('admin.update');

                // Email settings. Super admin only, on top of the menu permission (#929):
                // the configuration is site-wide and carries every account's mail,
                // two-factor codes included, while the menu permission can be
                // lowered on the role permission screen. The two links below the
                // group are opened from the test mail and carry their own token.
                Route::middleware('role:super_admin')->group(function () {
                    Route::get('/mail', [Base\AdminBaseMailController::class, 'index'])
                        ->middleware('check.menu.access:settings.base.mail')
                        ->name('mail');
                    Route::post('/mail', [Base\AdminBaseMailController::class, 'update'])
                        ->middleware('check.menu.edit:settings.base.mail')
                        ->middleware('recent_auth')->name('mail.update');
                    Route::post('/mail/test-mail', [Base\AdminBaseMailController::class, 'testMail'])
                        ->middleware(['check.menu.access:settings.base.mail', 'check.menu.edit:settings.base.mail'])
                        ->name('mail.test-mail');
                    Route::post('/mail/test-connection', [Base\AdminBaseMailController::class, 'testConnection'])
                        ->middleware(['check.menu.access:settings.base.mail', 'check.menu.edit:settings.base.mail'])
                        ->name('mail.test-connection');
                    Route::post('/mail/clear-test-session', [Base\AdminBaseMailController::class, 'clearTestSession'])
                        ->middleware(['check.menu.access:settings.base.mail', 'check.menu.edit:settings.base.mail'])
                        ->name('mail.clear-test-session');
                    Route::get('/mail/check-test-session', [Base\AdminBaseMailController::class, 'checkTestSession'])
                        ->middleware('check.menu.access:settings.base.mail')
                        ->name('mail.check-test-session');
                });
                Route::get('/mail/verify-mail/{token}', [Base\AdminBaseMailController::class, 'verifyMail'])->name('mail.verify-mail');
                Route::get('/mail/mail-verification-success', [Base\AdminBaseMailController::class, 'mailVerificationSuccess'])->name('mail.mail-verification-success');

                // Maintenance settings
                Route::get('/maintenance', [Base\AdminBaseMaintenanceController::class, 'index'])
                    ->middleware('check.menu.access:settings.base.maintenance')
                    ->name('maintenance');
                Route::get('/maintenance/preview', [Base\AdminBaseMaintenanceController::class, 'preview'])
                    ->middleware('check.menu.access:settings.base.maintenance')
                    ->name('maintenance.preview');
                Route::post('/maintenance', [Base\AdminBaseMaintenanceController::class, 'update'])
                    ->middleware('check.menu.edit:settings.base.maintenance')
                    ->name('maintenance.update');

                // Mode settings
                Route::get('/mode', [Base\AdminBaseModeController::class, 'index'])
                    ->middleware('check.menu.access:settings.base.mode')
                    ->name('mode');
                Route::post('/mode', [Base\AdminBaseModeController::class, 'update'])
                    ->middleware('check.menu.edit:settings.base.mode')
                    ->middleware('recent_auth')->name('mode.update');

                // Content settings (revision retention count, etc., common to all content types)
                Route::get('/content', [Base\AdminBaseContentController::class, 'index'])
                    ->middleware('check.menu.access:settings.base.content')
                    ->name('content');
                Route::post('/content', [Base\AdminBaseContentController::class, 'update'])
                    ->middleware('check.menu.edit:settings.base.content')
                    ->name('content.update');

                // Content editor settings
                Route::get('/editor', [Base\AdminBaseEditorController::class, 'index'])
                    ->middleware('check.menu.access:settings.base.editor')
                    ->name('editor');
                Route::post('/editor', [Base\AdminBaseEditorController::class, 'update'])
                    ->middleware('check.menu.edit:settings.base.editor')
                    ->name('editor.update');
            });

            // Security settings (with permission check)
            Route::middleware('check.menu.access:settings.security')->prefix('settings/security')->name('settings.security.')->group(function () {
                // Overview
                Route::get('/', [Security\AdminSecurityIndexController::class, 'index'])
                    ->middleware('check.menu.access:settings.security.index')
                    ->name('index');

                // Password security
                Route::get('/password', [Security\AdminSecurityPasswordController::class, 'index'])
                    ->middleware('check.menu.access:settings.security.password')
                    ->name('password');
                Route::post('/password', [Security\AdminSecurityPasswordController::class, 'update'])
                    ->middleware('check.menu.edit:settings.security.password')
                    ->middleware('recent_auth')->name('password.update');

                // Login attempt restriction
                Route::get('/login', [Security\AdminSecurityLoginController::class, 'index'])
                    ->middleware('check.menu.access:settings.security.login')
                    ->name('login');
                Route::post('/login', [Security\AdminSecurityLoginController::class, 'update'])
                    ->middleware('check.menu.edit:settings.security.login')
                    ->middleware('recent_auth')->name('login.update');

                // Session management
                Route::get('/session', [Security\AdminSecuritySessionController::class, 'index'])
                    ->middleware('check.menu.access:settings.security.session')
                    ->name('session');
                Route::post('/session', [Security\AdminSecuritySessionController::class, 'update'])
                    ->middleware('check.menu.edit:settings.security.session')
                    ->middleware('recent_auth')->name('session.update');

                // Two-factor authentication settings
                Route::get('/two-fa', [Security\AdminSecurityTwoFaController::class, 'index'])
                    ->middleware('check.menu.access:settings.security.two-fa')
                    ->name('two-fa');
                Route::post('/two-fa', [Security\AdminSecurityTwoFaController::class, 'update'])
                    ->middleware('check.menu.edit:settings.security.two-fa')
                    ->middleware('recent_auth')->name('two-fa.update');

                // CAPTCHA
                Route::get('/captcha', [Security\AdminSecurityCaptchaController::class, 'index'])
                    ->middleware('check.menu.access:settings.security.captcha')
                    ->name('captcha');
                Route::post('/captcha', [Security\AdminSecurityCaptchaController::class, 'update'])
                    ->middleware('check.menu.edit:settings.security.captcha')
                    ->middleware('recent_auth')->name('captcha.update');
                Route::post('/captcha/validate-widget', [Security\AdminSecurityCaptchaController::class, 'validateWidget'])
                    ->middleware(['check.menu.access:settings.security.captcha', 'check.menu.edit:settings.security.captcha'])
                    ->name('captcha.validate-widget');
                Route::post('/captcha/clear-test', [Security\AdminSecurityCaptchaController::class, 'clearTest'])
                    ->middleware(['check.menu.access:settings.security.captcha', 'check.menu.edit:settings.security.captcha'])
                    ->name('captcha.clear-test');

                // IP access control
                Route::get('/ip', [Security\AdminSecurityIpController::class, 'index'])
                    ->middleware('check.menu.access:settings.security.ip')
                    ->name('ip');
                Route::post('/ip', [Security\AdminSecurityIpController::class, 'update'])
                    ->middleware('check.menu.edit:settings.security.ip')
                    ->middleware('recent_auth')->name('ip.update');

                // Extension security
                Route::get('/extensions', [Security\AdminSecurityExtensionsController::class, 'index'])
                    ->middleware('check.menu.access:settings.security.extensions')
                    ->name('extensions');
                Route::post('/extensions', [Security\AdminSecurityExtensionsController::class, 'update'])
                    ->middleware('check.menu.edit:settings.security.extensions')
                    ->middleware('recent_auth')->name('extensions.update');
                Route::post('/extensions/test-source', [Security\AdminSecurityExtensionsController::class, 'testSource'])
                    ->middleware('check.menu.edit:settings.security.extensions')
                    ->name('extensions.test-source');

                // CSP
                Route::get('/csp', [Security\AdminSecurityCspController::class, 'index'])
                    ->middleware('check.menu.access:settings.security.csp')
                    ->name('csp');
                Route::post('/csp', [Security\AdminSecurityCspController::class, 'update'])
                    ->middleware('check.menu.edit:settings.security.csp')
                    ->middleware('recent_auth')->name('csp.update');
                Route::post('/csp/confirm', [Security\AdminSecurityCspController::class, 'confirm'])
                    ->middleware('check.menu.edit:settings.security.csp')
                    ->name('csp.confirm');
                Route::post('/csp/rollback', [Security\AdminSecurityCspController::class, 'rollback'])
                    ->middleware('check.menu.edit:settings.security.csp')
                    ->name('csp.rollback');

                // Notifications
                Route::get('/notifications', [Security\AdminSecurityNotificationsController::class, 'index'])
                    ->middleware('check.menu.access:settings.security.notifications')
                    ->name('notifications');
                Route::post('/notifications', [Security\AdminSecurityNotificationsController::class, 'update'])
                    ->middleware('check.menu.edit:settings.security.notifications')
                    ->middleware('recent_auth')->name('notifications.update');

                // Environment settings
                Route::get('/environment', [Security\AdminSecurityEnvironmentController::class, 'index'])
                    ->middleware('check.menu.access:settings.security.environment')
                    ->name('environment');
                Route::post('/environment', [Security\AdminSecurityEnvironmentController::class, 'update'])
                    ->middleware('check.menu.edit:settings.security.environment')
                    ->middleware('recent_auth')->name('environment.update');

                // File integrity
                Route::get('/integrity', [Security\AdminSecurityIntegrityController::class, 'index'])
                    ->middleware('check.menu.access:settings.security.integrity')
                    ->name('integrity');
                Route::post('/integrity/scan', [Security\AdminSecurityIntegrityController::class, 'scan'])
                    ->middleware('check.menu.edit:settings.security.integrity')
                    ->name('integrity.scan');
                Route::post('/integrity/regenerate-baseline', [Security\AdminSecurityIntegrityController::class, 'regenerateBaseline'])
                    ->middleware('check.menu.edit:settings.security.integrity')
                    ->middleware('recent_auth')->name('integrity.regenerate-baseline');
                Route::delete('/integrity/{audit}', [Security\AdminSecurityIntegrityController::class, 'destroy'])
                    ->middleware('check.menu.edit:settings.security.integrity')
                    ->middleware('recent_auth')->name('integrity.destroy');
                Route::post('/integrity/bulk-delete', [Security\AdminSecurityIntegrityController::class, 'bulkDelete'])
                    ->middleware('check.menu.edit:settings.security.integrity')
                    ->middleware('recent_auth')->name('integrity.bulk-delete');
                Route::post('/integrity/scheduled-checks/acknowledge-extensions', [Security\AdminSecurityIntegrityController::class, 'acknowledgeExtensionAlerts'])
                    ->middleware('check.menu.edit:settings.security.integrity')
                    ->middleware('recent_auth')->name('integrity.acknowledge-extensions');
                Route::get('/integrity/{audit}', [Security\AdminSecurityIntegrityController::class, 'show'])
                    ->middleware('check.menu.access:settings.security.integrity')
                    ->name('integrity.show');
            });

            // Theme settings (with permission check)
            // Gate on the defined leaf keys, never on the bare `settings.themes`
            // parent: it has no roles of its own, so PermissionRegistry falls
            // back to its children and the ADMIN-level `settings.themes.settings`
            // (the active theme's settings page) would open upload / install /
            // switch -- i.e. arbitrary theme PHP -- to ADMIN.
            // The add screen and its source list check the add screen. What
            // the theme list does to an installed theme checks the list's
            // edit setting as well as the add screen's, which it always
            // needed, so nothing that was refused before is allowed now.
            Route::middleware('check.menu.access:settings.themes.index')->group(function () {
                Route::get('/settings/themes', [AdminThemesSettingsController::class, 'index'])->name('settings.themes.index');
                Route::get('/settings/themes/add', [AdminThemesSettingsController::class, 'add'])
                    ->middleware('check.menu.access:settings.themes.add')
                    ->name('settings.themes.add');
                Route::get('/settings/themes/show/{slug}', [AdminThemesSettingsController::class, 'show'])->name('settings.themes.show');
                Route::post('/settings/themes/upload', [AdminThemesSettingsController::class, 'upload'])
                    ->middleware('check.menu.edit:settings.themes.add')
                    ->middleware('recent_auth')->name('settings.themes.upload');
                Route::post('/settings/themes/install', [AdminThemesSettingsController::class, 'install'])
                    ->middleware('check.menu.edit:settings.themes.index')
                    ->middleware('check.menu.edit:settings.themes.add')
                    ->middleware('recent_auth')->name('settings.themes.install');
                Route::post('/settings/themes/uninstall/{id}', [AdminThemesSettingsController::class, 'uninstall'])
                    ->middleware('check.menu.edit:settings.themes.index')
                    ->middleware('check.menu.edit:settings.themes.add')
                    ->middleware('recent_auth')->name('settings.themes.uninstall');
                Route::post('/settings/themes/switch/{id}', [AdminThemesSettingsController::class, 'switch'])
                    ->middleware('check.menu.edit:settings.themes.index')
                    ->middleware('check.menu.edit:settings.themes.add')
                    ->middleware('recent_auth')->name('settings.themes.switch');
                Route::post('/settings/themes/delete', [AdminThemesSettingsController::class, 'delete'])
                    ->middleware('check.menu.edit:settings.themes.index')
                    ->middleware('check.menu.edit:settings.themes.add')
                    ->middleware('recent_auth')->name('settings.themes.delete');
                Route::post('/settings/themes/audit', [AdminThemesSettingsController::class, 'audit'])
                    ->middleware('check.menu.edit:settings.themes.index')
                    ->middleware('check.menu.edit:settings.themes.add')
                    ->name('settings.themes.audit');
                Route::post('/settings/themes/audit-all', [AdminThemesSettingsController::class, 'auditAll'])
                    ->middleware('check.menu.edit:settings.themes.index')
                    ->middleware('check.menu.edit:settings.themes.add')
                    ->name('settings.themes.audit-all');
                Route::get('/settings/themes/available-from-source', [AdminThemesSettingsController::class, 'availableFromSource'])
                    ->middleware('check.menu.access:settings.themes.add')
                    ->name('settings.themes.available-from-source');
                Route::post('/settings/themes/download-from-source', [AdminThemesSettingsController::class, 'downloadFromSource'])
                    ->middleware('check.menu.edit:settings.themes.add')
                    ->middleware('recent_auth')->name('settings.themes.download-from-source');
                Route::post('/settings/themes/check-updates', [AdminThemesSettingsController::class, 'checkUpdates'])
                    ->middleware('check.menu.edit:settings.themes.index')
                    ->middleware('check.menu.edit:settings.themes.add')
                    ->name('settings.themes.check-updates');
                Route::post('/settings/themes/rollback/{id}', [AdminThemesSettingsController::class, 'rollbackTheme'])
                    ->middleware('check.menu.edit:settings.themes.index')
                    ->middleware('check.menu.edit:settings.themes.add')
                    ->middleware('recent_auth')->name('settings.themes.rollback');
            });

            // Extension thumbnail (image only) — served directly from
            // plugins/{Dir}/resources/assets/thumbnail.* regardless of the
            // enable/disable symlink, so installed-but-disabled cards still
            // render their bundled thumbnail. No menu-access gate: the
            // plugin/theme list pages that reference these URLs already
            // enforce their own permission checks below, and the endpoint
            // itself only serves image bytes.
            Route::get('/settings/extension-thumbnail/{type}/{directory}', [AdminExtensionThumbnailController::class, 'show'])
                ->where('type', 'plugins|themes')
                ->where('directory', '[A-Za-z0-9_-]+')
                ->name('settings.extension-thumbnail');

            // Extension thumbnail for a not-yet-installed extension fetched
            // from a configured source (e.g. a private GitHub repo). The
            // provider fetches the image server-side with the source's
            // token and streams the bytes back through the admin origin,
            // because raw.githubusercontent.com would 404 for a private
            // repo from an unauthenticated browser request.
            //
            // Gated, unlike its sibling above: it reaches the network on
            // behalf of the "Add plugin" / "Add theme" pages, so it answers
            // to the same key they do. The gate is its own middleware
            // because the key depends on {type} (settings.plugins.add vs
            // settings.themes.add), which a static middleware argument
            // cannot express (#855).
            Route::get('/settings/extension-thumbnail-online/{source}/{type}/{slug}', [AdminExtensionThumbnailController::class, 'showOnline'])
                ->middleware('check.extension-thumbnail')
                ->where('source', '[0-9]+')
                ->where('type', 'plugin|theme')
                ->where('slug', '[a-z0-9-]+')
                ->name('settings.extension-thumbnail-online');

            // Plugin settings. The group lets in anyone who can use one of the
            // plugin screens; each route then checks the screen it belongs to,
            // the same way the theme routes above do. Operations on the plugin
            // list check the list's edit setting and, because they run plugin
            // code as uploading does, the add screen's too.
            Route::middleware('check.menu.access:settings.plugins')->group(function () {
                Route::get('/settings/plugins', [AdminPluginsSettingsController::class, 'index'])
                    ->middleware('check.menu.access:settings.plugins.index')
                    ->name('settings.plugins.index');
                Route::get('/settings/plugins/add', [AdminPluginsSettingsController::class, 'add'])
                    ->middleware('check.menu.access:settings.plugins.add')
                    ->name('settings.plugins.add');
                Route::get('/settings/plugins/show/{slug}', [AdminPluginsSettingsController::class, 'show'])
                    ->middleware('check.menu.access:settings.plugins.index')
                    ->name('settings.plugins.show');
                Route::get('/settings/plugins/show-online/{slug}', [AdminPluginsSettingsController::class, 'showOnline'])
                    ->middleware('check.menu.access:settings.plugins.add')
                    ->name('settings.plugins.show-online');
                Route::post('/settings/plugins/upload', [AdminPluginsSettingsController::class, 'upload'])
                    ->middleware('check.menu.edit:settings.plugins.add')
                    ->middleware('recent_auth')->name('settings.plugins.upload');
                Route::post('/settings/plugins/install', [AdminPluginsSettingsController::class, 'install'])
                    ->middleware('check.menu.edit:settings.plugins.index')
                    ->middleware('check.menu.edit:settings.plugins.add')
                    ->middleware('recent_auth')->name('settings.plugins.install');
                Route::post('/settings/plugins/uninstall/{id}', [AdminPluginsSettingsController::class, 'uninstall'])
                    ->middleware('check.menu.edit:settings.plugins.index')
                    ->middleware('check.menu.edit:settings.plugins.add')
                    ->middleware('recent_auth')->name('settings.plugins.uninstall');
                Route::post('/settings/plugins/enable/{id}', [AdminPluginsSettingsController::class, 'enable'])
                    ->middleware('check.menu.edit:settings.plugins.index')
                    ->middleware('check.menu.edit:settings.plugins.add')
                    ->middleware('recent_auth')->name('settings.plugins.enable');
                Route::post('/settings/plugins/disable/{id}', [AdminPluginsSettingsController::class, 'disable'])
                    ->middleware('check.menu.edit:settings.plugins.index')
                    ->middleware('check.menu.edit:settings.plugins.add')
                    ->middleware('recent_auth')->name('settings.plugins.disable');
                Route::post('/settings/plugins/delete', [AdminPluginsSettingsController::class, 'delete'])
                    ->middleware('check.menu.edit:settings.plugins.index')
                    ->middleware('check.menu.edit:settings.plugins.add')
                    ->middleware('recent_auth')->name('settings.plugins.delete');
                Route::post('/settings/plugins/audit', [AdminPluginsSettingsController::class, 'audit'])
                    ->middleware('check.menu.edit:settings.plugins.index')
                    ->middleware('check.menu.edit:settings.plugins.add')
                    ->name('settings.plugins.audit');
                Route::post('/settings/plugins/audit-all', [AdminPluginsSettingsController::class, 'auditAll'])
                    ->middleware('check.menu.edit:settings.plugins.index')
                    ->middleware('check.menu.edit:settings.plugins.add')
                    ->name('settings.plugins.audit-all');
                Route::get('/settings/plugins/available-from-source', [AdminPluginsSettingsController::class, 'availableFromSource'])
                    ->middleware('check.menu.access:settings.plugins.add')
                    ->name('settings.plugins.available-from-source');
                Route::post('/settings/plugins/download-from-source', [AdminPluginsSettingsController::class, 'downloadFromSource'])
                    ->middleware('check.menu.edit:settings.plugins.add')
                    ->middleware('recent_auth')->name('settings.plugins.download-from-source');
                Route::post('/settings/plugins/check-updates', [AdminPluginsSettingsController::class, 'checkUpdates'])
                    ->middleware('check.menu.edit:settings.plugins.index')
                    ->middleware('check.menu.edit:settings.plugins.add')
                    ->name('settings.plugins.check-updates');
                Route::post('/settings/plugins/rollback/{id}', [AdminPluginsSettingsController::class, 'rollbackPlugin'])
                    ->middleware('check.menu.edit:settings.plugins.index')
                    ->middleware('check.menu.edit:settings.plugins.add')
                    ->middleware('recent_auth')->name('settings.plugins.rollback');
            });

            // System settings (with permission check)
            Route::middleware('check.menu.access:settings.systems')->prefix('settings/systems')->name('settings.systems.')->group(function () {
                // API management (Easy mode: Hidden)
                Route::get('/api', [Systems\AdminSystemApiController::class, 'index'])
                    ->middleware('check.menu.access:settings.systems.api')
                    ->name('api');
                Route::post('/api', [Systems\AdminSystemApiController::class, 'update'])
                    ->middleware('check.menu.edit:settings.systems.api')
                    ->middleware('recent_auth')->name('api.update');
                Route::post('/api/generate-key', [Systems\AdminSystemApiController::class, 'generateKey'])
                    ->middleware('check.menu.edit:settings.systems.api')
                    ->middleware('recent_auth')->name('api.generate-key');
                Route::delete('/api/revoke-key/{id}', [Systems\AdminSystemApiController::class, 'revokeKey'])
                    ->middleware('check.menu.edit:settings.systems.api')
                    ->name('api.revoke-key');
                Route::delete('/api/revoke-all', [Systems\AdminSystemApiController::class, 'revokeAllKeys'])
                    ->middleware('check.menu.edit:settings.systems.api')
                    ->name('api.revoke-all');
                Route::post('/api/regenerate-key/{id}', [Systems\AdminSystemApiController::class, 'regenerateKey'])
                    ->middleware('check.menu.edit:settings.systems.api')
                    ->middleware('recent_auth')->name('api.regenerate-key');

                // Integrated update management (Core / plugin / theme).
                // Super admin only, whatever the menu permission says:
                // applying an update replaces code on the server (#1242).
                Route::prefix('updates')->name('updates.')->middleware('role:super_admin')->group(function () {
                    Route::get('/', [Systems\AdminSystemUpdatesController::class, 'index'])
                        ->middleware('check.menu.access:settings.systems.updates')
                        ->name('index');
                    Route::post('/check', [Systems\AdminSystemUpdatesController::class, 'check'])
                        ->middleware('check.menu.edit:settings.systems.updates')
                        ->name('check');
                    Route::post('/apply', [Systems\AdminSystemUpdatesController::class, 'apply'])
                        ->middleware('check.menu.edit:settings.systems.updates')
                        ->middleware('recent_auth')->name('apply');
                    Route::post('/apply-core', [Systems\AdminSystemUpdatesController::class, 'applyCore'])
                        ->middleware('check.menu.edit:settings.systems.updates')
                        ->middleware('recent_auth')->name('apply-core');
                    Route::post('/rollback-core', [Systems\AdminSystemUpdatesController::class, 'rollbackCore'])
                        ->middleware('check.menu.edit:settings.systems.updates')
                        ->middleware('recent_auth')->name('rollback-core');
                });

                // Cache management (Easy mode: Full)
                Route::get('/cache', [Systems\AdminSystemCacheController::class, 'index'])
                    ->middleware('check.menu.access:settings.systems.cache')
                    ->name('cache');
                Route::post('/cache/clear', [Systems\AdminSystemCacheController::class, 'clear'])
                    ->middleware('check.menu.edit:settings.systems.cache')
                    ->name('cache.clear');
                Route::post('/cache/rebuild', [Systems\AdminSystemCacheController::class, 'rebuild'])
                    ->middleware('check.menu.edit:settings.systems.cache')
                    ->name('cache.rebuild');

                // Database management (Easy mode: Hidden)
                Route::get('/database', [Systems\AdminSystemDatabaseController::class, 'index'])
                    ->middleware('check.menu.access:settings.systems.database')
                    ->name('database');
                Route::post('/database/cleanup', [Systems\AdminSystemDatabaseController::class, 'cleanup'])
                    ->middleware('check.menu.edit:settings.systems.database')
                    ->middleware('recent_auth')->name('database.cleanup');

                // Backup management
                Route::prefix('backup')->name('backup.')->group(function () {
                    Route::get('/', [Systems\AdminSystemBackupController::class, 'index'])
                        ->middleware('check.menu.access:settings.systems.backup.index')
                        ->name('index');
                    Route::post('/', [Systems\AdminSystemBackupController::class, 'create'])
                        ->middleware('check.menu.edit:settings.systems.backup.index')
                        ->name('create');
                    Route::get('/{backup}/download', [Systems\AdminSystemBackupController::class, 'download'])
                        ->middleware('check.menu.access:settings.systems.backup.index')
                        ->middleware('recent_auth')->name('download');
                    Route::post('/{backup}/restore', [Systems\AdminSystemBackupController::class, 'restore'])
                        ->middleware('check.menu.edit:settings.systems.backup.index')
                        ->middleware('recent_auth')->name('restore');
                    Route::delete('/{backup}', [Systems\AdminSystemBackupController::class, 'destroy'])
                        ->middleware('check.menu.edit:settings.systems.backup.index')
                        ->middleware('recent_auth')->name('destroy');
                    // whereNumber keeps these from shadowing the literal
                    // /restores and /settings routes below.
                    Route::get('/{backup}', [Systems\AdminSystemBackupController::class, 'show'])
                        ->middleware('check.menu.access:settings.systems.backup.index')
                        ->whereNumber('backup')
                        ->name('show');
                    Route::post('/{backup}/note', [Systems\AdminSystemBackupController::class, 'updateNote'])
                        ->middleware('check.menu.edit:settings.systems.backup.index')
                        ->whereNumber('backup')
                        ->name('note.update');
                    Route::get('/restores', [Systems\AdminSystemBackupController::class, 'restores'])
                        ->middleware('check.menu.access:settings.systems.backup.restores')
                        ->name('restores');
                    Route::post('/restores/{restore}/rollback', [Systems\AdminSystemBackupController::class, 'rollback'])
                        ->middleware('check.menu.edit:settings.systems.backup.restores')
                        ->middleware('recent_auth')->name('restores.rollback');
                    Route::get('/settings', [Systems\AdminSystemBackupController::class, 'settings'])
                        ->middleware('check.menu.access:settings.systems.backup.settings')
                        ->name('settings');
                    Route::post('/settings', [Systems\AdminSystemBackupController::class, 'updateSettings'])
                        ->middleware('check.menu.edit:settings.systems.backup.settings')
                        ->middleware('recent_auth')->name('settings.update');
                });

                // Audit log (Easy mode: Full). The audit log and the file log
                // each check their own screen, not the shared `logs` key.
                Route::get('/logs', [Systems\AdminSystemLogsController::class, 'index'])
                    ->middleware('check.menu.access:settings.systems.logs.audit')
                    ->name('logs.index');

                // File log
                Route::get('/logs/files/{type?}', [Systems\AdminSystemLogsController::class, 'files'])
                    ->middleware('check.menu.access:settings.systems.logs.files')
                    ->name('logs.files');
                Route::get('/logs/files/{type}/download', [Systems\AdminSystemLogsController::class, 'download'])
                    ->middleware('check.menu.access:settings.systems.logs.files')
                    ->middleware('recent_auth')->name('logs.download');
                Route::post('/logs/files/{type}/clear', [Systems\AdminSystemLogsController::class, 'clear'])
                    ->middleware('check.menu.edit:settings.systems.logs.files')
                    ->middleware('recent_auth')->name('logs.clear');
                Route::post('/logs/files/test', [Systems\AdminSystemLogsController::class, 'test'])
                    ->middleware('check.menu.edit:settings.systems.logs.files')
                    ->name('logs.test');
                Route::post('/logs/files/test-error', [Systems\AdminSystemLogsController::class, 'testError'])
                    ->middleware('check.menu.edit:settings.systems.logs.files')
                    ->name('logs.test-error');
                Route::post('/logs/files/test-front', [Systems\AdminSystemLogsController::class, 'testFront'])
                    ->middleware('check.menu.edit:settings.systems.logs.files')
                    ->name('logs.test-front');
                Route::post('/logs/files/test-front-error', [Systems\AdminSystemLogsController::class, 'testFrontError'])
                    ->middleware('check.menu.edit:settings.systems.logs.files')
                    ->name('logs.test-front-error');
                Route::get('/logs/audit/{id}', [Systems\AdminSystemLogsController::class, 'show'])
                    ->middleware('check.menu.access:settings.systems.logs.audit')
                    ->name('logs.audit.show');
                Route::get('/logs/audit-export', [Systems\AdminSystemLogsController::class, 'auditExport'])
                    ->middleware('check.menu.access:settings.systems.logs.audit')
                    ->middleware('recent_auth')->name('logs.audit.export');
                Route::post('/logs/audit/cleanup', [Systems\AdminSystemLogsController::class, 'auditCleanup'])
                    ->middleware('check.menu.edit:settings.systems.logs.audit')
                    ->middleware('recent_auth')->name('logs.audit.cleanup');

                // System information (Easy mode: ReadOnly)
                Route::get('/info', [Systems\AdminSystemInfoController::class, 'index'])
                    ->middleware('check.menu.access:settings.systems.info')
                    ->name('info');
            });

            // Logout. Exempt from the lockdown: ending a session only takes
            // access away, so a member outside the allowlist must still be
            // able to do it (#1238).
            Route::match(['get', 'post'], '/logout', [AdminLoginController::class, 'destroy'])
                ->withoutMiddleware(\App\Http\Middleware\CheckLockdown::class.':admin')
                ->name('logout');

            // Note: plugin admin panel routes are loaded in PluginServiceProvider::loadPluginRoutes()
            // Not loaded here to allow plugins full control over route names
            // \App\Helpers\PluginHelper::loadEnabledAdminRoutes();

            // Theme admin routes are loaded in ThemeServiceProvider::loadThemeRoutes(),
            // gated on `check.menu.access:settings.themes.settings`. Including them
            // here as well registered the same names a second time with only the
            // authentication middleware, and the later, ungated copy won.
        });
    });
