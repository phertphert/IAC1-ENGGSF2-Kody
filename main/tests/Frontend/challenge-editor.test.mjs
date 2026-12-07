import test from 'node:test';
import assert from 'node:assert/strict';
import { mountUnsavedChanges } from '../../resources/js/unsaved-changes.js';
import {
    applyAutoPair,
    applyClosingOutdent,
    applyDuplicateLine,
    applySmartBackspace,
    applySmartEnter,
    applyTabIndent,
    applyToggleComment,
    cursorPosition,
    lineNumbersText,
    mountChallengeEditor,
    mountChallengeTimer,
    utf8ByteLength,
} from '../../resources/js/challenge-editor.js';

test('challenge editor line numbers and utf-8 byte lengths are accurate', () => {
    assert.equal(lineNumbersText(''), '1');
    assert.equal(lineNumbersText('a\nb\nc'), '1\n2\n3');
    assert.equal(utf8ByteLength('print("hi")'), 11);
    assert.equal(utf8ByteLength('✓'), 3);
});

test('challenge editor Tab and Shift+Tab indent and outdent single and multi-line selections', () => {
    const inserted = applyTabIndent('x = 1', 0, 0, false);
    assert.equal(inserted.value, '    x = 1');
    assert.equal(inserted.start, 4);

    const multi = applyTabIndent('a = 1\nb = 2', 0, 11, false);
    assert.equal(multi.value, '    a = 1\n    b = 2');

    const outdented = applyTabIndent(multi.value, 0, multi.value.length, true);
    assert.equal(outdented.value, 'a = 1\nb = 2');
});

test('challenge editor releases Tab focus after Escape and can undo a starter reset', () => {
    const listeners = {};
    let focused = false;
    const textarea = {
        value: 'print(1)\nprint(2)',
        selectionStart: 0,
        selectionEnd: 0,
        scrollTop: 0,
        addEventListener(type, fn) { listeners[type] = fn; },
        focus() { focused = true; },
        dispatchEvent(event) { listeners[event.type]?.(event); },
        setSelectionRange(start, end) { this.selectionStart = start; this.selectionEnd = end; },
        setRangeText(text, start, end) { this.value = this.value.slice(0, start) + text + this.value.slice(end); },
    };
    const gutter = { textContent: '', scrollTop: 0 };
    const bytesLabel = { textContent: '', dataset: {} };
    let resetClick = null;
    const resetButton = {
        hidden: true,
        addEventListener(type, fn) { if (type === 'click') resetClick = fn; },
    };
    let undoClick;
    let undoFocused = false;
    const undoButton = {
        hidden: true,
        focus() { undoFocused = true; },
        addEventListener(type, fn) { if (type === 'click') undoClick = fn; },
    };
    let hintClick;
    const hintButton = { hidden: true, addEventListener(type, fn) { if (type === 'click') hintClick = fn; } };
    const form = {
        querySelector(selector) {
            if (selector === '[data-editor-insert-hint]') return hintButton;
            if (selector === '[data-editor-bytes]') return bytesLabel;
            if (selector === '[data-editor-reset-starter]') return resetButton;
            if (selector === '[data-editor-undo-reset]') return undoButton;
            return null;
        },
    };
    const root = {
        dataset: { starterCode: 'print(1)', hintComment: '# Print only the output.' },
        closest() { return form; },
        querySelector(selector) {
            if (selector === 'textarea.challenge-source') return textarea;
            if (selector === '[data-editor-gutter]') return gutter;
            return null;
        },
    };

    mountChallengeEditor(root);
    assert.equal(gutter.textContent, '1\n2');
    assert.equal(bytesLabel.textContent, '17 / 65,536 bytes');
    assert.equal(resetButton.hidden, false);

    // Tab indents by default
    let prevented = false;
    listeners.keydown({ key: 'Tab', shiftKey: false, preventDefault() { prevented = true; } });
    assert.equal(prevented, true);
    assert.equal(textarea.value.startsWith('    print(1)'), true);

    // Escape releases Tab so keyboard users are never trapped (WCAG 2.1.2)
    prevented = false;
    listeners.keydown({ key: 'Escape', preventDefault() { prevented = true; } });
    listeners.keydown({ key: 'Tab', shiftKey: false, preventDefault() { prevented = true; } });
    assert.equal(prevented, false);

    hintClick();
    assert.equal(textarea.value, '# Print only the output.\n    print(1)\nprint(2)');
    assert.equal(hintButton.disabled, true);

    const beforeReset = textarea.value;
    textarea.setSelectionRange(2, 5);
    textarea.scrollTop = 24;
    // Reset restores starter code and offers a keyboard-accessible undo.
    resetClick();
    assert.equal(textarea.value, 'print(1)');
    assert.equal(resetButton.hidden, true);
    assert.equal(undoButton.hidden, false);
    assert.equal(undoFocused, true);
    undoClick();
    assert.equal(textarea.value, beforeReset);
    assert.deepEqual([textarea.selectionStart, textarea.selectionEnd, textarea.scrollTop], [2, 5, 24]);
    assert.equal(undoButton.hidden, true);
    assert.equal(focused, true);
});

