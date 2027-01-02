/**
 * This file is part of Dixlase.
 *
 * Copyright (C) 2026 exc-D inc.
 * Website: https://exc-d.com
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

/**
 * Recent re-authentication (#675, #1126).
 *
 * 1. `recentAuthModal` is the Alpine data of the modal the admin layout
 *    carries. Before a form is submitted or a link marked
 *    `data-recent-auth` is followed, the page asks the server whether the
 *    operation needs a confirmation (`admin.recent-auth.check`). When it
 *    does, the modal asks for the password or a passkey, and the operation
 *    then goes ahead as the member started it: the form is submitted, the
 *    link followed. Nothing is replayed by the server.
 * 2. A sensitive admin route answers a script request that has no recent
 *    confirmation with 423 and the `X-Dixlase-Recent-Auth` header. fetch and
 *    axios are wrapped here: the modal opens, and the request is sent once
 *    more after the confirmation.
 * 3. `recentAuth` is the Alpine data of the confirmation screen, which stays
 *    as the fallback when the modal is not on the page (or the script does
 *    not run).
 *
 * Plugin API (#1146, listed in PLUGIN-API.md): the `data-recent-auth` link
 * attribute, the `data-recent-auth-skip` form attribute, and the
 * `dixlase:recent-auth-cancelled` window event. Everything else in this file
 * is internal.
 */

import Alpine from '@alpinejs/csp';
import { base64urlToBuffer, bufferToBase64url } from '../../components/two-fa/js/webauthn-utils';

const HEADER = 'X-Dixlase-Recent-Auth';
const MODAL_ID = 'recentAuthModal';

function confirmationUrlOf(status, headers) {
    if (status !== 423 || !headers) {
        return null;
    }

    const url = typeof headers.get === 'function' ? headers.get(HEADER) : headers[HEADER.toLowerCase()];

    return url || null;
}

function goToConfirmation(url) {
    window.location.assign(url);
}

function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.content || '';
}

function isSameOrigin(url) {
    try {
        return new URL(url, window.location.href).origin === window.location.origin;
    } catch (error) {
        return false;
    }
}

// The modal registers itself here when Alpine starts it.
let modalApi = null;
// One confirmation at a time: requests refused together share one modal.
let pending = null;

/**
 * Make sure the operation at `url` may go ahead.
 *
 * Resolves true when it needs no confirmation or the member has just
 * confirmed, false when they cancelled, and null when the modal is not
 * available here (the caller then lets the server's own flow take over).
 */
function ensureConfirmed(url, method) {
    if (!modalApi) {
        return Promise.resolve(null);
    }

    if (pending) {
        return pending;
    }

    pending = modalApi.check(url, method)
        .then(function (answer) {
            if (!answer || !answer.required) {
                return true;
            }

            return modalApi.ask(answer);
        })
        .catch(function () {
            // The check itself failed: let the request go, and the server
            // decides as it would have without the modal.
            return true;
        })
        .finally(function () {
            pending = null;
        });

    return pending;
}

function requestUrlAndMethod(args) {
    const input = args[0];
    const init = args[1] || {};

    if (typeof Request !== 'undefined' && input instanceof Request) {
        return { url: input.url, method: (init.method || input.method || 'GET').toUpperCase() };
    }

    return { url: String(input), method: (init.method || 'GET').toUpperCase() };
}

if (typeof window !== 'undefined' && typeof window.fetch === 'function' && !window.__dixlaseRecentAuthFetchPatched) {
    const originalFetch = window.fetch.bind(window);

    window.fetch = async function (...args) {
        // A Request's body can be read only once, so keep a copy to resend.
        const retryArgs = typeof Request !== 'undefined' && args[0] instanceof Request
            ? [args[0].clone(), ...args.slice(1)]
            : args;
        const response = await originalFetch(...args);
        const url = response ? confirmationUrlOf(response.status, response.headers) : null;

        if (!url) {
            return response;
        }

        const target = requestUrlAndMethod(args);
        const confirmed = await ensureConfirmed(target.url, target.method);

        if (confirmed === null) {
            goToConfirmation(url);

            return response;
        }

        return confirmed ? originalFetch(...retryArgs) : response;
    };

    window.__dixlaseRecentAuthFetchPatched = true;
}

