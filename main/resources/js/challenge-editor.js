const MAX_BYTES = 65536;
const INDENT = '    ';
const PAIRS = Object.freeze({ '(': ')', '[': ']', '{': '}', '"': '"', "'": "'" });
const CLOSERS = new Set(Object.values(PAIRS));
const BLOCK_OPENERS = new Set(['{', ':', '(', '[']);

export function utf8ByteLength(text) {
    return new TextEncoder().encode(text).length;
}

export function lineNumbersText(text) {
    const count = Math.max(1, text.split('\n').length);
    return Array.from({ length: count }, (_, index) => String(index + 1)).join('\n');
}

export function cursorPosition(value, index) {
    const safe = Math.max(0, Math.min(value.length, Number(index) || 0));
    const before = value.slice(0, safe);
    const lines = before.split('\n');
    return {
        line: lines.length,
        column: (lines.at(-1)?.length ?? 0) + 1,
    };
}

export function applyTabIndent(value, start, end, outdent = false) {
    if (!outdent && start === end) {
        return {
            value: value.slice(0, start) + INDENT + value.slice(end),
            start: start + INDENT.length,
            end: start + INDENT.length,
        };
    }

    const lineStart = value.lastIndexOf('\n', Math.max(0, start - 1)) + 1;
    const block = value.slice(lineStart, end);
    const lines = block.split('\n');
    let firstDelta = 0;
    let totalDelta = 0;

    const updated = lines.map((line, index) => {
        if (outdent) {
            const match = line.match(/^( {1,4}|\t)/);
            if (!match) return line;
            const removed = match[0].length;
            if (index === 0) firstDelta = -removed;
            totalDelta -= removed;
            return line.slice(removed);
        }
        if (index === 0) firstDelta = INDENT.length;
        totalDelta += INDENT.length;
        return INDENT + line;
    });

    return {
        value: value.slice(0, lineStart) + updated.join('\n') + value.slice(end),
        start: Math.max(lineStart, start + firstDelta),
        end: Math.max(lineStart, end + totalDelta),
    };
}

export function applySmartEnter(value, start, end) {
    const lineStart = value.lastIndexOf('\n', Math.max(0, start - 1)) + 1;
    const beforeOnLine = value.slice(lineStart, start);
    const leadingIndent = beforeOnLine.match(/^[ \t]*/)?.[0] ?? '';
    const trimmedBefore = beforeOnLine.trimEnd();
    const prevChar = trimmedBefore.slice(-1);
    const nextChar = value.slice(end, end + 1);

    // Expand empty bracket pair: {|} -> {\n    |\n}
    if (start === end && PAIRS[prevChar] && PAIRS[prevChar] === nextChar && (prevChar === '{' || prevChar === '(' || prevChar === '[')) {
        const innerIndent = leadingIndent + INDENT;
        const insertion = `\n${innerIndent}\n${leadingIndent}`;
        const caret = start + 1 + innerIndent.length;
        return {
            value: value.slice(0, start) + insertion + value.slice(end),
            start: caret,
            end: caret,
        };
    }

    const extraIndent = BLOCK_OPENERS.has(prevChar) ? INDENT : '';
    const nextIndent = leadingIndent + extraIndent;
    const insertion = `\n${nextIndent}`;
    const caret = start + insertion.length;
    return {
        value: value.slice(0, start) + insertion + value.slice(end),
        start: caret,
        end: caret,
    };
}

