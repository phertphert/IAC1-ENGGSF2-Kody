const STORAGE_PREFIX = 'kody-view:';

export function mountViewToggles(doc, win) {
    doc.querySelectorAll('[data-view-toggle]').forEach(group => {
        const key = group.dataset.viewToggle;
        const container = doc.querySelector(`[data-view-container="${key}"]`);
        if (!container) return;

        const fallback = group.dataset.viewDefault === 'list' ? 'list' : 'grid';
        let current = fallback;
        try {
            const saved = win.localStorage.getItem(STORAGE_PREFIX + key);
            if (saved === 'grid' || saved === 'list') current = saved;
        } catch {}

        const apply = (mode) => {
            current = mode === 'list' ? 'list' : 'grid';
            container.dataset.viewMode = current;
            group.querySelectorAll('[data-view-option]').forEach(button => {
                button.setAttribute('aria-pressed', String(button.dataset.viewOption === current));
            });
            try { win.localStorage.setItem(STORAGE_PREFIX + key, current); } catch {}
        };

        apply(current);

        group.addEventListener('click', event => {
            const button = event.target.closest('[data-view-option]');
            if (!button) return;
            apply(button.dataset.viewOption);
        });
    });
}
