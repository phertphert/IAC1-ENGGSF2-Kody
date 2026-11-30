<?php

use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Models\CodingChallenge;
use App\Models\FaqEntry;
use App\Models\LearningCourse;
use App\Models\LearningModule;
use App\Models\TowerLevel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('kody:bootstrap-launch creates a verified Administrator, 80 Tower floors, and starter catalog idempotently', function () {
    Storage::fake('local');
    putenv('KODY_BOOTSTRAP_ADMIN_PASSWORD=LaunchStrongPass123!');

    try {
        $this->artisan('kody:bootstrap-launch', [
            '--admin-email' => 'owner@kody.games',
            '--admin-username' => 'kody_owner',
            '--with-catalog' => true,
        ])->assertSuccessful();
    } finally {
        putenv('KODY_BOOTSTRAP_ADMIN_PASSWORD');
    }

    $admin = User::where('email', 'owner@kody.games')->firstOrFail();
    $curator = User::where('email', 'curriculum@kody.games')->firstOrFail();

    expect($admin->username)->toBe('kody_owner')
        ->and($admin->account_role)->toBe(Role::Administrator)
        ->and($admin->account_status)->toBe(AccountStatus::Active)
        ->and($admin->email_verified_at)->not->toBeNull()
        ->and(Hash::check('LaunchStrongPass123!', $admin->password))->toBeTrue()
        ->and($curator->account_role)->toBe(Role::Instructor)
        ->and($curator->account_status)->toBe(AccountStatus::Active)
        ->and(TowerLevel::count())->toBe(80)
        ->and(LearningCourse::where('status', 'Published')->count())->toBe(count(config('curriculum')))
        ->and(LearningModule::where('status', 'Published')->count())->toBeGreaterThanOrEqual(10)
        ->and(CodingChallenge::where('status', 'Published')->count())->toBe(count(config('challenge-examples')) * 3)
        ->and(FaqEntry::where('status', 'Active')->count())->toBe(count(config('showcase-help')))
        ->and(DB::table('audit_events')->where('event', 'production_administrator_bootstrapped')->count())->toBe(1);

    $coursesCount = LearningCourse::count();
    $modulesCount = LearningModule::count();
    $challengesCount = CodingChallenge::count();
    $faqsCount = FaqEntry::count();
    $passwordHash = $admin->password;

    // Rerunning is idempotent and preserves the existing Administrator password and catalog.
    $this->artisan('kody:bootstrap-launch', [
        '--admin-email' => 'owner@kody.games',
        '--admin-username' => 'kody_owner',
        '--with-catalog' => true,
    ])->assertSuccessful();

    expect($admin->fresh()->password)->toBe($passwordHash)
        ->and(LearningCourse::count())->toBe($coursesCount)
        ->and(LearningModule::count())->toBe($modulesCount)
        ->and(CodingChallenge::count())->toBe($challengesCount)
        ->and(FaqEntry::count())->toBe($faqsCount);
});

test('kody:bootstrap-launch fails closed without modifying a conflicting non-Administrator account', function () {
    $learner = User::factory()->create([
        'email' => 'learner@kody.games',
        'username' => 'existing_learner',
        'account_role' => Role::Learner,
    ]);

    putenv('KODY_BOOTSTRAP_ADMIN_PASSWORD=LaunchStrongPass123!');
    try {
        $this->artisan('kody:bootstrap-launch', [
            '--admin-email' => 'learner@kody.games',
            '--admin-username' => 'existing_learner',
        ])->assertFailed();
    } finally {
        putenv('KODY_BOOTSTRAP_ADMIN_PASSWORD');
    }

    expect($learner->fresh()->account_role)->toBe(Role::Learner)
        ->and(DB::table('audit_events')->where('event', 'production_administrator_bootstrapped')->count())->toBe(0);
});
