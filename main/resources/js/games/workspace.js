export function revealGameFeedback(element) {
    const viewport = element.ownerDocument.defaultView;
    const top = element.getBoundingClientRect().top;
    if (!element.closest('.play-run-area') || top < 0 || top + 24 > viewport.innerHeight) {
        element.scrollIntoView({ block: 'nearest', inline: 'nearest' });
    }
    element.focus({ preventScroll: true });
}

// Keep the live board mounted while inspecting the program or reading help.
function mountPlayPanes(root, workspace, actions, reference, learn) {
    const doc = root.ownerDocument;
    const controls = workspace.querySelector('.game-controls');
    const toolbar = controls.querySelector('.game-toolbar');
    const palette = workspace.querySelector('.paint-palette');
    if (palette) workspace.querySelector('.arcade-world').before(palette);
    const feedback = controls.querySelector('[data-game-feedback], [data-arcade-output]');
    const tools = doc.createElement('div');
    tools.className = 'play-tools';
    actions.before(tools);
    tools.append(actions);

    const program = doc.createElement('div');
    program.className = 'play-program-scroll';
    controls.removeAttribute('tabindex');
    program.tabIndex = 0;
    program.setAttribute('role', 'group');
    program.setAttribute('aria-label', 'Pseudocode content');
    const footer = doc.createElement('div');
    footer.className = 'play-run-area';
    footer.append(toolbar, feedback);
    program.append(...controls.children);
    controls.append(program, footer);

    const panels = [];
    const registerPanel = (details, opener) => {
        const summary = details.querySelector(':scope > summary');
        const contents = doc.createElement('div');
        contents.className = 'play-tool-panel';
        const header = doc.createElement('div');
        header.className = 'play-tool-heading';
        const title = doc.createElement('strong');
        title.textContent = opener === summary ? (details.matches('.learning-trace') ? 'Pseudocode preview' : 'Pseudocode editor') : 'How it works';
        const close = doc.createElement('button');
        close.type = 'button';
        close.className = 'button button-secondary button-small';
        close.textContent = 'Close';
        const dismiss = () => {
            details.open = false;
            opener.focus({ preventScroll: true });
        };
        close.addEventListener('click', dismiss);
        header.append(title, close);
        contents.append(header, ...Array.from(details.children).filter(child => child !== summary));
        details.append(contents);
        details.classList.add('play-tool');
        details.open = false;
        tools.append(details);
        panels.push(details);
        if (opener !== summary) summary.hidden = true;
        const closeOthers = () => panels.forEach(panel => { if (panel !== details) panel.open = false; });
        opener.addEventListener('click', closeOthers);
        details.addEventListener('keydown', event => {
            if (event.key !== 'Escape' || !details.open) return;
            event.stopPropagation();
            dismiss();
        });
        if (opener !== summary) {
            // The external Learn button precedes its panel in the tab order.
            opener.addEventListener('click', () => {
                if (details.open) close.focus({ preventScroll: true });
            });
        }
    };

    if (reference) {
        const guide = root.querySelector('.board-legend-help, .command-reference');
        if (guide) reference.append(guide);
        const keyboard = root.querySelector('.game-help');
        if (keyboard && !root.hasAttribute('data-repair-game')) reference.append(keyboard);
        const repair = root.closest('.tower-stage')?.querySelector('.tower-repair-link');
        if (repair) reference.append(repair);
        toolbar.querySelector('[data-game-hint], [data-arcade-hint]')?.remove();
        registerPanel(reference, learn);
        // Put the help panel directly after its trigger for keyboard navigation.
        actions.append(reference);
    }
    for (const details of program.querySelectorAll('.program-arrange, .learning-trace')) {
        if (root.hasAttribute('data-repair-game') && details.matches('.program-arrange')) continue;
        registerPanel(details, details.querySelector('summary'));
    }
    const run = toolbar.querySelector('[data-game-run], [data-arcade-run]');
    run.addEventListener('click', () => {
        for (const panel of panels) {
            if (panel.open && panel.contains(doc.activeElement)) run.focus({ preventScroll: true });
            panel.open = false;
        }
    });
    root.classList.add('play-panes');
}

