<?php

use App\Enums\Role;
use App\Services\Gamification\LearningProgression;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

test('game lessons visibly show what the game teaches, step instructions, speed bonus timer, and syntax switcher', function () {
    $this->get(route('arcade'))->assertOk()
        ->assertSee('What this game teaches you')
        ->assertSee('Speed Bonus')
        ->assertSee('data-syntax-switcher', false)
        ->assertSee('Java')
        ->assertSee('PHP')
        ->assertSee('C++');
});

test('server-bounded speed bonus awards extra XP for fast clears without penalizing slow clears or trusting spoofed times', function () {
    $progression = app(LearningProgression::class);
    $solution = sequenceSolution();

    // Fast clear (20s <= 54s fast cutoff for 90s par): 20 base + 5 bonus = 25 XP
    $fastUser = moduleAccount(Role::Learner);
    $fast = $progression->record($fastUser, 'module-test-session', 'sequences', 'game', $solution + [
        'elapsed_seconds' => 20,
        'server_started_at' => now()->subSeconds(20)->timestamp,
    ]);
    expect($fast['speed_tier'])->toBe('fast')
        ->and($fast['speed_bonus_xp'])->toBe(5)
        ->and($fast['xp_awarded'])->toBe(25);
    expect((int) DB::table('xp_totals')->where('user_id', $fastUser->id)->value('xp'))->toBe(25);

    // On-time clear (75s <= 90s par): 20 base + 2 bonus = 22 XP
    $onTimeUser = moduleAccount(Role::Learner);
    $onTime = $progression->record($onTimeUser, 'module-test-session', 'sequences', 'game', $solution + [
        'elapsed_seconds' => 75,
        'server_started_at' => now()->subSeconds(75)->timestamp,
    ]);
    expect($onTime['speed_tier'])->toBe('ontime')
        ->and($onTime['speed_bonus_xp'])->toBe(2)
        ->and($onTime['xp_awarded'])->toBe(22);

    // Spoofed client time (client claims 5s, but server started 150s ago) gets standard XP only (no bonus, no penalty)
    $spoofUser = moduleAccount(Role::Learner);
    $spoof = $progression->record($spoofUser, 'module-test-session', 'sequences', 'game', $solution + [
        'elapsed_seconds' => 5,
        'server_started_at' => now()->subSeconds(150)->timestamp,
    ]);
    expect($spoof['speed_tier'])->toBe('standard')
        ->and($spoof['speed_bonus_xp'])->toBe(0)
        ->and($spoof['xp_awarded'])->toBe(20);
});