export function applyAutoPair(value, start, end, key) {
    const close = PAIRS[key];
    const nextChar = value.slice(end, end + 1);
    const prevChar = start > 0 ? value.slice(start - 1, start) : '';

    // Wrap selected text in matching pair
    if (close && start !== end) {
        const selected = value.slice(start, end);
        return {
            value: value.slice(0, start) + key + selected + close + value.slice(end),
            start: start + 1,
            end: end + 1,
        };
    }

    // Skip over matching closing character when cursor is right before it
    if (start === end && CLOSERS.has(key) && nextChar === key) {
        if (key !== '"' && key !== "'" || prevChar !== '\\') {
            return {
                value,
                start: start + 1,
                end: start + 1,
            };
        }
    }

    if (!close) return null;

    // Avoid auto-pairing quotes mid-word (e.g. "don't")
    if ((key === '"' || key === "'") && /[A-Za-z0-9_\\]/.test(prevChar)) {
        return null;
    }

    // Only auto-pair when followed by whitespace, EOF, or a closing delimiter
    if (nextChar !== '' && !/[\s)\]},;:]/.test(nextChar)) {
        return null;
    }

    return {
        value: value.slice(0, start) + key + close + value.slice(end),
        start: start + 1,
        end: start + 1,
    };
}

export function applyClosingOutdent(value, start, end, key) {
    if (start !== end || !['}', ']', ')'].includes(key)) return null;
    const lineStart = value.lastIndexOf('\n', Math.max(0, start - 1)) + 1;
    const beforeOnLine = value.slice(lineStart, start);
    if (!/^[ ]{4,}$/.test(beforeOnLine)) return null;
    const nextIndent = beforeOnLine.slice(0, beforeOnLine.length - INDENT.length);
    const insertion = nextIndent + key;
    return {
        value: value.slice(0, lineStart) + insertion + value.slice(end),
        start: lineStart + insertion.length,
        end: lineStart + insertion.length,
    };
}

export function applySmartBackspace(value, start, end) {
    if (start !== end || start <= 0) return null;
    const prevChar = value.slice(start - 1, start);
    const nextChar = value.slice(start, start + 1);

    // Delete both characters of an empty auto-inserted pair
    if (PAIRS[prevChar] && PAIRS[prevChar] === nextChar) {
        return {
            value: value.slice(0, start - 1) + value.slice(start + 1),
            start: start - 1,
            end: start - 1,
        };
    }

    // Delete back to previous 4-space tab stop when in leading whitespace
    const lineStart = value.lastIndexOf('\n', start - 1) + 1;
    const beforeOnLine = value.slice(lineStart, start);
    if (/^[ ]{2,}$/.test(beforeOnLine)) {
        const remainder = beforeOnLine.length % INDENT.length;
        const remove = remainder === 0 ? INDENT.length : remainder;
        return {
            value: value.slice(0, start - remove) + value.slice(start),
            start: start - remove,
            end: start - remove,
        };
    }

    return null;
}

export function applyToggleComment(value, start, end, language = 'python') {
    const prefix = language === 'python' ? '#' : '//';
    const lineStart = value.lastIndexOf('\n', Math.max(0, start - 1)) + 1;
    const lineEndIdx = value.indexOf('\n', end);
    const blockEnd = lineEndIdx === -1 ? value.length : lineEndIdx;
    const lines = value.slice(lineStart, blockEnd).split('\n');
    const nonEmpty = lines.filter((line) => line.trim() !== '');
    const allCommented = nonEmpty.length > 0 && nonEmpty.every((line) => line.trimStart().startsWith(prefix));

    let firstDelta = 0;
    let totalDelta = 0;
    const updated = lines.map((line, index) => {
        if (line.trim() === '') return line;
        if (allCommented) {
            const match = line.match(new RegExp(`^([ \\t]*)${prefix === '#' ? '#' : '\\/\\/'} ?`));
            if (!match) return line;
            const removed = match[0].length - match[1].length;
            if (index === 0) firstDelta = -removed;
            totalDelta -= removed;
            return match[1] + line.slice(match[0].length);
        }
        const indentMatch = line.match(/^[ \t]*/);
        const lead = indentMatch ? indentMatch[0] : '';
        const added = prefix.length + 1;
        if (index === 0) firstDelta = added;
        totalDelta += added;
        return `${lead}${prefix} ${line.slice(lead.length)}`;
    });

    return {
        value: value.slice(0, lineStart) + updated.join('\n') + value.slice(blockEnd),
        start: Math.max(lineStart, start + firstDelta),
        end: Math.max(lineStart, end + totalDelta),
    };
}