// Focus layout IS the live activity workspace: no modal overlay trapping page controls or settings.
export function mountGameWorkspace(root) {
    const quiz = root.matches('[data-practice-quiz]');
    const workspace = root.querySelector('.garden-workbench, .arcade-workbench, form');
    if (!workspace || root.dataset.workspaceMounted) return;
    root.dataset.workspaceMounted = 'true';
    const doc = root.ownerDocument;
    const win = doc.defaultView;
    const isFocusDefault = Boolean(root.closest('[data-focus-default]'));
    const playPage = !quiz && root.closest('.arcade-page, .tower-level');

    const fit = () => {
        if (!root.isConnected || root.getClientRects().length === 0) return;
        const width = root.getBoundingClientRect().width;
        root.classList.toggle('workspace-fluid', !playPage && width < 850);
        if (playPage) root.toggleAttribute('data-play-stacked', width < 690);
        const header = doc.querySelector('.app-header-shell');
        const top = Math.max(workspace.getBoundingClientRect().top, header?.getBoundingClientRect().bottom ?? 0);
        if (playPage && root.classList.contains('play-panes')) {
            const origin = root.getBoundingClientRect().top + win.scrollY;
            root.style.setProperty('--play-height', `${Math.max(0, win.innerHeight - origin - 12)}px`);
            const program = root.querySelector('.play-program-scroll').getBoundingClientRect();
            const surface = root.getBoundingClientRect();
            root.style.setProperty('--play-content-top', `${workspace.getBoundingClientRect().top - surface.top - root.clientTop}px`);
            root.style.setProperty('--program-top', `${program.top - surface.top - root.clientTop}px`);
            root.style.setProperty('--program-bottom', `${surface.bottom - program.bottom - root.clientTop}px`);
        } else {
            const available = Math.max(360, Math.min(760, win.innerHeight - top - 16));
            workspace.style.setProperty('--workspace-height', `${available}px`);
        }
    };

    if (isFocusDefault) {
        root.classList.add('play-focus-surface');
        root.dataset.focusSurface = quiz ? 'quiz' : 'game';

        const bar = doc.createElement('header');
        bar.className = 'focus-workspace-bar';
        bar.setAttribute('aria-label', quiz ? 'Quiz workspace controls' : 'Game workspace controls');

        const titleWrap = doc.createElement('div');
        titleWrap.className = 'focus-workspace-title';
        const headingText = root.querySelector('.game-heading h2')?.textContent?.trim() ?? (quiz ? 'Quiz' : 'Activity');
        const kickerText = root.querySelector('.game-heading .game-kicker, .game-heading .overline')?.textContent?.trim();
        if (kickerText) {
            const badge = doc.createElement('span');
            badge.className = 'focus-kicker-pill';
            badge.textContent = kickerText;
            titleWrap.append(badge);
        }
        if (!root.closest('[data-activity-title-shown]')) {
            const title = doc.createElement('h2');
            title.textContent = headingText;
            titleWrap.append(title);
        }

        const actions = doc.createElement('div');
        actions.className = 'focus-header-actions';

        const reference = root.querySelector('.activity-reference');
        let learn;
        if (reference) {
            learn = doc.createElement('button');
            learn.type = 'button';
            learn.className = 'button button-secondary button-small';
            learn.textContent = 'Learn';
            learn.setAttribute('aria-expanded', String(reference.open));
            learn.addEventListener('click', () => {
                reference.open = !reference.open;
                learn.setAttribute('aria-expanded', String(reference.open));
                if (reference.open && !playPage) reference.querySelector('summary')?.focus({ preventScroll: true });
            });
            reference.addEventListener('toggle', () => {
                learn.setAttribute('aria-expanded', String(reference.open));
            });
            actions.append(learn);
        }

        const menu = doc.querySelector('[data-focus-navigation]');
        if (menu && !playPage) {
            actions.append(menu.content.cloneNode(true));
            const navigation = actions.querySelector('nav');
            const theme = doc.querySelector('[data-theme-toggle]');
            if (theme && navigation) {
                const toggleTheme = doc.createElement('button');
                toggleTheme.type = 'button';
                toggleTheme.textContent = theme.getAttribute('aria-label');
                toggleTheme.addEventListener('click', () => {
                    theme.click();
                    toggleTheme.textContent = theme.getAttribute('aria-label');
                });
                navigation.append(toggleTheme);
                actions.querySelector('.focus-navigation')?.addEventListener('toggle', () => {
                    toggleTheme.textContent = theme.getAttribute('aria-label');
                });
            }
            const track = doc.querySelector('[data-proficiency-open]');
            if (track && navigation) {
                const chooseTrack = doc.createElement('button');
                chooseTrack.type = 'button';
                chooseTrack.textContent = 'Choose track';
                chooseTrack.addEventListener('click', () => track.click());
                navigation.append(chooseTrack);
            }
        }

        bar.append(titleWrap, actions);
        const heading = root.querySelector('.game-heading');
        if (heading) heading.after(bar);
        else root.prepend(bar);
        if (playPage) mountPlayPanes(root, workspace, actions, reference, learn);
    }

    fit();
    let pendingFit = null;
    const scheduleFit = () => {
        if (pendingFit !== null) return;
        pendingFit = win.requestAnimationFrame(() => {
            pendingFit = null;
            fit();
        });
    };
    const observer = new ResizeObserver(scheduleFit);
    observer.observe(root);
    const program = root.querySelector('.play-program-scroll');
    if (program) observer.observe(program);
    win.addEventListener('resize', scheduleFit);
}
