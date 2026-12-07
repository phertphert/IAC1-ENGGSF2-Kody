// Presentation over the same bounded interpreters used by Run. No source is executed here.
const SYNTAX_KEY = 'kody-syntax-style';
export const SYNTAX_STYLES = ['pseudocode', 'java', 'php', 'cpp'];

export function getSyntaxStyle(win = typeof window !== 'undefined' ? window : null) {
    try {
        const stored = win?.localStorage?.getItem(SYNTAX_KEY);
        if (SYNTAX_STYLES.includes(stored)) return stored;
    } catch {}
    return 'pseudocode';
}

export function setSyntaxStyle(style, win = typeof window !== 'undefined' ? window : null) {
    const next = SYNTAX_STYLES.includes(style) ? style : 'pseudocode';
    try { win?.localStorage?.setItem(SYNTAX_KEY, next); } catch {}
    win?.dispatchEvent?.(new win.CustomEvent('kody:syntax-change', { detail: { style: next } }));
    return next;
}

export function mountSyntaxSwitcher(root, onChange) {
    const doc = root.ownerDocument;
    const win = doc?.defaultView;
    const switcher = root.querySelector('[data-syntax-switcher]');
    if (!switcher) return;
    const sync = (style) => {
        switcher.querySelectorAll('[data-syntax-style]').forEach(button => {
            button.setAttribute('aria-pressed', String(button.dataset.syntaxStyle === style));
        });
    };
    sync(getSyntaxStyle(win));
    switcher.addEventListener('click', event => {
        const button = event.target.closest('[data-syntax-style]');
        if (!button) return;
        const next = setSyntaxStyle(button.dataset.syntaxStyle, win);
        sync(next);
        onChange?.(next);
    });
    win?.addEventListener('kody:syntax-change', event => {
        const style = event.detail?.style ?? getSyntaxStyle(win);
        sync(style);
        onChange?.(style);
    });
}

export function computeRunRank(elapsed, par, tabSwitches = 0) {
    const safePar = Math.max(20, Number(par) || 90);
    const fastCutoff = Math.floor(safePar * 0.6);
    if (elapsed <= fastCutoff && tabSwitches === 0) return { rank: 'S', label: 'Lightning' };
    if (elapsed <= safePar) return { rank: 'A', label: 'Sharp' };
    return { rank: 'B', label: 'Steady' };
}

export function mountGameTimer(root) {
    const hud = root.querySelector('[data-game-timer]');
    if (!hud) return { reset: () => {}, elapsed: () => null };
    const doc = root.ownerDocument;
    const win = doc?.defaultView;
    const par = Math.max(30, Number(hud.dataset.parSeconds) || 90);
    const fastCutoff = Math.floor(par * 0.6);
    const clock = hud.querySelector('[data-timer-clock]');
    const tier = hud.querySelector('[data-timer-tier]');
    const bar = hud.querySelector('[data-timer-bar]');
    const focusEl = hud.querySelector('[data-timer-focus]');
    let startedAt = Date.now();
    let stopped = false;
    let tabSwitches = 0;

    root.dataset.runPar = String(par);

    const formatClock = (seconds) => {
        const clamped = Math.max(0, Math.floor(seconds));
        return `${Math.floor(clamped / 60)}:${String(clamped % 60).padStart(2, '0')}`;
    };
    const update = () => {
        const elapsed = Math.max(0, Math.floor((Date.now() - startedAt) / 1000));
        root.dataset.elapsedSeconds = String(elapsed);
        root.dataset.tabSwitches = String(tabSwitches);
        const rankInfo = computeRunRank(elapsed, par, tabSwitches);
        root.dataset.runRank = rankInfo.rank;
        root.dataset.runRankLabel = rankInfo.label;

        const remaining = Math.max(0, par - elapsed);
        if (clock) clock.textContent = formatClock(remaining);
        if (bar) {
            const pct = Math.max(0, Math.min(100, (remaining / par) * 100));
            bar.style.width = `${pct}%`;
        }
        hud.dataset.timerUrgent = String(remaining > 0 && remaining <= 15);
        if (focusEl) {
            focusEl.hidden = tabSwitches === 0;
            focusEl.textContent = tabSwitches > 0 ? `Left tab ${tabSwitches}×` : '';
        }
        if (tier) {
            if (elapsed <= fastCutoff) {
                tier.textContent = tabSwitches > 0 ? '+25% XP · Tab left' : 'Fast clear: +25% XP';
                hud.dataset.speedTier = 'fast';
            } else if (elapsed <= par) {
                tier.textContent = 'On-time clear: +10% XP';
                hud.dataset.speedTier = 'ontime';
            } else {
                tier.textContent = 'Standard XP';
                hud.dataset.speedTier = 'standard';
            }
        }
    };
    update();
    const interval = win ? win.setInterval(() => {
        if (!root.isConnected) { win.clearInterval(interval); return; }
        if (!stopped) update();
    }, 1000) : null;
    doc?.addEventListener('visibilitychange', () => {
        if (!root.isConnected || stopped) return;
        if (doc.visibilityState === 'hidden') {
            tabSwitches += 1;
            update();
        }
    });
    root.addEventListener('kody:completed', () => { stopped = true; update(); });
    return {
        reset: () => { startedAt = Date.now(); stopped = false; tabSwitches = 0; update(); },
        elapsed: () => Math.max(0, Math.floor((Date.now() - startedAt) / 1000)),
    };
}