export function applyDuplicateLine(value, start, end) {
    const lineStart = value.lastIndexOf('\n', Math.max(0, start - 1)) + 1;
    const lineEndIdx = value.indexOf('\n', end);
    const blockEnd = lineEndIdx === -1 ? value.length : lineEndIdx;
    const block = value.slice(lineStart, blockEnd);
    const insertion = `\n${block}`;
    const offset = block.length + 1;
    return {
        value: value.slice(0, blockEnd) + insertion + value.slice(blockEnd),
        start: start + offset,
        end: end + offset,
    };
}

export function mountChallengeEditor(root) {
    if (!root || root.dataset.editorMounted === 'true') return;
    const textarea = root.querySelector('textarea.challenge-source');
    const gutter = root.querySelector('[data-editor-gutter]');
    if (!textarea) return;
    root.dataset.editorMounted = 'true';

    const form = root.closest('form');
    const bytesLabel = form?.querySelector('[data-editor-bytes]');
    const cursorLabel = form?.querySelector('[data-editor-cursor]');
    const resetButton = form?.querySelector('[data-editor-reset-starter]');
    const undoButton = form?.querySelector('[data-editor-undo-reset]');
    const starterCode = root.dataset.starterCode ?? '';
    const language = root.dataset.language ?? 'python';
    let beforeReset = null;
    const hintButton = form?.querySelector('[data-editor-insert-hint]');
    const hint = root.dataset.hintComment ?? '';
    let escapeTab = false;

    const syncCursor = () => {
        if (!cursorLabel) return;
        const pos = cursorPosition(textarea.value, textarea.selectionStart);
        cursorLabel.textContent = `Ln ${pos.line}, Col ${pos.column}`;
    };

    const syncHeight = () => {
        if (!gutter || typeof textarea.clientHeight !== 'number' || textarea.clientHeight <= 0) return;
        gutter.style.height = `${textarea.clientHeight}px`;
    };

    const sync = () => {
        if (gutter) {
            gutter.textContent = lineNumbersText(textarea.value);
            syncHeight();
            gutter.scrollTop = textarea.scrollTop;
        }
        if (bytesLabel) {
            const bytes = utf8ByteLength(textarea.value);
            bytesLabel.textContent = `${bytes.toLocaleString('en-US')} / ${MAX_BYTES.toLocaleString('en-US')} bytes`;
            bytesLabel.dataset.overLimit = String(bytes > MAX_BYTES);
        }
        if (hintButton && hint) {
            hintButton.hidden = false;
            hintButton.disabled = textarea.value.includes(hint) || utf8ByteLength(`${hint}\n${textarea.value}`) > MAX_BYTES;
        }
        if (resetButton && starterCode) {
            resetButton.hidden = textarea.value === starterCode;
        }
        if (undoButton) undoButton.hidden = beforeReset === null;
        syncCursor();
    };

    const applyEdit = (next) => {
        textarea.value = next.value;
        textarea.selectionStart = next.start;
        textarea.selectionEnd = next.end;
        sourceChanged();
    };
    const sourceChanged = () => textarea.dispatchEvent(new Event('input', { bubbles: true }));

    textarea.addEventListener('input', () => {
        escapeTab = false;
        if (textarea.value !== starterCode) beforeReset = null;
        sync();
    });
    textarea.addEventListener('scroll', () => {
        if (gutter) gutter.scrollTop = textarea.scrollTop;
    });
    textarea.addEventListener('keyup', syncCursor);
    textarea.addEventListener('click', syncCursor);
    textarea.addEventListener('select', syncCursor);
    textarea.addEventListener('blur', () => {
        escapeTab = false;
    });
    textarea.addEventListener('keydown', (event) => {
        const mod = Boolean(event.ctrlKey || event.metaKey);

        if (event.key === 'Escape') {
            escapeTab = true;
            return;
        }

        if (event.key === 'Tab' && !mod && !event.altKey) {
            if (escapeTab) {
                escapeTab = false;
                return;
            }
            event.preventDefault();
            applyEdit(applyTabIndent(textarea.value, textarea.selectionStart, textarea.selectionEnd, Boolean(event.shiftKey)));
            return;
        }

        escapeTab = false;

        if (event.key === 'Enter' && !mod && !event.altKey) {
            event.preventDefault();
            applyEdit(applySmartEnter(textarea.value, textarea.selectionStart, textarea.selectionEnd));
            return;
        }

        if (event.key === 'Backspace' && !mod && !event.altKey && !event.shiftKey) {
            const next = applySmartBackspace(textarea.value, textarea.selectionStart, textarea.selectionEnd);
            if (next) {
                event.preventDefault();
                applyEdit(next);
            }
            return;
        }

        if (mod && !event.altKey && event.key === '/') {
            event.preventDefault();
            applyEdit(applyToggleComment(textarea.value, textarea.selectionStart, textarea.selectionEnd, language));
            return;
        }

        if ((mod && !event.altKey && event.key?.toLowerCase() === 'd')
            || (event.altKey && event.shiftKey && event.key === 'ArrowDown')) {
            event.preventDefault();
            applyEdit(applyDuplicateLine(textarea.value, textarea.selectionStart, textarea.selectionEnd));
            return;
        }

        if (!mod && !event.altKey && typeof event.key === 'string' && event.key.length === 1) {
            const outdented = applyClosingOutdent(textarea.value, textarea.selectionStart, textarea.selectionEnd, event.key);
            if (outdented) {
                event.preventDefault();
                applyEdit(outdented);
                return;
            }
            const paired = applyAutoPair(textarea.value, textarea.selectionStart, textarea.selectionEnd, event.key);
            if (paired) {
                event.preventDefault();
                applyEdit(paired);
            }
        }
    });

    if (typeof ResizeObserver !== 'undefined' && typeof Element !== 'undefined' && gutter && textarea instanceof Element) {
        const resizeObserver = new ResizeObserver(syncHeight);
        resizeObserver.observe(textarea);
    }

    if (resetButton && starterCode) {
        resetButton.addEventListener('click', () => {
            beforeReset = { value: textarea.value, start: textarea.selectionStart, end: textarea.selectionEnd, scrollTop: textarea.scrollTop };
            textarea.value = starterCode;
            sourceChanged();
            (undoButton ?? textarea).focus();
        });
    }

    undoButton?.addEventListener('click', () => {
        if (beforeReset === null) return;
        const { value, start, end, scrollTop } = beforeReset;
        beforeReset = null;
        textarea.value = value;
        textarea.focus();
        textarea.setSelectionRange(start, end);
        textarea.scrollTop = scrollTop;
        sourceChanged();
    });

    if (hintButton && hint) {
        hintButton.addEventListener('click', () => {
            if (hintButton.disabled) return;
            textarea.setRangeText(`${hint}\n`, 0, 0, 'preserve');
            textarea.focus();
            sourceChanged();
        });
    }

    sync();
    if (typeof window !== 'undefined' && window.location.hash === '#source-code') {
        const target = new URLSearchParams(window.location.search).get('line');
        const lines = textarea.value.split('\n');
        if (target && /^[1-9]\d{0,5}$/.test(target) && Number(target) <= lines.length) {
            const index = Number(target) - 1;
            const start = lines.slice(0, index).reduce((length, line) => length + line.length + 1, 0);
            textarea.focus();
            textarea.setSelectionRange(start, start + lines[index].length);
            textarea.scrollTop = Math.max(0, (index - 2) * parseFloat(window.getComputedStyle(textarea).lineHeight));
            sync();
        }
    }
}

