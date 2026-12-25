# Recent Re-authentication

Core asks a signed-in member to confirm their password or a passkey again before a sensitive admin operation. A session cookie on its own, however it was obtained, is then not enough to change a password, install an extension or export personal data. A plugin can put its own admin routes behind the same check. Everything on this page is part of the Plugin API (`PLUGIN-API.md`, section 7).

## Which routes to guard

Use the rule core applies to its own routes. Guard an operation that:

- changes how the site is protected (security settings, access restrictions, keys)
- changes credentials (passwords, passkeys, API keys, tokens)
- installs, enables, updates or removes code (extensions, scripts the site will run)
- exports or deletes data in bulk, especially personal data

Do not guard ordinary editing. Asking too often teaches people to confirm without reading.

## Guard a route

Add the `recent_auth` middleware to the route in your plugin's `routes/admin.php`:

```php
Route::post('keys/rotate', [KeyController::class, 'rotate'])
    ->middleware('recent_auth')
    ->name('admin.keys.rotate');

Route::get('subscribers/export', [SubscriberController::class, 'export'])
    ->middleware('recent_auth')
    ->name('admin.subscribers.export');
```

A confirmation stays valid for the window the operator sets on the security settings screen (15 minutes unless changed, between 5 and 180). `recent_auth:5` asks for a confirmation within the last 5 minutes on that route. Use the parameter only to ask for a **shorter** window than the operator's: a longer one would weaken a choice the operator made.

Name the alias, not the middleware class.

## What the member sees

On a screen that uses the admin layout (`layouts.admin`), the page asks before the operation goes ahead. When a confirmation is needed, a modal asks for the password or a passkey, and then the operation continues as the member started it. When the scripts are not running, or the page has no modal, the server's own flow takes over: the member is sent to a confirmation screen and comes back afterwards.

### Forms

Nothing to add. Every form submitted on the page to this site is checked first, including one sent from a script with `form.submit()`. A form refused by the server's own flow is not replayed: the member returns to the page and submits it again.

Mark a form with `data-recent-auth-skip` when it never performs a guarded operation and must not wait for the check, such as a preview form. The server still enforces the middleware on whatever the form reaches.

```blade
<form method="POST" action="{{ route('my-plugin::admin.preview') }}" data-recent-auth-skip>
```

### Links

A link to a guarded `GET` route needs `data-recent-auth`, so the page asks before following it:

```blade
<a href="{{ route('my-plugin::admin.subscribers.export') }}" data-recent-auth>
    {{ __('my-plugin::admin.export') }}
</a>
```

An unmarked link still works, through the confirmation screen. A link opened in a new tab or window (a middle click, or a click with a modifier key) always goes through the confirmation screen too.

### Scripts

A request that expects JSON and has no recent confirmation is answered with **423**. The confirmation URL is in the `X-Dixlase-Recent-Auth` header and in the `redirect` field of the body.

- `fetch` and `axios` on an admin page are already handled: the modal opens, and the request is sent once more after the confirmation.
- Any other client has to handle the 423 itself, for example by sending the member to the URL in the header.

When the member cancels the modal, the page dispatches `dixlase:recent-auth-cancelled` on `window`. Listen for it to reset a button that shows a spinner:

```js
window.addEventListener('dixlase:recent-auth-cancelled', () => {
    this.submitting = false;
});
```

## Not part of the API

- The `App\Services\Security\RecentAuthentication` service. Do not read or set the confirmation yourself; put the middleware on the route.
- The confirmation routes (`admin.recent-auth.*`), including the check the modal asks, and the static helpers on the middleware class.
- The modal's markup and the Alpine data behind it.
