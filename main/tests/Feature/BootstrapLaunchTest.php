<?php

use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Models\CodingChallenge;
use App\Models\FaqEntry;
use App\Models\LearningCourse;
use App\Models\LearningModule;
use App\Models\TowerLevel;
use App\Models\User;
use App\Services\Transactions\Xendit\Readiness;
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

function presentationBootstrapOptions(): array
{
    return [
        '--presentation' => true,
        '--with-catalog' => true,
        '--admin-email' => 'owner@example.test',
        '--admin-username' => 'kody_owner',
        '--curator-email' => 'instructor@example.test',
        '--curator-username' => 'kody_instructor',
        '--moderator-email' => 'moderator@example.test',
        '--contributor-email' => 'contributor@example.test',
        '--learner-email' => 'learner@example.test',
    ];
}

test('presentation bootstrap seeds verified roles, paid practice and private files without resetting credentials', function () {
    Storage::fake('s3');
    config(['content-media.disk' => 's3']);
    $gate = $this->partialMock(Readiness::class, fn ($mock) => $mock->shouldReceive('presentationTarget')->andReturnTrue());
    $options = presentationBootstrapOptions();
    $this->artisan('kody:bootstrap-launch', $options)->assertSuccessful();

    foreach (['admin' => Role::Administrator, 'curator' => Role::Instructor, 'moderator' => Role::Moderator,
        'contributor' => Role::Contributor, 'learner' => Role::Learner] as $slot => $role) {
        $user = User::where('email', $options['--'.$slot.'-email'])->sole();
        expect($user->account_role)->toBe($role)
            ->and($user->account_status)->toBe(AccountStatus::Active)
            ->and($user->email_verified_at)->not->toBeNull();
    }
    $instructor = User::where('email', $options['--curator-email'])->sole();
    $paid = LearningModule::where('created_by', $instructor->id)->whereHas('publishedRevision', fn ($query) => $query->where('price_kb', 25))->sole();
    expect($paid->publishedRevision->title)->toBe('Practice: Put instructions in order')
        ->and(TowerLevel::count())->toBe(80)
        ->and($gate->presentationDatabaseMarked())->toBeTrue()
        ->and(Storage::disk('s3')->allFiles())->not->toBeEmpty();

    $hashes = User::orderBy('id')->pluck('password', 'id')->all();
    $files = Storage::disk('s3')->allFiles();
    $this->artisan('kody:bootstrap-launch', $options)->assertSuccessful();
    expect(User::count())->toBe(5)
        ->and(User::orderBy('id')->pluck('password', 'id')->all())->toBe($hashes)
        ->and(Storage::disk('s3')->allFiles())->toBe($files)
        ->and(DB::table('audit_events')->where('event', Readiness::PRESENTATION_MARKER)->count())->toBe(1);
});

test('presentation bootstrap rolls back roles and marker after an identity conflict', function () {
    Storage::fake('s3');
    config(['content-media.disk' => 's3']);
    $gate = $this->partialMock(Readiness::class, fn ($mock) => $mock->shouldReceive('presentationTarget')->andReturnTrue());
    $options = presentationBootstrapOptions();
    $existing = User::factory()->create(['email' => $options['--admin-email'], 'username' => $options['--admin-username'], 'account_role' => Role::Learner]);

    $this->artisan('kody:bootstrap-launch', $options)->assertFailed();
    expect($gate->presentationDatabaseMarked())->toBeFalse()
        ->and(User::count())->toBe(1)
        ->and($existing->fresh()->account_role)->toBe(Role::Learner);
});