// axios is set up by the common bundle, which may load after this one, so
// its interceptor is attached once the page has run every module.
function patchAxios() {
    if (!window.axios || window.__dixlaseRecentAuthAxiosPatched) {
        return;
    }

    window.axios.interceptors.response.use(
        (response) => response,
        async (error) => {
            const url = error && error.response
                ? confirmationUrlOf(error.response.status, error.response.headers)
                : null;

            if (!url || !error.config) {
                return Promise.reject(error);
            }

            const config = error.config;
            const target = new URL(config.url || '', config.baseURL || window.location.href).href;
            const confirmed = await ensureConfirmed(target, (config.method || 'get').toUpperCase());

            if (confirmed === null) {
                goToConfirmation(url);
            }

            return confirmed ? window.axios.request(config) : Promise.reject(error);
        }
    );

    window.__dixlaseRecentAuthAxiosPatched = true;
}

// Forms the member has confirmed for, on their way out again.
const released = new WeakSet();
// Forms waiting on the check or the modal, so a second click sends nothing.
const waiting = new WeakSet();

// Read from the attributes: `form.action` and `form.method` return a field
// instead when the form has one named `action` or `method`.
function formMethodOf(form) {
    return (form.getAttribute('method') || 'get').toLowerCase();
}

function formTarget(form, submitter) {
    const action = submitter && submitter.hasAttribute('formaction')
        ? submitter.getAttribute('formaction')
        : form.getAttribute('action');
    let method = submitter && submitter.hasAttribute('formmethod')
        ? submitter.getAttribute('formmethod')
        : formMethodOf(form);
    method = (method || 'get').toUpperCase();
    // An empty or missing action submits to the page itself.
    const url = new URL(action || window.location.href, window.location.href).href;

    // Laravel's method spoofing: a POST form carrying `_method`.
    const spoofed = form.querySelector('input[name="_method"]');

    if (method === 'POST' && spoofed && spoofed.value) {
        method = spoofed.value.toUpperCase();
    }

    return { url: url, method: method };
}

async function onSubmit(event) {
    const form = event.target;

    if (!(form instanceof HTMLFormElement) || !modalApi) {
        return;
    }

    if (released.has(form)) {
        released.delete(form);

        return;
    }

    if (form.hasAttribute('data-recent-auth-skip') || formMethodOf(form) === 'dialog') {
        return;
    }

    const submitter = event.submitter || null;
    let target;

    try {
        target = formTarget(form, submitter);
    } catch (error) {
        return;
    }

    if (!isSameOrigin(target.url)) {
        return;
    }

    // Hold the submission, ask, then send it again exactly as it was. The
    // form's own handlers run on that second submission.
    event.preventDefault();
    event.stopImmediatePropagation();

    if (waiting.has(form)) {
        return;
    }

    waiting.add(form);

    try {
        const confirmed = await ensureConfirmed(target.url, target.method);

        if (confirmed === false) {
            // A confirmation modal that submitted this form shows a spinner
            // until the page leaves; tell it the submission is not coming.
            window.dispatchEvent(new CustomEvent('dixlase:recent-auth-cancelled'));

            return;
        }

        released.add(form);

        if (submitter && submitter.form === form) {
            form.requestSubmit(submitter);
        } else {
            form.requestSubmit();
        }
    } finally {
        waiting.delete(form);
        // requestSubmit() fires the event synchronously; a submission the
        // browser refused leaves nothing to let through later.
        released.delete(form);
    }
}

