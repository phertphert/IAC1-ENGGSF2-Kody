import { publishFeedback } from './feedback.js';

// Global UI state enhancements: offline/online awareness and accessible form-submitting states.
export function mountStateUi(doc, win) {
    if (!doc || !win) return;

    const offlineBanner = doc.querySelector('[data-offline-banner]');
    const syncNetworkState = (notifyOnline = false) => {
        const offline = win.navigator?.onLine === false;
        doc.documentElement.dataset.networkState = offline ? 'offline' : 'online';
        if (offlineBanner) offlineBanner.hidden = !offline;
        if (!offline && notifyOnline) {
            publishFeedback(doc.body ?? doc.documentElement, 'Back online. Your connection has been restored.', 'success');
        }
    };

    syncNetworkState(false);
    win.addEventListener('offline', () => syncNetworkState(false));
    win.addEventListener('online', () => syncNetworkState(true));

    const clearSubmitting = () => {
        doc.querySelectorAll('button.is-submitting, input.is-submitting').forEach((button) => {
            button.classList.remove('is-submitting');
            button.removeAttribute('aria-busy');
        });
    };

    doc.addEventListener('submit', (event) => {
        const form = event.target;
        if (event.defaultPrevented || !(form instanceof win.HTMLFormElement)) return;
        if (form.hasAttribute('data-no-loading') || form.closest('[data-practice-quiz]')) return;
        if (typeof form.checkValidity === 'function' && !form.checkValidity()) return;

        const submitter = event.submitter ?? form.querySelector('button[type="submit"], button:not([type])');
        if (!submitter || submitter.disabled) return;
        submitter.classList.add('is-submitting');
        submitter.setAttribute('aria-busy', 'true');
    });

    win.addEventListener('pageshow', clearSubmitting);
}
