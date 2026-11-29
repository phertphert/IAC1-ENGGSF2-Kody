<?php

namespace App\Services\Games;

class PracticeChallenges
{
    public const LEVELS = ['warmup' => 'Warm-up', 'challenge' => 'Challenge', 'stretch' => 'Stretch'];

    public function instance(string $template, string $level): array
    {
        $definition = config('practice-challenges.'.$template);
        $game = app(AssessmentChallenges::class)->instance($definition['challenge']);
        if ($level === 'challenge') {
            return $game;
        }
        $task = $definition[$level];
        $game = array_replace($game, $task['layout'] ?? [], isset($task['scenario']) ? ['scenario' => $task['scenario']] : []);
        $game['title'] = $task['title'];
        $game['instructions'] = $task['task'];
        $game['hint'] = $task['hint'];
        $game['maxCommands'] = $task['limit'];
        $game['assessment'] = array_replace($game['assessment'], [
            'id' => 'practice-'.$template.'-'.$level,
            'limit' => $task['limit'], 'commands' => $task['commands'] ?? [],
            'check' => $task['check'] ?? $game['assessment']['check'],
        ]);

        return $game;
    }

    public function repair(string $template): array
    {
        [$index, $bug, $choices] = config('practice-repairs.'.$template);
        $reference = config('practice-challenges.'.$template.'.stretch.reference');
        $program = $reference['program'];
        $program[$index] = $bug;
        $game = $this->instance($template, 'stretch');
        $game['assessment']['check'] = config('practice-repair-checks.'.$template);
        $game['repair'] = [
            'starter' => $program,
            'choices' => $choices,
            'repeat' => $reference['repeat'] ?? false,
            'conditional' => $reference['conditional'] ?? false,
        ];

        return $game;
    }

    public function repairStation(array $game): ?string
    {
        $station = match ($game['template']) {
            'command-garden' => match ($game['mode'] ?? null) {
                'sequence' => 'sequences', 'loop' => 'loops', 'conditional' => 'conditions', default => null,
            },
            default => $game['template'],
        };

        return $station !== null && array_key_exists($station, config('practice-repairs')) ? $station : null;
    }

    public function catalog(string $level): array
    {
        $games = [];
        foreach (array_keys(config('practice-challenges')) as $template) {
            $games[$template] = $this->instance($template, $level);
        }

        return $games;
    }
}
