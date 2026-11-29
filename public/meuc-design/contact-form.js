(() => {
    'use strict';
    const form = document.querySelector('[data-contact-form]');
    if (!form || !window.fetch || !window.AbortController) return;
    const button = form.querySelector('button[type="submit"]');
    const label = form.querySelector('[data-contact-submit-label]');
    const icon = button.querySelector('i');
    const feedback = form.querySelector('[data-contact-feedback]');
    const readyLabel = label.textContent;
    let pending = null;

    function busy(value) {
        button.disabled = value;
        form.setAttribute('aria-busy', String(value));
        label.textContent = value ? form.dataset.pending : readyLabel;
        icon.className = value ? 'fas fa-spinner fa-spin' : 'fas fa-paper-plane';
    }
    function message(text, state) {
        feedback.textContent = text;
        feedback.dataset.state = state;
        feedback.focus({preventScroll: true});
    }
    function clearErrors() {
        form.querySelectorAll('[data-contact-error]').forEach(node => { node.textContent = ''; });
        form.querySelectorAll('[aria-invalid]').forEach(node => node.removeAttribute('aria-invalid'));
        feedback.textContent = '';
        delete feedback.dataset.state;
    }
    function invalid(errors) {
        form.querySelectorAll('[data-contact-error]').forEach(node => {
            const field = node.dataset.contactError;
            const error = errors && errors[field];
            if (!error) return;
            node.textContent = Array.isArray(error) ? error[0] : String(error);
            form.elements.namedItem(field)?.setAttribute('aria-invalid', 'true');
        });
        message(form.dataset.invalid, 'error');
        form.querySelector('[aria-invalid="true"]')?.focus();
    }

    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (pending) return;
        clearErrors();
        const controller = new AbortController();
        pending = controller;
        const data = new FormData(form);
        busy(true);
        const timeout = window.setTimeout(() => controller.abort(), 30000);
        try {
            const response = await fetch(form.action, {
                method: 'POST', body: data, credentials: 'same-origin',
                headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'},
                signal: controller.signal,
            });
            if (response.status === 419) {
                message(form.dataset.sessionExpired, 'error');
                return;
            }
            if (response.status === 429) {
                message(form.dataset.rateLimit, 'error');
                return;
            }
            const result = await response.json();
            if (response.status === 422 || result.code === 0) {
                invalid(result.error_message || result.errors);
            } else if (response.ok && result.code === 1 && typeof result.success_message === 'string') {
                form.reset();
                message(result.success_message, 'success');
            } else {
                message(form.dataset.unconfirmed, 'error');
            }
        } catch (error) {
            // A failed/late response does not prove the message was not received.
            // Keep the visitor's text and never retry a POST automatically.
            message(form.dataset.unconfirmed, 'error');
        } finally {
            window.clearTimeout(timeout);
            if (pending === controller) {
                pending = null;
                busy(false);
            }
        }
    });
    window.addEventListener('pagehide', () => pending?.abort());
    window.addEventListener('pageshow', event => {
        if (event.persisted) {
            pending?.abort();
            pending = null;
            busy(false);
        }
    });
})();
