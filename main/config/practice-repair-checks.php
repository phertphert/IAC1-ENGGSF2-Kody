<?php

// A short transfer check follows each repair. Its example uses fresh inputs.
return [
    'pixel-studio' => [
        'question' => 'To paint the last column of the first row on a 3 x 3 canvas, which coordinates go first?',
        'options' => ['a' => '(1, 3)', 'b' => '(3, 1)', 'c' => '(3, 3)'],
        'answer' => 'b',
        'explanation' => 'The first number is the column. The second is the row. Swapping them paints a different cell.',
    ],
    'number-machine' => [
        'question' => 'The value is 8. Multiply by 3, then subtract 2. What value should the debugger show?',
        'options' => ['a' => '18', 'b' => '24', 'c' => '22'],
        'answer' => 'c',
        'explanation' => 'Multiply stores 24. Subtract uses that new value, so the result is 22.',
    ],
    'sort-lab' => [
        'question' => 'In [4, 1, 3, 2], what happens when you swap positions 2 and 4?',
        'options' => ['a' => '[4, 2, 3, 1]', 'b' => '[2, 1, 3, 4]', 'c' => '[1, 2, 3, 4]'],
        'answer' => 'a',
        'explanation' => 'Only the values at the two named positions exchange places. A swap does not sort the rest of the array.',
    ],
    'terminal-quest' => [
        'question' => 'draft.txt contains approved-v3, but final.txt contains approved-v2. What verifies a copy to release.txt?',
        'options' => ['a' => 'Read final.txt because of its name', 'b' => 'Copy draft.txt to release.txt and read release.txt', 'c' => 'Copy release.txt to draft.txt and read draft.txt'],
        'answer' => 'b',
        'explanation' => 'Choose the source by its contents. Read the destination after copying to verify what landed there.',
    ],
    'logic-switchboard' => [
        'question' => 'An OR circuit starts with TRUE, FALSE, FALSE. You flip the first input twice. What is the output?',
        'options' => ['a' => 'FALSE because two flips cancel the output', 'b' => 'FALSE because two inputs are off', 'c' => 'TRUE because the first input ends where it started'],
        'answer' => 'c',
        'explanation' => 'Two flips restore an input to its original state. OR is TRUE whenever at least one input is TRUE.',
    ],
    'string-forge' => [
        'question' => 'Starting with kody, how do you produce KODY_beta without changing the suffix?',
        'options' => ['a' => 'Uppercase kody, then append _beta', 'b' => 'Append _beta, then uppercase everything', 'c' => 'Reverse kody, then append _beta'],
        'answer' => 'a',
        'explanation' => 'Uppercase changes the entire current string. Append the suffix afterward to preserve its case.',
    ],
    'memory-trail' => [
        'question' => 'The top of [6, 2, 4] is 4. How can you remove 2 while keeping 4?',
        'options' => ['a' => 'Pop twice', 'b' => 'Swap the top two, then pop', 'c' => 'Duplicate the top, then pop'],
        'answer' => 'b',
        'explanation' => 'Swapping moves 2 to the top. Pop then removes 2 and leaves [6, 4].',
    ],
    'sequences' => [
        'question' => 'The first bad move leaves the path. Where should you start tracing to check a replacement?',
        'options' => ['a' => 'One step before the bad move', 'b' => 'At the flag', 'c' => 'At the last instruction, even if it never ran'],
        'answer' => 'a',
        'explanation' => 'Inspect where Kody actually is before the failure. Then see which moves are possible from that tile.',
    ],
    'loops' => [
        'question' => 'A four-line loop repeats twice. If you change line 4, how many executions of that line change?',
        'options' => ['a' => 'One', 'b' => 'Four', 'c' => 'Two'],
        'answer' => 'c',
        'explanation' => 'Both iterations use the same body. Verify that the changed movement works in each iteration.',
    ],
    'conditions' => [
        'question' => 'The collect rule runs after each move. Kody enters an empty tile and then a crystal tile. When does Kody collect?',
        'options' => ['a' => 'After the first move only', 'b' => 'After the second move only', 'c' => 'After both moves'],
        'answer' => 'b',
        'explanation' => 'The condition is checked after both moves. The collect instruction only runs when the current tile has a crystal.',
    ],
];