// form.submit() fires no submit event, so a script that sends a guarded form
// that way (the plugin screens do) would reach the server unasked. Ask here
// too, and send the form once confirmed.
function patchFormSubmit() {
    const previous = HTMLFormElement.prototype.submit;

    HTMLFormElement.prototype.submit = function submit() {
        const form = this;

        if (!modalApi || form.hasAttribute('data-recent-auth-skip') || formMethodOf(form) === 'dialog') {
            return previous.call(form);
        }

        let target;

        try {
            target = formTarget(form, null);
        } catch (error) {
            return previous.call(form);
        }

        if (!isSameOrigin(target.url)) {
            return previous.call(form);
        }

        if (waiting.has(form)) {
            return undefined;
        }

        waiting.add(form);

        ensureConfirmed(target.url, target.method).then((confirmed) => {
            waiting.delete(form);

            if (confirmed === false) {
                window.dispatchEvent(new CustomEvent('dixlase:recent-auth-cancelled'));

                return;
            }

            previous.call(form);
        });

        return undefined;
    };
}

async function onClick(event) {
    const link = event.target instanceof Element ? event.target.closest('a[data-recent-auth]') : null;

    if (!link || !modalApi || event.defaultPrevented) {
        return;
    }

    // A new tab or window goes through the server's own flow.
    if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
        return;
    }

    if (!isSameOrigin(link.href)) {
        return;
    }

    event.preventDefault();

    const confirmed = await ensureConfirmed(link.href, 'GET');

    if (confirmed !== false) {
        window.location.assign(link.href);
    }
}

if (typeof document !== 'undefined') {
    document.addEventListener('DOMContentLoaded', patchAxios);
    // Capture phase, ahead of every other submit handler on the page.
    document.addEventListener('submit', onSubmit, true);
    document.addEventListener('click', onClick, true);
    patchFormSubmit();
}

function decodeRequestOptions(options) {
    const publicKey = { ...options, challenge: base64urlToBuffer(options.challenge) };

    if (Array.isArray(options.allowCredentials)) {
        publicKey.allowCredentials = options.allowCredentials.map(function (credential) {
            return { ...credential, id: base64urlToBuffer(credential.id) };
        });
    }

    return publicKey;
}

function serializeAssertion(credential) {
    return {
        id: credential.id,
        rawId: bufferToBase64url(credential.rawId),
        type: credential.type,
        response: {
            authenticatorData: bufferToBase64url(credential.response.authenticatorData),
            clientDataJSON: bufferToBase64url(credential.response.clientDataJSON),
            signature: bufferToBase64url(credential.response.signature),
            userHandle: credential.response.userHandle ? bufferToBase64url(credential.response.userHandle) : null,
        },
    };
}

async function postJson(url, body) {
    const response = await fetch(url, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': csrfToken(),
        },
        body: JSON.stringify(body),
    });
    const data = await response.json().catch(function () {
        return {};
    });

    return { ok: response.ok, status: response.status, data: data };
}

/**
 * Run the passkey ceremony against the confirmation endpoints.
 *
 * @returns {Promise<{ok: boolean, data: object, error?: string}>}
 */
async function passkeyCeremony(routes, translations, extra) {
    if (!window.PublicKeyCredential || !navigator.credentials) {
        return { ok: false, data: {}, error: translations.error };
    }

    try {
        const options = await postJson(routes.options, {});

        if (!options.ok || !options.data.success) {
            return {
                ok: false,
                data: options.data,
                error: typeof options.data.error === 'string' ? options.data.error : translations.error,
            };
        }

        const credential = await navigator.credentials.get({
            publicKey: decodeRequestOptions(options.data.challenge),
        });

        if (!credential) {
            return { ok: false, data: {}, error: translations.failed };
        }

        const result = await postJson(routes.verify, { ...serializeAssertion(credential), ...extra });

        if (result.ok && result.data.success) {
            return { ok: true, data: result.data };
        }

        return {
            ok: false,
            data: result.data,
            error: typeof result.data.error === 'string' ? result.data.error : translations.failed,
        };
    } catch (error) {
        return {
            ok: false,
            data: {},
            error: error && error.name === 'NotAllowedError' ? translations.cancelled : translations.error,
        };
    }
}

