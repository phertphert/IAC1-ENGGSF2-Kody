<?php

namespace App\Services\Games;

class LessonBriefings
{
    public function for(array $game): array
    {
        if (isset($game['assessment'])) {
            $base = $game;
            unset($base['assessment']);

            return array_replace($this->for($base), ['task' => $game['instructions'], 'outcome' => $game['learningIdea'],
                'teaches' => $game['learningIdea'],
                'success' => 'Complete the pseudocode and concept check.']);
        }
        if ($game['template'] === 'choice-quiz' && isset($game['briefing'])) {
            return $game['briefing'] + [
                'teaches' => $game['briefing']['outcome'] ?? 'Practice reading and tracing code to verify your understanding of the lesson.',
                'steps' => ['Read each question and trace any code snippet carefully.', 'Select or match your answer for every question.', 'Submit to check your score and read the explanations.'],
                'par_seconds' => 120,
            ];
        }
        $scenario = $game['scenario'] ?? [];
        $mode = $game['mode'] ?? 'sequence';
        [$outcome, $explanation, $example, $task, $success, $teaches, $steps, $parSeconds] = match ($game['template']) {
            'command-garden' => [
                match ($mode) {
                    'loop' => 'Trace a repeated sequence and identify the current iteration.', 'conditional' => 'Predict when an IF action runs and when it is skipped.', default => 'Explain how ordered movement instructions change a position.'
                },
                'Instructions run from top to bottom. Columns increase to the right; rows increase downward. Coordinates shown to you start at 1. '.match ($mode) {
                    'loop' => 'repeat runs the entire chosen body exactly twice.', 'conditional' => 'With the crystal rule enabled, IF is checked after every successful move.', default => 'Each movement call changes one coordinate by one tile.'
                },
                match ($mode) {
                    'loop' => 'Different example: repeat 2 times: kody.move_right() moves two columns right, if both tiles are on the path.', 'conditional' => 'Different example: after a move onto an empty tile, kody.on_crystal() is false. kody.collect() is skipped; movement continues.', default => 'Different example: from (1,1), kody.move_right() then kody.move_down() ends at (2,2), if those tiles are on the path.'
                },
                'Reach column '.($game['goal'][0] + 1).', row '.($game['goal'][1] + 1).(count($game['crystals']) ? ' and collect all '.count($game['crystals']).' crystals' : '').' without leaving the path.',
                'Finish on the flag with no crystals remaining, using at most '.$game['maxCommands'].' body instructions.'.($mode === 'loop' ? ' Enable repeat: the body must run twice.' : ''),
                match ($mode) {
                    'loop' => 'This game teaches loops and repetition: instead of writing the same instructions over and over, you group a repeatable pattern inside a loop body that executes twice.',
                    'conditional' => 'This game teaches conditionals (IF statements): your program checks a condition after every step and only executes the collect action when that condition is true.',
                    default => 'This game teaches sequencing and control flow: computers execute instructions strictly in top-to-bottom order, so every step depends on the exact state left by the previous step.',
                },
                match ($mode) {
                    'loop' => ['Check the "Repeat my instructions 2 times" box.', 'Click the direction buttons to build one half of the path.', 'Press Run to execute your loop and reach the flag.'],
                    'conditional' => ['Enable the crystal IF rule so Kody collects crystals automatically.', 'Add movement buttons along the path toward the flag.', 'Press Run to watch Kody check the IF rule on every tile.'],
                    default => ['Look at the flag position on the board.', 'Click Up, Down, Left, or Right to build your step-by-step instructions.', 'Press Run to execute your program and reach the flag.'],
                },
                $mode === 'sequence' ? 90 : 120,
            ],
            'pixel-studio' => [
                'Use column and row indexes to change specific cells.',
                'PAINT changes one cell. Columns and rows are numbered 1–3; blank target cells must remain blank.',
                'Different example: PAINT(3,2,peach) changes column 3, row 2; it does not paint the entire row.',
                'Reproduce the target picture, including its blank cells.',
                'The final painted cells and colors must match the target exactly.',
                'This game teaches 2D grid indexing and function arguments: each paint call passes exact (column, row, color) parameters to target a single coordinate in a 2D matrix.',
                ['Compare the target grid with your canvas.', 'Pick a color and click cells (or use the paint buttons) to add paint(col, row, color) instructions.', 'Press Run when your canvas matches the target picture.'],
                90,
            ],
            'number-machine' => [
                'Trace assignments to a variable and predict its next value.',
                'A variable stores one value. Add, subtract and multiply replace that value in instruction order.',
                'Different example: value = 4; value = value + 2; value = value * 3 gives 18. Reversing these operations gives 14.',
                'Transform '.$scenario['start'].' into '.$scenario['target'].'. Any supported sequence reaching the target is valid.',
                'The final value must equal '.$scenario['target'].'. This checks the result, not a prescribed arithmetic strategy.',
                'This game teaches variables, state mutation, and order of operations: each arithmetic assignment overwrites the stored variable value based on the previous result.',
                ['Check the starting value and the target number.', 'Add +, -, or × operations to update the variable step by step.', 'Press Run once your sequence transforms start into target.'],
                90,
            ],
            'sort-lab' => [
                'Track indexed values through swaps and check ascending order.',
                'Positions start at 1 in this simulator. SWAP exchanges two existing positions and preserves the values.',
                'Different example: [3,1,2] becomes [1,3,2] after SWAP(1,2). Compare each neighboring pair to check order.',
                'Rearrange the displayed values into ascending order.',
                'Every neighboring left value must be no greater than its right value. No named sorting algorithm is required.',
                'This game teaches arrays, element indexing, and sorting algorithms: by swapping two indexed positions at a time, you practice the core mechanics behind Bubble, Selection, and Insertion Sort.',
                ['Spot numbers that are larger than the number to their right.', 'Select two positions to add a swap(a, b) instruction.', 'Press Run when the list is sorted from smallest to largest.'],
                120,
            ],
            'terminal-quest' => [
                'Explain a command and its arguments while inspecting and copying data.',
                'ls lists virtual files; cat NAME reads one; cp SOURCE DESTINATION copies its contents. This is a bounded simulator, not your computer or a general shell.',
                'Different example: cat example.txt inspects a virtual file; cp example.txt copy.txt creates a copy. Names alone do not prove which content a file contains.',
                'Create '.$scenario['destination'].' with the requested contents, then inspect that destination using cat.',
                'The destination must have the requested contents and the last successful inspection must verify it.',
                'This game teaches command-line interfaces (CLI) and file operations: you learn how commands take arguments to list (ls), inspect (cat), and copy (cp) files in a workspace.',
                ['Add ls to list files and cat <file> to check which file holds the target text.', 'Use cp <source> '.$scenario['destination'].' to copy the matching file.', 'Add cat '.$scenario['destination'].' at the end, then press Run.'],
                120,
            ],
            'logic-switchboard' => [
                'Evaluate a Boolean expression and relate inputs to its truth value.',
                'AND needs all inputs true; OR needs at least one; XOR is true for an odd number of true inputs. FLIP negates one input.',
                'Different example: TRUE AND FALSE is FALSE; TRUE XOR TRUE is FALSE. Flipping a switch changes the expression inputs.',
                'Set the '.$scenario['gate'].' gate output to '.($scenario['target'] ? 'TRUE' : 'FALSE').'.',
                'The final Boolean output must match the target; intermediate lamp changes do not complete the task.',
                'This game teaches Boolean logic and truth tables: you toggle true/false inputs and see how logical gates (AND, OR, XOR) and negation (NOT) combine to produce a single Boolean output.',
                ['Check the gate type (AND, OR, or XOR) and the target output (TRUE or FALSE).', 'Add flip instructions to toggle specific input switches.', 'Press Run to verify the final gate output matches the target.'],
                90,
            ],
            'string-forge' => [
                'Predict how a sequence of text transformations changes a string.',
                'UPPER/LOWER change case, REVERSE reverses characters, TRIM removes outer spaces, and APPEND adds literal text. Case and order matter.',
                'Different example: "  abc  " becomes "cba" after TRIM then REVERSE. APPEND("_ok") would then give "cba_ok".',
                'Transform the starting text into the exact target text.',
                'All final characters, spaces and letter case must match the target.',
                'This game teaches string manipulation and method chaining: because strings are transformed in order, applying trim, case conversion, reverse, and concatenation in the right sequence is essential.',
                ['Compare the starting string with the exact target string (including spaces and case).', 'Add string operations like trim, upper, lower, reverse, or append.', 'Press Run when your output matches the target text character-for-character.'],
                90,
            ],
            'memory-trail' => [
                'Trace stack operations using last-in, first-out state.',
                'The top value is TOP. PUSH adds a value, POP removes TOP, DUPLICATE copies TOP, and SWAP exchanges the top two. Capacity is six.',
                'Different example: [2,5] becomes [2] after POP; PUSH(7) then gives [2,7]. Popping an empty stack is invalid.',
                'Build the target stack without exceeding capacity or using invalid operations.',
                'The complete stack must match the target, from bottom to top.',
                'This game teaches the Stack data structure (LIFO — Last-In, First-Out): every push, pop, duplicate, and swap acts only on the TOP of the stack, just like a program call stack.',
                ['Read the target stack from bottom to TOP.', 'Add push, pop, duplicate, or swap instructions (max 6 items).', 'Press Run to verify your stack matches the target from bottom to TOP.'],
                120,
            ],
            default => [
                'Read and predict a program state.',
                'Read each instruction in order and check the notation or language named in the question.',
                'Different example: x starts at 2; adding 1 makes x equal 3.',
                'Answer the practice questions and investigate their explanations.',
                'Every answer must satisfy the saved quiz key. Practice keys are formative feedback, not a secure examination.',
                'This activity teaches code tracing and debugging: reading instructions carefully and predicting variable state before running code.',
                ['Read the prompt and inspect any code snippet.', 'Choose your answer for each question.', 'Submit to check your answers and review explanations.'],
                120,
            ],
        };

        return [
            'outcome' => $outcome,
            'explanation' => $explanation,
            'example' => $example,
            'task' => $task,
            'success' => $success,
            'teaches' => $teaches,
            'steps' => $steps,
            'par_seconds' => $parSeconds,
        ];
    }

    public function hint(array $game): string
    {
        $scenario = $game['scenario'] ?? [];

        return match ($game['template']) {
            'number-machine' => 'Start from '.$scenario['start'].' and work toward '.$scenario['target'].'. Predict the next value before choosing add, subtract or multiply; operands must be integers from -100 to 100.',
            'terminal-quest' => 'Use ls to discover the actual filenames. Inspect candidates with cat, then copy the matching contents to '.$scenario['destination'].' and read that destination.',
            'pixel-studio' => 'Compare one target cell at a time. Its first number is the column; the second is the row. Leave blank target cells unpainted.',
            'sort-lab' => 'Find the smallest out-of-place value. Swap existing positions, then check each neighboring pair; a sorted endpoint alone is not enough.',
            'command-garden' => 'Trace the path one move at a time. '.(($game['mode'] ?? '') === 'loop' ? 'Find a body that works twice, using at most '.$game['maxCommands'].' moves.' : 'The goal requires all '.count($game['crystals']).' crystals to be collected.'),
            default => $game['hint'],
        };
    }
}