export function formatLoopHeader(active, style = getSyntaxStyle()) {
    if (!active) return 'Repeat is off.';
    if (style === 'java') return 'for (int i = 0; i < 2; i++) {';
    if (style === 'php') return 'for ($i = 0; $i < 2; $i++) {';
    if (style === 'cpp') return 'for (int i = 0; i < 2; ++i) {';
    return 'repeat 2 times:';
}

export function formatConditionalClause(style = getSyntaxStyle()) {
    if (style === 'java') return '\nif (kody.onCrystal()) { kody.collect(); }';
    if (style === 'php') return '\nif ($kody->onCrystal()) { $kody->collect(); }';
    if (style === 'cpp') return '\nif (kody.onCrystal()) { kody.collect(); }';
    return '\nif kody.on_crystal():\n    kody.collect()';
}

function camelDirection(command) {
    return command ? command[0].toUpperCase() + command.slice(1) : '';
}

export function readableInstruction(template, command, style = getSyntaxStyle()) {
    const [operation, ...args] = command.split(' ');
    const rest = args.join(' ');
    const opSymbol = { add: '+', subtract: '-', multiply: '*' }[operation] ?? '?';

    if (style === 'java') {
        if (template === 'command-garden') return `kody.move${camelDirection(command)}();`;
        if (template === 'number-machine') return `value = value ${opSymbol} ${rest};`;
        if (template === 'pixel-studio') return `canvas.paint(${args[0]}, ${args[1]}, ${JSON.stringify(args[2])});`;
        if (template === 'sort-lab') return `Collections.swap(items, ${args[0]}, ${args[1]});`;
        if (template === 'logic-switchboard') return `inputs[${rest}] = !inputs[${rest}];`;
        if (template === 'string-forge') {
            if (operation === 'append') return `text = text + ${JSON.stringify(rest)};`;
            return { upper: 'text = text.toUpperCase();', lower: 'text = text.toLowerCase();', trim: 'text = text.trim();', reverse: 'text = new StringBuilder(text).reverse().toString();' }[operation] ?? `text = ${operation}(text);`;
        }
        if (template === 'memory-trail') return { push: `stack.push(${rest});`, pop: 'stack.pop();', duplicate: 'stack.push(stack.peek());', swap: 'stack.swapTop();' }[operation] ?? `${command};`;
        return `shell.exec(${JSON.stringify(command)});`;
    }

    if (style === 'php') {
        if (template === 'command-garden') return `$kody->move${camelDirection(command)}();`;
        if (template === 'number-machine') return `$value = $value ${opSymbol} ${rest};`;
        if (template === 'pixel-studio') return `$canvas->paint(${args[0]}, ${args[1]}, ${JSON.stringify(args[2])});`;
        if (template === 'sort-lab') return `swap($items, ${args[0]}, ${args[1]});`;
        if (template === 'logic-switchboard') return `$inputs[${rest}] = !$inputs[${rest}];`;
        if (template === 'string-forge') {
            if (operation === 'append') return `$text .= ${JSON.stringify(rest)};`;
            return { upper: '$text = strtoupper($text);', lower: '$text = strtolower($text);', trim: '$text = trim($text);', reverse: '$text = strrev($text);' }[operation] ?? `$text = ${operation}($text);`;
        }
        if (template === 'memory-trail') return { push: `array_push($stack, ${rest});`, pop: 'array_pop($stack);', duplicate: '$stack[] = end($stack);', swap: 'swap_top($stack);' }[operation] ?? `${command};`;
        return `shell_exec(${JSON.stringify(command)});`;
    }

    if (style === 'cpp') {
        if (template === 'command-garden') return `kody.move${camelDirection(command)}();`;
        if (template === 'number-machine') return `value = value ${opSymbol} ${rest};`;
        if (template === 'pixel-studio') return `canvas.paint(${args[0]}, ${args[1]}, ${JSON.stringify(args[2])});`;
        if (template === 'sort-lab') return `std::swap(items[${args[0]}], items[${args[1]}]);`;
        if (template === 'logic-switchboard') return `inputs[${rest}] = !inputs[${rest}];`;
        if (template === 'string-forge') {
            if (operation === 'append') return `text += ${JSON.stringify(rest)};`;
            return { upper: 'text = toUpper(text);', lower: 'text = toLower(text);', trim: 'text = trim(text);', reverse: 'std::reverse(text.begin(), text.end());' }[operation] ?? `text = ${operation}(text);`;
        }
        if (template === 'memory-trail') return { push: `stack.push(${rest});`, pop: 'stack.pop();', duplicate: 'stack.push(stack.top());', swap: 'swapTop(stack);' }[operation] ?? `${command};`;
        return `system(${JSON.stringify(command)});`;
    }

    if (template === 'command-garden') return `kody.move_${command}()`;
    if (template === 'number-machine') return `value = value ${opSymbol} ${rest}`;
    if (template === 'pixel-studio') return `canvas.paint(${args[0]}, ${args[1]}, ${JSON.stringify(args[2])})`;
    if (template === 'sort-lab') return `swap(items, ${args[0]}, ${args[1]})`;
    if (template === 'logic-switchboard') return `inputs[${rest}] = not inputs[${rest}]`;
    if (template === 'string-forge') return operation === 'append' ? `text = text + ${JSON.stringify(rest)}` : `text = ${operation}(text)`;
    if (template === 'memory-trail') return { push: `stack.push(${rest})`, pop: 'stack.pop()', duplicate: 'stack.duplicate_top()', swap: 'stack.swap_top()' }[operation] ?? command;
    return command; // Terminal commands retain their real, limited simulator syntax.
}