function translationsOf(data) {
    return {
        failed: data.transPasskeyFailed,
        cancelled: data.transPasskeyCancelled,
        error: data.transError,
    };
}

function createRecentAuth() {
    return {
        loading: false,
        error: '',

        init() {
            const data = this.$el.dataset;
            this.routes = { options: data.routePasskeyOptions, verify: data.routePasskeyVerify };
            this.translations = translationsOf(data);
        },

        async usePasskey() {
            this.loading = true;
            this.error = '';

            const result = await passkeyCeremony(this.routes, this.translations, {});

            if (result.data.redirect) {
                window.location.assign(result.data.redirect);

                return;
            }

            this.error = result.error || '';
            this.loading = false;
        },
    };
}

function createRecentAuthModal() {
    return {
        loading: false,
        error: '',
        password: '',
        hasPassword: false,
        hasPasskey: false,
        resolver: null,

        init() {
            const data = this.$el.dataset;
            this.routes = {
                check: data.routeCheck,
                password: data.routePassword,
                options: data.routePasskeyOptions,
                verify: data.routePasskeyVerify,
            };
            this.translations = translationsOf(data);

            // Closing the modal any way other than confirming (the cancel
            // button, Escape, the backdrop) cancels the operation.
            this.$watch('show', (open) => {
                if (!open) {
                    this.settle(false);
                }
            });

            modalApi = this;
        },

        get showOr() {
            return this.hasPassword && this.hasPasskey;
        },

        get noMethod() {
            return !this.hasPassword && !this.hasPasskey;
        },

        async check(url, method) {
            const result = await postJson(this.routes.check, { url: url, method: method });

            // No answer (a throttled or failed check): let the request go.
            return result.ok ? result.data : { required: false };
        },

        ask(answer) {
            this.settle(false);
            this.hasPassword = Boolean(answer.password);
            this.hasPasskey = Boolean(answer.passkey);
            this.password = '';
            this.error = '';
            this.loading = false;

            return new Promise((resolve) => {
                this.resolver = resolve;

                if (typeof window.openModal === 'function') {
                    window.openModal(MODAL_ID);
                    this.$nextTick(() => {
                        const input = this.$el.querySelector('input[name="password"]');

                        if (input && this.hasPassword) {
                            input.focus();
                        }
                    });
                } else {
                    this.settle(null);
                }
            });
        },

        settle(result) {
            const resolve = this.resolver;
            this.resolver = null;

            if (resolve) {
                resolve(result);
            }
        },

        done() {
            this.settle(true);

            if (typeof window.closeModal === 'function') {
                window.closeModal(MODAL_ID);
            }
        },

        handle(result) {
            if (result.ok) {
                this.done();

                return;
            }

            // Too many failures end the session; the server says where to go.
            if (result.status === 423 && result.data.redirect) {
                window.location.assign(result.data.redirect);

                return;
            }

            this.error = typeof result.data.error === 'string' && result.data.error !== ''
                ? result.data.error
                : this.translations.error;
        },

        async confirmPassword() {
            if (this.loading) {
                return;
            }

            this.loading = true;
            this.error = '';

            try {
                const result = await postJson(this.routes.password, { password: this.password });
                this.handle({ ok: result.ok && result.data.success, status: result.status, data: result.data });
            } catch (error) {
                this.error = this.translations.error;
            } finally {
                this.password = '';
                this.loading = false;
            }
        },

        async usePasskey() {
            if (this.loading) {
                return;
            }

            this.loading = true;
            this.error = '';

            const result = await passkeyCeremony(this.routes, this.translations, { inline: true });

            if (result.ok) {
                this.done();
            } else if (result.data && result.data.redirect) {
                window.location.assign(result.data.redirect);
            } else {
                this.error = typeof result.error === 'string' && result.error !== '' ? result.error : this.translations.error;
            }

            this.loading = false;
        },
    };
}

Alpine.data('recentAuth', createRecentAuth);
Alpine.data('recentAuthModal', createRecentAuthModal);
