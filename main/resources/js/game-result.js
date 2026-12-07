import { journeyValues } from './course-journey.js';
import { setIconLabel } from './icons.js';

export function mountGameResult(doc, win) {
    const dialog = doc.querySelector('[data-game-result]');
    if (!dialog?.showModal) return;
    const reactionHost = dialog.querySelector('[data-result-reactions]');
    const next = dialog.querySelector('[data-result-next]');
    next.addEventListener('click', () => {
        if (next.hash && new URL(next.href).pathname === win.location.pathname) dialog.close();
    });
    let reactions = null, placeholder = null, focus = null;
    const restore = () => {
        // Native close events are queued. Do not steal focus from the next control
        // or restore an earlier result after another result has already opened.
        if (dialog.open) return;
        const needsFocus = doc.activeElement === doc.body || dialog.contains(doc.activeElement);
        if (reactions && placeholder) placeholder.replaceWith(reactions);
        reactions = placeholder = null;
        if (needsFocus && focus?.isConnected) focus.focus({ preventScroll: true });
        focus = null;
    };
    dialog.addEventListener('close', restore);
    const returnToActivity = () => {
        const target = focus;
        dialog.close();
        // WebKit may restore the underlying modal's first control after nested results.
        // Restore now, so the queued close event cannot take a later user's focus.
        if (target?.isConnected) target.focus({ preventScroll: true });
    };
    dialog.querySelector('[data-result-return]').addEventListener('click', returnToActivity);
    dialog.addEventListener('cancel', event => {
        event.preventDefault();
        returnToActivity();
    });
    doc.addEventListener('kody:feedback', event => {
        const detail = event.detail;
        if (!detail?.result || typeof detail.message !== 'string' || !detail.message.trim()) return;
        if (!dialog.open) focus = detail.source?.querySelector?.('[data-game-run], [data-arcade-run], form button[type="submit"]') ?? doc.activeElement;
        dialog.querySelector('[data-result-title]').textContent = detail.kind === 'success' ? 'Nicely done!' : 'Give it another try';
        dialog.querySelector('[data-result-message]').textContent = detail.message;
        dialog.querySelector('[data-result-saved]').textContent = detail.progressSaved ? 'Saved to your account' : detail.kind === 'success' ? 'Practice result' : 'Your program is still here';
        dialog.classList.toggle('result-success', detail.kind === 'success');
        const statsHost = dialog.querySelector('[data-result-stats]');
        if (statsHost) {
            statsHost.replaceChildren();
            const sourceData = detail.source?.dataset;
            if (detail.kind === 'success' && sourceData && (sourceData.runRank || sourceData.elapsedSeconds !== undefined)) {
                const addStat = (label, value, modifier = '') => {
                    const chip = doc.createElement('div');
                    chip.className = `result-stat-chip${modifier ? ` ${modifier}` : ''}`;
                    const dt = doc.createElement('span');
                    dt.className = 'result-stat-label';
                    dt.textContent = label;
                    const dd = doc.createElement('strong');
                    dd.textContent = value;
                    chip.append(dt, dd);
                    statsHost.append(chip);
                };
                if (sourceData.runRank) {
                    const rankText = sourceData.runRankLabel ? `${sourceData.runRank} · ${sourceData.runRankLabel}` : sourceData.runRank;
                    addStat('Rank', rankText, `rank-${sourceData.runRank.toLowerCase()}`);
                }
                if (sourceData.elapsedSeconds !== undefined && /^\d+$/.test(sourceData.elapsedSeconds)) {
                    const secs = Number(sourceData.elapsedSeconds);
                    addStat('Time', `${Math.floor(secs / 60)}:${String(secs % 60).padStart(2, '0')}`);
                }
                if (sourceData.tabSwitches !== undefined && /^\d+$/.test(sourceData.tabSwitches)) {
                    const switches = Number(sourceData.tabSwitches);
                    addStat('Focus', switches === 0 ? '100% locked in' : `Left tab ${switches}×`);
                }
                statsHost.hidden = statsHost.childElementCount === 0;
            } else {
                statsHost.hidden = true;
            }
        }
        const confettiHost = dialog.querySelector('[data-result-confetti]');
        if (confettiHost) {
            confettiHost.replaceChildren();
            const reduced = win.matchMedia?.('(prefers-reduced-motion: reduce)')?.matches;
            if (detail.kind === 'success' && !reduced) {
                for (let i = 0; i < 14; i++) {
                    const piece = doc.createElement('span');
                    piece.className = 'confetti-piece';
                    piece.style.setProperty('--i', String(i));
                    confettiHost.append(piece);
                }
            }
        }
        const artwork = dialog.querySelector('[data-result-art]');
        if (artwork) artwork.src = detail.kind === 'success' ? artwork.dataset.celebration : artwork.dataset.thinking;
        next.hidden = true; next.removeAttribute('href');
        const trail = detail.journey && journeyValues(detail.journey, Number(detail.journey.course_id), win.location.origin);
        let action = trail?.next ? { href: trail.next.url, label: 'Next module' } : detail.action;
        if (action && typeof action.href === 'string' && typeof action.label === 'string') {
            try {
                const url = new URL(action.href, win.location.origin);
                if (url.origin === win.location.origin && url.protocol === win.location.protocol && !url.username && !url.password) {
                    next.href = url.href; setIconLabel(next, 'right', action.label.slice(0, 100)); next.hidden = false;
                }
            } catch {}
        }
        if (!reactions) {
            reactions = detail.source?.closest?.('main')?.querySelector('[data-content-reactions]') ?? null;
            if (reactions) {
                placeholder = doc.createElement('div');
                reactions.replaceWith(placeholder); reactionHost.append(reactions);
            }
        }
        reactionHost.hidden = !reactions;
        if (!dialog.open) dialog.showModal();
        dialog.querySelector('[data-result-return]').focus({ preventScroll: true });
    });
}
