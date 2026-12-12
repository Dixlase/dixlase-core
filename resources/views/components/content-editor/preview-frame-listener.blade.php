{{--
This file is part of Dixlase.

Copyright (C) 2026 exc-D inc. and Dixlase contributors
https://exc-d.com

@api Available for plugins/themes as <x-content-editor.preview-frame-listener />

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
The receiving side of a content editor's live preview, for the view that
renders the preview frame. Place it once, after the elements it fills.

It tells the editor the frame is ready (so the editor sends its current
state, also after a reload), and applies what the editor sends ("dixlase-preview-update" messages from the same origin):

  updateContent    sets the HTML of the element marked data-preview-content
  updateTitle      sets the text of the element marked data-preview-title
  updateCustomCss  replaces the custom CSS in a <style> it adds to <head>

Every message is also re-dispatched on window as a "dixlase-preview-update"
CustomEvent with the message as its detail, so a frame can handle an
action of its own (a featured image, say) without its own message
listener. The custom JavaScript is never applied: the frame runs under
the admin session.
--}}

<script @cspNonce>
(function () {
    if (window.__dixlasePreviewListener) return;
    window.__dixlasePreviewListener = true;

    var origin = window.location.origin;

    function first(selector) {
        return document.querySelector(selector);
    }

    window.addEventListener('message', function (event) {
        if (event.origin !== origin) return;
        var data = event.data;
        if (!data || data.type !== 'dixlase-preview-update') return;

        if (data.action === 'updateContent') {
            var content = first('[data-preview-content]');
            if (content) content.innerHTML = typeof data.html === 'string' ? data.html : '';
        } else if (data.action === 'updateTitle') {
            var title = first('[data-preview-title]');
            if (title && typeof data.title === 'string') title.textContent = data.title;
        } else if (data.action === 'updateCustomCss') {
            var style = document.getElementById('dixlase-preview-custom-css');
            if (!style) {
                style = document.createElement('style');
                style.id = 'dixlase-preview-custom-css';
                document.head.appendChild(style);
            }
            style.textContent = typeof data.css === 'string' ? data.css : '';
        }

        window.dispatchEvent(new CustomEvent('dixlase-preview-update', { detail: data }));
    });

    if (window.parent !== window) {
        window.parent.postMessage({ type: 'dixlase-preview-ready' }, origin);
    }
})();
</script>
