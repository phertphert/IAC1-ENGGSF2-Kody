<?php

// Each station ships one plausible mistake and several repair tools. These are
// practice-only data; Tower/module revisions and their reward rules stay intact.
return [
    'pixel-studio' => [1, 'paint 1 2 mint', ['paint 2 1 mint', 'paint 2 1 peach', 'paint 2 2 mint']],
    'number-machine' => [2, 'add 2', ['subtract 1', 'multiply 3', 'multiply 2']],
    'sort-lab' => [2, 'swap 2 4', ['swap 3 5', 'swap 2 3', 'swap 3 4']],
    'terminal-quest' => [4, 'cp approved.txt release.txt', ['cp release-old.txt release.txt', 'cp notes.txt release.txt', 'cat notes.txt']],
    'logic-switchboard' => [2, 'flip 2', ['flip 1', 'flip 3', 'flip 4']],
    'string-forge' => [1, 'lower', ['reverse', 'upper', 'trim']],
    'memory-trail' => [1, 'duplicate', ['pop', 'push 5', 'swap']],
    'sequences' => [2, 'right', ['left', 'up', 'down']],
    'loops' => [3, 'up', ['down', 'right', 'left']],
    'conditions' => [3, 'right', ['down', 'left', 'up']],
];