export function arcadeTrace(game, program, evaluate) {
    const initial = evaluate(game, []).state;
    const frames = [];
    if (!Array.isArray(program) || program.length > 12) return { initial, frames, message: 'Use at most 12 instructions.' };
    for (let index = 0; index < program.length; index++) {
        const result = evaluate(game, program.slice(0, index + 1));
        frames.push({ state: result.state, index, explanation: result.error ?? result.output.at(-1) ?? 'State updated.' });
        if (result.error) break;
    }
    return { initial, frames, message: frames.length ? 'Preview only. Use Run to submit your pseudocode.' : 'Add an instruction to begin.' };
}

export function stateText(game, state) {
    if (game.template === 'command-garden') return `Position: column ${state.position[0] + 1}, row ${state.position[1] + 1}\nCrystals remaining: ${state.crystals.length}`;
    if (game.template === 'number-machine') return `value = ${state.number}`;
    if (game.template === 'sort-lab') return `items = [${state.items.join(', ')}]`;
    if (game.template === 'logic-switchboard') {
        const inputs = state.inputs.map(value => value ? 'TRUE' : 'FALSE');
        const signal = game.scenario.gate === 'and' ? state.inputs.every(Boolean) : game.scenario.gate === 'or' ? state.inputs.some(Boolean) : state.inputs.filter(Boolean).length % 2 === 1;
        return `${inputs.join(` ${game.scenario.gate.toUpperCase()} `)} = ${signal ? 'TRUE' : 'FALSE'}`;
    }
    if (game.template === 'string-forge') return `text = ${JSON.stringify(state.text)}`;
    if (game.template === 'memory-trail') return `stack = [${state.stack.join(', ')}]\nTop: ${state.stack.at(-1) ?? 'empty'} · size ${state.stack.length}/6`;
    if (game.template === 'pixel-studio') return Object.entries(state.pixels).map(([point, color]) => `(${point.replace(' ', ', ')}) = ${color}`).join('\n') || 'Canvas is blank.';
    return Object.entries(state.files).map(([name, content]) => `${name}: ${content}`).join('\n');
}

