const BOOT_KEY = 'kody-booted';

const OUTGOING_COPY = {
    login: {
        eyebrow: 'SIGNING IN',
        title: 'Signing you in…',
        subtitle: 'Checking your account and loading your workspace…',
        art: 'mascot',
    },
    register: {
        eyebrow: 'CREATING ACCOUNT',
        title: 'Creating your Kody account…',
        subtitle: 'Getting everything ready for your first adventure…',
        art: 'celebration',
    },
    'google-oauth': {
        eyebrow: 'GOOGLE ACCOUNT',
        title: 'Connecting to Google…',
        subtitle: 'Redirecting you securely to Google sign-in…',
        art: 'mascot',
    },
    'google-register': {
        eyebrow: 'GOOGLE SIGN-UP',
        title: 'Finishing your account…',
        subtitle: 'Setting up your Kody profile and workspace…',
        art: 'celebration',
    },
    logout: {
        eyebrow: 'SIGNING OUT',
        title: 'Signing you out…',
        subtitle: 'Saving your session state safely…',
        art: 'mascot',
    },
};

function readSession(win, key) {
    try {
        return win.sessionStorage.getItem(key);
    } catch {
        return null;
    }
}

function writeSession(win, key, value) {
    try {
        win.sessionStorage.setItem(key, value);
    } catch {
        // Private browsing or disabled storage: skip persistence gracefully.
    }
}

export function mountKodySplash(doc, win) {
    const splash = doc.querySelector('[data-kody-splash]');
    if (!splash) return;

    const root = doc.documentElement;
    const reducedMotion = win.matchMedia?.('(prefers-reduced-motion: reduce)').matches ?? false;
    const serverTransition = (splash.dataset.kodyTransition || '').trim();
    const shouldShowOnLoad = root.dataset.kodyBoot === 'loading' || serverTransition !== '' || readSession(win, BOOT_KEY) !== '1';

    let dismissTimer = null;
    let safetyTimer = null;
    let fadeTimer = null;
    let outgoingSafetyTimer = null;
    let dismissed = false;

    const clearTimers = () => {
        if (dismissTimer !== null) win.clearTimeout(dismissTimer);
        if (safetyTimer !== null) win.clearTimeout(safetyTimer);
        if (fadeTimer !== null) win.clearTimeout(fadeTimer);
        if (outgoingSafetyTimer !== null) win.clearTimeout(outgoingSafetyTimer);
        dismissTimer = safetyTimer = fadeTimer = outgoingSafetyTimer = null;
    };

    const finishHide = () => {
        clearTimers();
        splash.hidden = true;
        splash.classList.remove('is-leaving', 'is-outgoing');
        delete root.dataset.kodyBoot;
        root.classList.add('kody-page-ready');
    };

    const dismiss = () => {
        if (dismissed) return;
        dismissed = true;
        writeSession(win, BOOT_KEY, '1');
        if (reducedMotion) {
            finishHide();
            return;
        }
        splash.classList.add('is-leaving');
        root.classList.add('kody-page-ready');
        fadeTimer = win.setTimeout(finishHide, 320);
    };

    if (shouldShowOnLoad) {
        splash.hidden = false;
        root.dataset.kodyBoot = 'loading';
        const startedAt = typeof win.__kodyBootStart === 'number' ? win.__kodyBootStart : Date.now();
        const minDuration = reducedMotion ? 120 : (serverTransition ? 620 : 520);

        const scheduleDismiss = () => {
            if (dismissed) return;
            const elapsed = Date.now() - startedAt;
            const remaining = Math.max(0, minDuration - elapsed);
            if (dismissTimer !== null) win.clearTimeout(dismissTimer);
            dismissTimer = win.setTimeout(dismiss, remaining);
        };

        const waitForAssets = () => {
            const fontsReady = doc.fonts?.ready
                ? Promise.race([doc.fonts.ready, new Promise(resolve => win.setTimeout(resolve, 450))])
                : Promise.resolve();
            fontsReady.then(scheduleDismiss, scheduleDismiss);
        };

        if (doc.readyState === 'complete') {
            waitForAssets();
        } else {
            win.addEventListener('load', waitForAssets, { once: true });
        }

        // Never let a slow external resource trap the loading screen.
        safetyTimer = win.setTimeout(dismiss, reducedMotion ? 400 : 2400);
    } else {
        finishHide();
    }

    const showOutgoing = (kind) => {
        const copy = OUTGOING_COPY[kind];
        if (!copy) return;
        clearTimers();
        dismissed = false;
        const eyebrow = splash.querySelector('[data-splash-eyebrow]');
        const title = splash.querySelector('[data-splash-title]');
        const subtitle = splash.querySelector('[data-splash-subtitle]');
        const art = splash.querySelector('[data-splash-art]');
        if (eyebrow) eyebrow.textContent = copy.eyebrow;
        if (title) title.textContent = copy.title;
        if (subtitle) subtitle.textContent = copy.subtitle;
        if (art) {
            const nextSrc = copy.art === 'celebration' ? splash.dataset.celebrationSrc : splash.dataset.mascotSrc;
            if (nextSrc) art.setAttribute('src', nextSrc);
        }
        splash.setAttribute('aria-label', copy.title);
        splash.classList.remove('is-leaving');
        splash.classList.add('is-outgoing');
        splash.hidden = false;
        root.dataset.kodyBoot = 'loading';
        // Release if navigation is aborted or stalls.
        outgoingSafetyTimer = win.setTimeout(finishHide, 8000);
    };

    doc.addEventListener('submit', event => {
        const form = event.target instanceof HTMLFormElement ? event.target : null;
        if (!form || event.defaultPrevented) return;
        const kind = form.dataset.kodyTransitionForm;
        if (!kind) return;
        if (typeof form.checkValidity === 'function' && !form.checkValidity()) return;
        showOutgoing(kind);
    });

    // Always restore cleanly on browser back/forward cache navigation.
    win.addEventListener('pageshow', event => {
        if (event.persisted) {
            dismissed = true;
            finishHide();
        }
    });
    win.addEventListener('pagehide', () => {
        clearTimers();
        splash.hidden = true;
        splash.classList.remove('is-leaving', 'is-outgoing');
        delete root.dataset.kodyBoot;
    });
}
