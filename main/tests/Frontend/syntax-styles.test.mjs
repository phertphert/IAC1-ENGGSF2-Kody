import test from 'node:test';
import assert from 'node:assert/strict';
import { computeRunRank, readableInstruction, formatLoopHeader, formatConditionalClause } from '../../resources/js/games/learning-trace.js';

test('readableInstruction renders pseudocode, java, php, and cpp across game templates', () => {
    assert.equal(readableInstruction('command-garden', 'right', 'pseudocode'), 'kody.move_right()');
    assert.equal(readableInstruction('command-garden', 'right', 'java'), 'kody.moveRight();');
    assert.equal(readableInstruction('command-garden', 'right', 'php'), '$kody->moveRight();');
    assert.equal(readableInstruction('command-garden', 'right', 'cpp'), 'kody.moveRight();');

    assert.equal(readableInstruction('number-machine', 'add 5', 'java'), 'value = value + 5;');
    assert.equal(readableInstruction('number-machine', 'add 5', 'php'), '$value = $value + 5;');
    assert.equal(readableInstruction('number-machine', 'add 5', 'cpp'), 'value = value + 5;');

    assert.equal(readableInstruction('sort-lab', 'swap 1 2', 'java'), 'Collections.swap(items, 1, 2);');
    assert.equal(readableInstruction('sort-lab', 'swap 1 2', 'php'), 'swap($items, 1, 2);');
    assert.equal(readableInstruction('sort-lab', 'swap 1 2', 'cpp'), 'std::swap(items[1], items[2]);');

    assert.equal(readableInstruction('string-forge', 'upper', 'java'), 'text = text.toUpperCase();');
    assert.equal(readableInstruction('string-forge', 'upper', 'php'), '$text = strtoupper($text);');
    assert.equal(readableInstruction('string-forge', 'upper', 'cpp'), 'text = toUpper(text);');

    assert.equal(readableInstruction('memory-trail', 'push 7', 'php'), 'array_push($stack, 7);');
    assert.equal(formatLoopHeader(true, 'java'), 'for (int i = 0; i < 2; i++) {');
    assert.equal(formatLoopHeader(true, 'php'), 'for ($i = 0; $i < 2; $i++) {');
    assert.equal(formatLoopHeader(true, 'cpp'), 'for (int i = 0; i < 2; ++i) {');
    assert.ok(formatConditionalClause('php').includes('$kody->onCrystal()'));
});

test('computeRunRank rewards fast focused clears and downgrades when tab is left or over par', () => {
    assert.deepEqual(computeRunRank(20, 90, 0), { rank: 'S', label: 'Lightning' });
    assert.deepEqual(computeRunRank(20, 90, 1), { rank: 'A', label: 'Sharp' });
    assert.deepEqual(computeRunRank(75, 90, 0), { rank: 'A', label: 'Sharp' });
    assert.deepEqual(computeRunRank(120, 90, 0), { rank: 'B', label: 'Steady' });
});
