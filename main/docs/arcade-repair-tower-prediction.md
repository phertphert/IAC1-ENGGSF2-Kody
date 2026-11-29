# Arcade repair and Tower prediction

Arcade now offers **Build** and **Repair**. In Repair, run a starter that misses the goal, replay it one line at a time or pause after a selected line, and pick a line in the pseudocode to replace. The edit budget is one line relative to the original; applying another patch replaces the earlier patch. Each mission ends with a question that applies the same idea to a different example. The sequence covers coordinates, arithmetic and assignment, sorting, file copy and verification, logic gates, strings, stacks, routes, loops, and conditions.

On Tower simulator stages, add instructions and open **Step through**, then choose **Predict next step**. Pick the expected state, see the actual result of that instruction, and compare the before and after values. Back, Step, and Replay remain available. Compatible Tower stages also link to an Arcade Repair mission for the same concept. Returning to the floor does not complete it. Existing Tower quizzes, stored level revisions, and server clearance rules are unchanged.

References consulted: [Code.org Debugging in Maze](https://studio.code.org/courses/express-2025/units/1/lessons/2/levels/2) for broken-program tasks, [Human Resource Machine](https://tomorrowcorporation.com/humanresourcemachine) for constraints as part of the puzzle, and [VisuAlgo Sorting](https://visualgo.net/en/sorting) for playback and inspectable program state. Kody's missions, code, and assets are original.

Automated checks should prove the broken starters fail, every station can be repaired within budget, and browser and server simulation agree. For the next learner pilot, give first-time learners one Repair without coaching, then an unseen Build with new inputs. Observe whether they find the controls, can explain the mistake, and apply the concept again without guessing. Keep those observations separate from technical test results.

## Focus inside the play area

Arcade and Tower use the full width of the main content beside the site navigation. The board and program sit side by side when space allows, then stack with the board first on narrow screens. The program scrolls inside its own pane; Run, Undo, Reset, and the result stay in a separate fixed row within the game. On phones, Garden puts all four direction buttons on one row. Pixel Studio keeps the colors above its canvas so players can choose a color before painting. Very short screens can still scroll the page, and larger boards can scroll within their pane.

**Learn** groups the concept, worked example, hint, and related modules. The activity picker groups Arcade stations, Build/Repair, and difficulty. Both open over the current layout, so revealing help or changing the program does not push Run down. **Step through** opens over the program area so the live board remains visible while replaying or predicting. The game keeps its current program when a tool closes; Escape restores focus to its opener.

Visual comparison: the [Human Resource Machine gameplay screenshot](https://tomorrowcorporation.com/assets/theme/images/hrm/screenshots/hrm_04.png) keeps the simulation and its instruction list visible together. [Code.org Classic Maze](https://studio.code.org/hoc/1) gives the learner one explicit action to try and separates the board, toolbox, and workspace. Kody adopts that separation on desktop and puts the board before the program on phones, with direct taps and readable pseudocode.

Browser coverage checks the live controls, play and repair paths, viewport fit, stationary Run, keyboard help, and program retention. Use a learner pilot to check whether the new cues help players find their first action and explain what their code did.
