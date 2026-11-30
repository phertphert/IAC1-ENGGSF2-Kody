import { readableInstruction } from './learning-trace.js';

export function replaceRepairLine(repair, index, command) {
    if (!Number.isInteger(index) || index < 0 || index >= repair.starter.length
        || !repair.choices.includes(command) || command === repair.starter[index]) return null;
    return repair.starter.map((original, line) => line === index ? command : original);
}

export function mountRepairConsole(root, game, setProgram, isBusy) {
    const repair = game.repair;
    if (!repair) return null;
    const host = root.querySelector('[data-repair-console]');
    const line = host.querySelector('[data-repair-line]');
    const choice = host.querySelector('[data-repair-choice]');
    const apply = host.querySelector('[data-repair-apply]');
    const status = host.querySelector('[data-repair-status]');
    const budget = host.querySelector('[data-repair-budget]');
    const option = (value, text) => {
        const item = root.ownerDocument.createElement('option');
        item.value = value; item.textContent = text;
        return item;
    };
    line.append(option('', 'Choose a line'), ...repair.starter.map((command, index) =>
        option(String(index), `${index + 1}. ${readableInstruction(game.template, command)}`)));
    choice.append(option('', 'Choose an instruction'), ...repair.choices.map(command =>
        option(command, readableInstruction(game.template, command))));
    const candidate = () => line.value === '' ? null : replaceRepairLine(repair, Number(line.value), choice.value);
    const refresh = () => { apply.disabled = isBusy() || !candidate(); };
    line.addEventListener('change', refresh);
    choice.addEventListener('change', refresh);
    apply.addEventListener('click', () => {
        const program = candidate();
        if (isBusy() || !program) return;
        setProgram(program);
        status.textContent = `Line ${Number(line.value) + 1} replaced. Run to test your repair.`;
        budget.textContent = '1 of 1 lines changed';
    });
    const reset = () => {
        line.value = ''; choice.value = '';
        status.textContent = 'The original pseudocode is loaded.';
        budget.textContent = '1 edit available';
        setProgram([...repair.starter]);
        refresh();
    };
    const selectLine = index => {
        if (isBusy() || !Number.isInteger(index) || index < 0 || index >= repair.starter.length) return;
        line.value = String(index);
        refresh();
        choice.focus();
    };
    return { reset, refresh, selectLine };
}
