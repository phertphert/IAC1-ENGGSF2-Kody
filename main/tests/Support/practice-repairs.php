<?php

use App\Services\Games\GameAssessment;
use App\Services\Games\PracticeChallenges;
use Illuminate\Contracts\Console\Kernel;

require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$cases = [];
foreach (config('practice-repairs') as $station => [$bugIndex]) {
    $game = app(PracticeChallenges::class)->repair($station);
    $input = [
        'repeat' => $game['repair']['repeat'],
        'conditional' => $game['repair']['conditional'],
        'assessment_answer' => $game['assessment']['check']['answer'],
    ];
    $evaluate = fn (array $program): bool => app(GameAssessment::class)->succeeds($game, $input + ['program' => $program]);
    $starter = $game['repair']['starter'];
    $winning = [];
    foreach ($starter as $index => $original) {
        foreach ($game['repair']['choices'] as $choice) {
            if ($choice === $original) {
                continue;
            }
            $program = $starter;
            $program[$index] = $choice;
            if ($evaluate($program)) {
                $winning[] = [$index, $choice];
            }
        }
    }
    $cases[$station] = compact('game', 'input', 'bugIndex', 'winning') + ['starterPasses' => $evaluate($starter)];
}
echo json_encode($cases, JSON_THROW_ON_ERROR);
