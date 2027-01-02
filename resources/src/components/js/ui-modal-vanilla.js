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
 * Modal manager for <x-ui-modal-vanilla /> (no Alpine)
 *
 * This used to be an inline <script> pushed by the component. It carried no
 * nonce, so the browser refused it under every CSP preset but development
 * and window.modalManager was never defined (#1549). It is bundled now.
 *
 * The bundle runs on every page, so it only picks up elements the component
 * marks with data-vanilla-modal, never any other `.modal` markup.
 *
 * Usage: window.modalManager.open('modalId') / .close('modalId') / .closeAll()
 */
class ModalManager {
    constructor() {
        this.modals = new Map();

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', () => this.boot());
        } else {
            this.boot();
        }
    }

    boot() {
        this.registerModals();
        this.setupEventListeners();
    }

    registerModals() {
        document.querySelectorAll('[data-vanilla-modal]').forEach((modal) => {
            if (modal.id) {
                this.modals.set(modal.id, {
                    element: modal,
                    overlay: modal.querySelector('.modal-overlay'),
                    content: modal.querySelector('.modal-content'),
                    isOpen: false,
                });
            }
        });
    }

    setupEventListeners() {
        if (this.modals.size === 0) {
            return;
        }

        this.modals.forEach((modal, modalId) => {
            // Overlay click closes a dismissible modal
            if (modal.overlay) {
                modal.overlay.addEventListener('click', () => {
                    if (modal.element.dataset.dismissible === 'true') {
                        this.close(modalId);
                    }
                });
            }

            const cancelBtn = modal.element.querySelector('.modal-cancel-btn');
            if (cancelBtn) {
                cancelBtn.addEventListener('click', () => this.close(modalId));
            }

            const closeBtn = modal.element.querySelector('.modal-close-btn');
            if (closeBtn) {
                closeBtn.addEventListener('click', () => this.close(modalId));
            }

            // A confirm button tied to a form submits that form
            const confirmBtn = modal.element.querySelector('.modal-confirm-btn');
            if (confirmBtn && confirmBtn.hasAttribute('form')) {
                confirmBtn.addEventListener('click', () => {
                    const form = document.getElementById(confirmBtn.getAttribute('form'));
                    if (form) {
                        form.submit();
                    }
                    this.close(modalId);
                });
            }
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                this.closeAll();
            }
        });
    }

    open(modalId) {
        const modal = this.modals.get(modalId);
        if (!modal || modal.isOpen) return;

        modal.element.classList.remove('hidden');
        modal.isOpen = true;

        requestAnimationFrame(() => {
            modal.overlay.style.opacity = '1';
            modal.content.style.opacity = '1';
            modal.content.style.transform = 'scale(1)';
        });

        // Keep the page behind from scrolling
        document.body.style.overflow = 'hidden';
    }

    close(modalId) {
        const modal = this.modals.get(modalId);
        if (!modal || !modal.isOpen) return;

        modal.overlay.style.opacity = '0';
        modal.content.style.opacity = '0';
        modal.content.style.transform = 'scale(0.95)';

        setTimeout(() => {
            modal.element.classList.add('hidden');
            modal.isOpen = false;

            // Restore scrolling only once every modal is closed
            const anyOpen = Array.from(this.modals.values()).some((m) => m.isOpen);
            if (!anyOpen) {
                document.body.style.overflow = '';
            }
        }, 300);
    }

    closeAll() {
        this.modals.forEach((modal, modalId) => {
            if (modal.isOpen) {
                this.close(modalId);
            }
        });
    }
}

window.modalManager = new ModalManager();