test('challenge leave warning protects changed source, including after returning from a submission', () => {
    const source = { name: 'source_code', type: 'textarea', value: 'starter', closest: () => null };
    const formEvents = {};
    const windowEvents = {};
    const form = {
        closest: () => form,
        querySelectorAll(selector) { assert.equal(selector, 'textarea.challenge-source'); return [source]; },
        addEventListener(type, fn) { formEvents[type] = fn; },
    };
    const doc = { querySelectorAll: () => [form] };
    const win = { addEventListener(type, fn) { windowEvents[type] = fn; } };
    mountUnsavedChanges(doc, win, { roots: 'form[data-challenge-solution]', fields: 'textarea.challenge-source' });
    const warns = () => {
        const event = { preventDefault() { this.prevented = true; } };
        windowEvents.beforeunload(event);
        return Boolean(event.prevented);
    };
    assert.equal(warns(), false);
    source.value = 'edited';
    assert.equal(warns(), true);
    formEvents.submit({ target: form, defaultPrevented: true });
    assert.equal(warns(), true);
    formEvents.submit({ target: form, defaultPrevented: false });
    assert.equal(warns(), false);
    windowEvents.pageshow();
    assert.equal(warns(), true);
    source.value = 'starter';
    assert.equal(warns(), false);
});

test('challenge editor Enter inherits previous indentation and auto-indents block openers', () => {
    // Inherits leading spaces on plain line
    const plain = applySmartEnter('    x = 1', 9, 9);
    assert.equal(plain.value, '    x = 1\n    ');
    assert.equal(plain.start, 14);

    // Adds an extra indent level after Python colon
    const colon = applySmartEnter('    if x > 0:', 13, 13);
    assert.equal(colon.value, '    if x > 0:\n        ');
    assert.equal(colon.start, 22);

    // Expands empty brace pair cleanly onto three lines
    const braces = applySmartEnter('    if (ok) {}', 13, 13);
    assert.equal(braces.value, '    if (ok) {\n        \n    }');
    assert.equal(braces.start, 22);
});

test('challenge editor auto-pairs brackets/quotes, skips closers, outdents closing braces and smart-backspaces', () => {
    const paired = applyAutoPair('print', 5, 5, '(');
    assert.deepEqual(paired, { value: 'print()', start: 6, end: 6 });

    const wrapped = applyAutoPair('hello', 0, 5, '"');
    assert.deepEqual(wrapped, { value: '"hello"', start: 1, end: 6 });

    const skipped = applyAutoPair('print()', 6, 6, ')');
    assert.deepEqual(skipped, { value: 'print()', start: 7, end: 7 });

    // Does not auto-pair apostrophe inside contractions
    assert.equal(applyAutoPair("don", 3, 3, "'"), null);

    // Outdents closing brace on whitespace-only indented line
    const outdented = applyClosingOutdent('if (ok) {\n        ', 18, 18, '}');
    assert.equal(outdented.value, 'if (ok) {\n    }');

    // Smart backspace removes empty pair and tab-stop indent
    const delPair = applySmartBackspace('print()', 6, 6);
    assert.deepEqual(delPair, { value: 'print', start: 5, end: 5 });

    const delIndent = applySmartBackspace('        ', 8, 8);
    assert.deepEqual(delIndent, { value: '    ', start: 4, end: 4 });
});

test('challenge editor toggles comments, duplicates lines, tracks cursor and mounts pace timer', () => {
    const commented = applyToggleComment('    x = 1\n    y = 2', 4, 19, 'python');
    assert.equal(commented.value, '    # x = 1\n    # y = 2');
    const uncommented = applyToggleComment(commented.value, 4, commented.value.length, 'python');
    assert.equal(uncommented.value, '    x = 1\n    y = 2');

    const cppCommented = applyToggleComment('int x = 1;', 0, 10, 'cpp');
    assert.equal(cppCommented.value, '// int x = 1;');

    const duplicated = applyDuplicateLine('x = 1\ny = 2', 2, 2);
    assert.equal(duplicated.value, 'x = 1\nx = 1\ny = 2');

    assert.deepEqual(cursorPosition('abc\ndefg', 6), { line: 2, column: 3 });

    // Challenge pace timer tracks countdown, pause/resume, reset and tab switches
    const clock = { textContent: '' };
    const status = { textContent: '' };
    const bar = { style: { width: '' } };
    const focusBadge = { textContent: '', dataset: {} };
    let toggleClick;
    let resetClick;
    const toggleBtn = { textContent: '', attrs: {}, setAttribute(k, v) { this.attrs[k] = v; }, addEventListener(t, fn) { if (t === 'click') toggleClick = fn; } };
    const resetBtn = { addEventListener(t, fn) { if (t === 'click') resetClick = fn; } };
    let visHandler;
    const doc = {
        visibilityState: 'visible',
        addEventListener(t, fn) { if (t === 'visibilitychange') visHandler = fn; },
    };
    const root = {
        isConnected: true,
        dataset: { targetMinutes: '15', challengeKey: 'test-1' },
        ownerDocument: doc,
        querySelector(sel) {
            return {
                '[data-challenge-timer-clock]': clock,
                '[data-challenge-timer-status]': status,
                '[data-challenge-timer-bar]': bar,
                '[data-challenge-focus]': focusBadge,
                '[data-challenge-timer-toggle]': toggleBtn,
                '[data-challenge-timer-reset]': resetBtn,
            }[sel] ?? null;
        },
    };
    let tickFn;
    const store = new Map();
    const win = {
        setInterval(fn) { tickFn = fn; return 1; },
        clearInterval() {},
        sessionStorage: {
            getItem: (k) => store.get(k) ?? null,
            setItem: (k, v) => store.set(k, v),
        },
    };

    mountChallengeTimer(root, win);
    assert.equal(clock.textContent, '15:00');
    assert.equal(focusBadge.textContent, 'Focused');
    tickFn();
    assert.equal(clock.textContent, '14:59');
    doc.visibilityState = 'hidden';
    visHandler();
    assert.equal(focusBadge.textContent, 'Left tab 1×');
    toggleClick();
    assert.equal(status.textContent, 'Paused');
    tickFn();
    assert.equal(clock.textContent, '14:59');
    resetClick();
    assert.equal(clock.textContent, '15:00');
    assert.equal(focusBadge.textContent, 'Focused');
});