export function predictionOptions(game, trace, cursor) {
    const frame = trace.frames[cursor];
    if (!frame) return [];
    const before = stateText(game, trace.frames[cursor - 1]?.state ?? trace.initial);
    const after = stateText(game, frame.state);
    const other = before === after
        ? trace.frames.slice(cursor + 1).map(item => stateText(game, item.state)).find(text => text !== after)
        : before;
    if (other === undefined) return [];
    const options = [{ text: after, correct: true }, { text: other, correct: false }];
    return cursor % 2 === 0 ? options.reverse() : options;
}

export function mountLearningTrace(root, game, getProgram, buildTrace, render, isBusy) {
    const document = root.ownerDocument;
    const panel = document.createElement('details');
    panel.className = 'learning-trace';
    const heading = document.createElement('summary');
    heading.textContent = 'Step through';
    panel.append(heading);
    const source = root.querySelector('[data-readable-program]');
    const state = document.createElement('pre'); state.className = 'trace-state'; state.tabIndex = 0; state.setAttribute('aria-label', 'Pseudocode state');
    const statePanel = document.createElement('details');
    const stateSummary = document.createElement('summary'); stateSummary.textContent = 'Pseudocode state'; statePanel.append(stateSummary, state);

    const status = document.createElement('p'); status.className = 'field-hint trace-status-line'; status.setAttribute('role', 'status'); status.tabIndex = 0;
    const diffCard = document.createElement('div'); diffCard.className = 'trace-diff-card'; diffCard.hidden = true;
    const beforeBox = document.createElement('div'); beforeBox.className = 'trace-diff-box';
    const beforeLabel = document.createElement('span'); beforeLabel.className = 'trace-diff-label'; beforeLabel.textContent = 'Before';
    const beforeVal = document.createElement('pre'); beforeBox.append(beforeLabel, beforeVal);
    const afterBox = document.createElement('div'); afterBox.className = 'trace-diff-box trace-diff-after';
    const afterLabel = document.createElement('span'); afterLabel.className = 'trace-diff-label'; afterLabel.textContent = 'After';
    const afterVal = document.createElement('pre'); afterBox.append(afterLabel, afterVal);
    diffCard.append(beforeBox, afterBox);
    const actions = document.createElement('div'); actions.className = 'trace-actions';
    const breakpointLabel = document.createElement('label');
    breakpointLabel.className = 'trace-breakpoint'; breakpointLabel.textContent = 'Pause replay after';
    const breakpoint = document.createElement('select'); breakpointLabel.append(breakpoint);
    const breakpointOption = (value, text) => {
        const option = document.createElement('option'); option.value = value; option.textContent = text; return option;
    };
    if (game.repair) panel.open = true;
    const prediction = document.createElement('fieldset');
    prediction.className = 'trace-prediction'; prediction.hidden = true;
    const predictionPrompt = document.createElement('legend');
    const predictionChoices = document.createElement('div'); predictionChoices.className = 'trace-prediction-options';
    prediction.append(predictionPrompt, predictionChoices);
    let trace, cursor = 0, replayToken = 0;
    const refreshPrediction = () => {
        if (!predict) return;
        predict.disabled = isBusy() || predictionOptions(game, trace, cursor).length === 0;
    };
    const show = () => {
        prediction.hidden = true;
        const frame = trace.frames[cursor - 1]; const current = frame?.state ?? trace.initial;
        const previous = cursor > 1 ? trace.frames[cursor - 2]?.state : trace.initial;
        state.textContent = stateText(game, current);
        if (frame) {
            diffCard.hidden = false;
            beforeVal.textContent = stateText(game, previous);
            afterVal.textContent = stateText(game, current);
        } else {
            diffCard.hidden = true;
        }
        status.textContent = frame ? `Preview step ${cursor}/${trace.frames.length}. ${frame.explanation}${cursor === trace.frames.length ? ` ${trace.message}` : ''}` : trace.message;
        highlight(frame?.index);
        const label = root.querySelector('[data-execution-label]');
        if (label) label.textContent = frame ? `Preview step ${cursor}` : 'Not run';
        back.disabled = isBusy() || cursor <= 0;
        step.disabled = isBusy() || cursor >= trace.frames.length;
        refreshPrediction();
        render(current);
    };
    const highlight = index => {
        source.querySelectorAll('[data-instruction-index]').forEach(line => {
            if (Number(line.dataset.instructionIndex) === index) {
                line.setAttribute('aria-current', 'step');
                const container = source.getBoundingClientRect();
                const bounds = line.getBoundingClientRect();
                if (bounds.bottom > container.bottom) source.scrollTop += bounds.bottom - container.bottom;
                if (bounds.top < container.top) source.scrollTop -= container.top - bounds.top;
            } else line.removeAttribute('aria-current');
        });
    };
    const button = (text, action) => { const item = document.createElement('button'); item.type = 'button'; item.className = 'button button-ghost'; item.textContent = text; item.addEventListener('click', () => { if (!isBusy()) action(); }); actions.append(item); return item; };
    const back = button('Back', () => { replayToken++; cursor = Math.max(0, cursor - 1); show(); });
    const step = button('Step', () => { replayToken++; cursor = Math.min(cursor + 1, trace.frames.length); show(); });
    const replay = button('Replay', async () => {
        const token = ++replayToken; cursor = 0; show();
        const reduced = document.defaultView.matchMedia('(prefers-reduced-motion: reduce)').matches;
        const line = breakpoint.value === '' ? -1 : Number(breakpoint.value);
        const match = trace.frames.findIndex(frame => frame.index === line);
        const stop = match === -1 ? trace.frames.length : match + 1;
        while (cursor < stop && token === replayToken && !isBusy()) {
            if (!reduced) await new Promise(resolve => setTimeout(resolve, 500));
            if (token !== replayToken || isBusy() || !root.isConnected) break;
            cursor++; show();
        }
        if (cursor === stop && match >= 0 && token === replayToken && !isBusy()) {
            status.textContent = `Paused after line ${line + 1}. ${status.textContent}`;
        }
    });
    const restart = button('Restart', () => { replayToken++; cursor = 0; show(); });
    const predict = root.hasAttribute('data-trace-prediction') ? button('Predict next step', () => {
        replayToken++;
        root.dataset.predicting = '';
        show();
        const frame = trace.frames[cursor];
        const instruction = readableInstruction(game.template, getProgram()[frame.index]);
        predictionPrompt.textContent = `What will the state be after line ${frame.index + 1}: ${instruction}?`;
        predictionChoices.replaceChildren(...predictionOptions(game, trace, cursor).map(option => {
            const answer = document.createElement('button');
            answer.type = 'button'; answer.className = 'button button-secondary'; answer.textContent = option.text;
            answer.addEventListener('click', () => {
                if (isBusy() || prediction.hidden) return;
                cursor++; show();
                status.textContent = `${option.correct ? 'Correct.' : 'Compare your prediction with the actual state below.'} ${status.textContent}`;
                (predict.disabled ? status : predict).focus({ preventScroll: true });
            });
            return answer;
        }));
        prediction.hidden = false;
        predictionChoices.firstElementChild?.focus({ preventScroll: true });
    }) : null;
    panel.append(actions, breakpointLabel, prediction, status, diffCard, statePanel);
    const controls = root.querySelector('.game-controls');
    controls.querySelector('.game-extras').append(panel);
    const refresh = (paint = false) => {
        replayToken++;
        const program = getProgram(); trace = buildTrace(program); cursor = 0;
        prediction.hidden = true;
        delete root.dataset.predicting;
        refreshPrediction();
        const selectedBreakpoint = breakpoint.value;
        const executedLines = [...new Set(trace.frames.map(frame => frame.index))];
        breakpoint.replaceChildren(breakpointOption('', 'No breakpoint'), ...executedLines.map(index => breakpointOption(String(index), `Line ${index + 1}`)));
        if (executedLines.includes(Number(selectedBreakpoint)) && selectedBreakpoint !== '') breakpoint.value = selectedBreakpoint;
        breakpointLabel.hidden = executedLines.length < 2;
        highlight();
        diffCard.hidden = true;
        state.textContent = `Initial state\n${stateText(game, trace.initial)}`;
        status.textContent = program.length ? trace.message : 'Add an instruction to begin.';
        back.disabled = true;
        step.disabled = !trace.frames.length || isBusy();
        replay.disabled = !trace.frames.length || isBusy();
        restart.disabled = !trace.frames.length || isBusy();
        if (paint) show();
    };
    // Do not replace the learner's program or initiate a network request.
    return { refresh, highlight, cancel: () => { replayToken++; } };
}
