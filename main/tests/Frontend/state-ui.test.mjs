import test from 'node:test';
import assert from 'node:assert/strict';
import { mountStateUi } from '../../resources/js/state-ui.js';

test('state UI toggles offline banner, publishes reconnect feedback, and manages form submitting states', () => {
    const winListeners = {};
    const docListeners = {};
    const dispatched = [];
    const offlineBanner = { hidden: true };

    const makeClassList = () => {
        const set = new Set();
        return {
            add: (name) => set.add(name),
            remove: (name) => set.delete(name),
            contains: (name) => set.has(name),
        };
    };

    const submitButton = {
        disabled: false,
        classList: makeClassList(),
        attrs: {},
        setAttribute(k, v) { this.attrs[k] = v; },
        removeAttribute(k) { delete this.attrs[k]; },
    };

    class FakeForm {
        constructor() {
            this.attrs = new Set();
        }
        hasAttribute(name) { return this.attrs.has(name); }
        closest() { return null; }
        checkValidity() { return true; }
        querySelector() { return submitButton; }
    }

    const doc = {
        documentElement: { dataset: {} },
        body: {},
        querySelector(sel) { return sel === '[data-offline-banner]' ? offlineBanner : null; },
        querySelectorAll(sel) { return sel.includes('is-submitting') ? [submitButton] : []; },
        addEventListener(type, fn) { docListeners[type] = fn; },
        dispatchEvent(ev) { dispatched.push(ev); },
    };
    doc.body.ownerDocument = doc;

    const win = {
        navigator: { onLine: true },
        HTMLFormElement: FakeForm,
        CustomEvent: class { constructor(type, init) { this.type = type; this.detail = init?.detail; } },
        addEventListener(type, fn) { winListeners[type] = fn; },
    };
    doc.defaultView = win;

    mountStateUi(doc, win);
    assert.equal(offlineBanner.hidden, true);
    assert.equal(doc.documentElement.dataset.networkState, 'online');

    // Going offline reveals the offline banner
    win.navigator.onLine = false;
    winListeners.offline();
    assert.equal(offlineBanner.hidden, false);
    assert.equal(doc.documentElement.dataset.networkState, 'offline');

    // Returning online hides the banner and publishes a success feedback event
    win.navigator.onLine = true;
    winListeners.online();
    assert.equal(offlineBanner.hidden, true);
    assert.equal(dispatched.length, 1);
    assert.equal(dispatched[0].detail.kind, 'success');

    // Valid form submission marks the submitter busy; pageshow clears it
    const form = new FakeForm();
    docListeners.submit({ target: form, submitter: submitButton, defaultPrevented: false });
    assert.equal(submitButton.classList.contains('is-submitting'), true);
    assert.equal(submitButton.attrs['aria-busy'], 'true');

    winListeners.pageshow();
    assert.equal(submitButton.classList.contains('is-submitting'), false);
    assert.equal('aria-busy' in submitButton.attrs, false);
});
