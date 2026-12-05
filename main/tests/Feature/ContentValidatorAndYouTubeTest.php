<?php

use App\Enums\Role;
use App\Models\User;
use App\Services\Account\ContentValidators;
use App\Services\Content\ModulePublishing;
use App\Services\Transactions\WalletLedger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

test('qualified Verified Instructors can apply as Content Validators, review peer content, and earn KodeBit perks without self-review or moderation access', function () {
    $module = moduleFixture(true);
    $validator = User::findOrFail($module->created_by);
    $course = courseFixture(true, $module);
    $admin = moduleAccount(Role::Administrator);
    $peerModule = moduleFixture(false);
    $peerOwner = User::findOrFail($peerModule->created_by);
    app(ModulePublishing::class)->submit($peerOwner, 'module-test-session', $peerModule, 1);

    // Without Verified Qualifications Badge, Instructor cannot apply yet.
    moduleSignIn($this, $validator);
    $this->postJson(route('validator.application.store'), [
        'motivation' => 'I want to help review computer science modules for clarity and accuracy.',
        'confirmed' => true,
    ])->assertUnprocessable();

    // Grant Verified Qualifications Badge.
    $proof = approvedBadgeProof($validator);
    DB::table('creator_verifications')->insert([
        'user_id' => $validator->id,
        'role' => Role::Instructor->value,
        'instructor_application_id' => $proof->id,
        'active' => true,
        'reviewed_by' => $admin->id,
        'reviewed_at' => now(),
        'record_version' => 1,
    ]);
    $validator->unsetRelation('creatorVerification');

    // Now eligible: submit application.
    $this->post(route('validator.application.store'), [
        'motivation' => 'I teach algorithms and Java and want to peer-review incoming modules accurately.',
        'confirmed' => true,
    ])->assertRedirect(route('validator.application.show'));

    $application = DB::table('content_validator_applications')->where('user_id', $validator->id)->firstOrFail();
    expect($application->status)->toBe('Pending');

    // Administrator approves Content Validator.
    moduleSignIn($this, $admin);
    $this->post(route('validator.reviews.decide', $application->id), [
        'record_version' => 1,
        'decision' => 'Approved',
        'confirmed' => true,
    ])->assertRedirect(route('validator.reviews.index'));

    expect(app(ContentValidators::class)->isApproved($validator->fresh()))->toBeTrue();
    // Can review peer modules, cannot self-review, cannot moderate (withdraw/restore).
    expect(Gate::forUser($validator->fresh())->allows('review', $peerModule))->toBeTrue()
        ->and(Gate::forUser($validator->fresh())->allows('review', $module))->toBeFalse()
        ->and(Gate::forUser($validator->fresh())->allows('moderate', $peerModule))->toBeFalse();

    // Reviewing a peer module credits +5 KodeBits to the validator's wallet!
    moduleSignIn($this, $validator->fresh());
    app(ModulePublishing::class)->review($validator->fresh(), session()->getId(), $peerModule->fresh(), 2, 'Approved', 'Clear lesson.');
    expect(app(WalletLedger::class)->snapshot($validator->id)['balance'])->toBe(ContentValidators::REVIEW_REWARD_KB);
});

test('YouTube embed ownership verification requires linked Google YouTube channel and rejects unowned videos', function () {
    config([
        'services.google.youtube_ownership_required' => true,
        'services.google.youtube_api_key' => 'test-yt-key',
    ]);

    $instructor = moduleAccount(Role::Instructor);
    $publishing = app(ModulePublishing::class);

    // 1. Without linked Google account, embedding a YouTube URL fails validation.
    expect(fn () => $publishing->save($instructor, 'module-test-session', moduleData([
        'type' => 'Video',
        'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
    ])))->toThrow(ValidationException::class);

    // 2. Link Google account with a verified YouTube channel ID.
    DB::table('google_identities')->insert([
        'user_id' => $instructor->id,
        'subject_hash' => hash('sha256', 'yt-creator-sub'),
        'record_version' => 1,
        'youtube_channel_id' => 'UC_OWNED_CHANNEL_123',
        'youtube_channel_title' => 'Instructor CS Channel',
        'youtube_verified_at' => now(),
        'linked_at' => now(),
    ]);

    // 3. Video owned by someone else is rejected; 4. Video owned by the creator's own channel succeeds!
    Http::fake([
        'https://www.googleapis.com/youtube/v3/videos*' => Http::sequence()
            ->push(['items' => [['snippet' => ['channelId' => 'UC_SOMEONE_ELSE_999']]]], 200)
            ->push(['items' => [['snippet' => ['channelId' => 'UC_OWNED_CHANNEL_123']]]], 200),
    ]);

    expect(fn () => $publishing->save($instructor, 'module-test-session', moduleData([
        'type' => 'Video',
        'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
    ])))->toThrow(ValidationException::class);

    $saved = $publishing->save($instructor, 'module-test-session', moduleData([
        'type' => 'Video',
        'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
    ]));
    expect($saved->latestRevision->video_url)->toBe('https://www.youtube.com/watch?v=dQw4w9WgXcQ');
});