export function mountChallengeTimer(root, win = typeof window !== 'undefined' ? window : null) {
    if (!root || root.dataset.timerMounted === 'true') return;
    root.dataset.timerMounted = 'true';

    const doc = root.ownerDocument;
    const targetSeconds = Math.max(300, (Number(root.dataset.targetMinutes) || 15) * 60);
    const storageKey = `kody-challenge-timer:${root.dataset.challengeKey ?? 'default'}`;
    const clock = root.querySelector('[data-challenge-timer-clock]');
    const status = root.querySelector('[data-challenge-timer-status]');
    const bar = root.querySelector('[data-challenge-timer-bar]');
    const focusBadge = root.querySelector('[data-challenge-focus]');
    const toggleBtn = root.querySelector('[data-challenge-timer-toggle]');
    const resetBtn = root.querySelector('[data-challenge-timer-reset]');

    let elapsed = 0;
    let tabSwitches = 0;
    let paused = false;

    try {
        const saved = JSON.parse(win?.sessionStorage?.getItem(storageKey) ?? 'null');
        if (saved && typeof saved.elapsed === 'number' && saved.elapsed >= 0) {
            elapsed = Math.min(86400, Math.floor(saved.elapsed));
            tabSwitches = Math.max(0, Math.floor(Number(saved.tabSwitches) || 0));
        }
    } catch {}

    const persist = () => {
        try {
            win?.sessionStorage?.setItem(storageKey, JSON.stringify({ elapsed, tabSwitches }));
        } catch {}
    };

    const format = (seconds) => {
        const abs = Math.max(0, Math.floor(seconds));
        const mins = Math.floor(abs / 60);
        const secs = abs % 60;
        return `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
    };

    const render = () => {
        const remaining = targetSeconds - elapsed;
        const pct = Math.max(0, Math.min(100, (remaining / targetSeconds) * 100));
        if (clock) {
            clock.textContent = remaining >= 0 ? format(remaining) : `+${format(Math.abs(remaining))}`;
        }
        if (bar) {
            bar.style.width = `${pct}%`;
        }
        let tier = 'sprint';
        let label = 'Sprint pace';
        if (paused) {
            tier = 'paused';
            label = 'Paused';
        } else if (remaining <= 0) {
            tier = 'overtime';
            label = 'Overtime — take your time';
        } else if (remaining <= Math.min(180, targetSeconds * 0.2)) {
            tier = 'urgent';
            label = 'Final stretch';
        } else if (elapsed > targetSeconds * 0.5) {
            tier = 'steady';
            label = 'On target';
        }
        root.dataset.timerState = tier;
        if (status) status.textContent = label;
        if (focusBadge) {
            focusBadge.textContent = tabSwitches === 0 ? 'Focused' : `Left tab ${tabSwitches}×`;
            focusBadge.dataset.switched = String(tabSwitches > 0);
        }
        if (toggleBtn) {
            toggleBtn.textContent = paused ? 'Resume' : 'Pause';
            toggleBtn.setAttribute('aria-pressed', String(paused));
        }
    };

    render();

    const interval = win ? win.setInterval(() => {
        if (!root.isConnected) {
            win.clearInterval(interval);
            return;
        }
        if (!paused) {
            elapsed += 1;
            persist();
            render();
        }
    }, 1000) : null;

    doc?.addEventListener('visibilitychange', () => {
        if (!root.isConnected || paused) return;
        if (doc.visibilityState === 'hidden') {
            tabSwitches += 1;
            persist();
            render();
        }
    });

    toggleBtn?.addEventListener('click', () => {
        paused = !paused;
        render();
    });

    resetBtn?.addEventListener('click', () => {
        elapsed = 0;
        tabSwitches = 0;
        paused = false;
        persist();
        render();
    });
}
