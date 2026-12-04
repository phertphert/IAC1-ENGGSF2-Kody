<?php

use App\Enums\Role;
use App\Models\User;
use App\Services\Content\CourseLearning;
use App\Services\Gamification\VerifiedCertificates;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

test('creators can save Coursera-style public fields and verified learners who completed work can rate them', function () {
    $module = moduleFixture(true);
    $creator = User::findOrFail($module->created_by);
    moduleSignIn($this, $creator);

    $this->put(route('creator-profile.update'), [
        'record_version' => 0,
        'headline' => 'CS Lecturer',
        'organization' => 'University of Baguio',
        'expertise_areas' => 'Java, Algorithms, Data Structures',
        'years_experience' => 7,
        'teaching_languages' => 'English, Filipino',
        'bio' => 'Teaching programming fundamentals.',
        'confirmed' => true,
    ])->assertRedirect(route('creators.show', $creator));

    $this->get(route('creators.show', $creator))->assertOk()
        ->assertSee('University of Baguio')
        ->assertSee('Java, Algorithms, Data Structures')
        ->assertSee('7 years')
        ->assertSee('English, Filipino');

    // A learner who has not completed any work cannot rate yet.
    $learner = moduleAccount(Role::Learner);
    moduleSignIn($this, $learner);
    $this->postJson(route('creators.rate', $creator), ['rating' => 5, 'review' => 'Great!'])
        ->assertUnprocessable();

    // Mark the creator's module read by the learner.
    DB::table('module_read_completions')->insert([
        'user_id' => $learner->id,
        'module_id' => $module->id,
        'revision_id' => $module->published_revision_id,
        'completed_at' => now(),
    ]);

    $this->post(route('creators.rate', $creator), ['rating' => 5, 'review' => 'Very clear explanations!'])
        ->assertRedirect(route('creators.show', $creator).'#creator-ratings');

    $this->get(route('creators.show', $creator))->assertOk()
        ->assertSee('5.0 ★ (1)')
        ->assertSee('Very clear explanations!');
});

test('downloadable verified certificates require a Verified Instructor course with 100% completion and verify publicly', function () {
    $module = moduleFixture(true);
    $instructor = User::findOrFail($module->created_by);
    $reviewer = moduleAccount(Role::Moderator);
    $learner = moduleAccount(Role::Learner);
    $course = courseFixture(true, $module, ['title' => 'Verified Java Foundations']);

    // Without Verified Instructor badge, course does not qualify for verified certificates.
    expect(app(VerifiedCertificates::class)->courseQualifies($course))->toBeFalse();

    // Grant Verified Instructor badge.
    $proof = approvedBadgeProof($instructor);
    DB::table('creator_verifications')->insert([
        'user_id' => $instructor->id,
        'role' => Role::Instructor->value,
        'instructor_application_id' => $proof->id,
        'active' => true,
        'reviewed_by' => $reviewer->id,
        'reviewed_at' => now(),
        'record_version' => 1,
    ]);
    $course->unsetRelation('creator');
    expect(app(VerifiedCertificates::class)->courseQualifies($course))->toBeTrue();

    // Enroll learner; before completing lessons, download is forbidden.
    app(CourseLearning::class)->enroll($learner, 'module-test-session', $course->id, $course->published_revision_id);
    moduleSignIn($this, $learner);
    $this->get(route('certificates.download', $course))->assertForbidden();

    // Complete the lesson in the enrollment.
    $enrollment = DB::table('course_enrollments')->where('user_id', $learner->id)->where('course_id', $course->id)->firstOrFail();
    $slot = DB::table('course_revision_modules')->where('course_revision_id', $enrollment->course_revision_id)->firstOrFail();
    DB::table('course_module_progress')->insert([
        'enrollment_id' => $enrollment->id,
        'assignment_id' => $slot->id,
        'course_revision_id' => $enrollment->course_revision_id,
        'first_accessed_at' => now(),
        'last_accessed_at' => now(),
        'completed_at' => now(),
        'validated_input' => json_encode(['completed' => true]),
    ]);

    $pdf = $this->get(route('certificates.download', $course));
    $pdf->assertOk()->assertHeader('Content-Type', 'application/pdf');
    expect(substr($pdf->getContent(), 0, 5))->toBe('%PDF-');

    $cert = DB::table('course_certificates')->where('user_id', $learner->id)->where('course_id', $course->id)->firstOrFail();
    $this->get(route('certificates.verify', $cert->certificate_code))->assertOk()
        ->assertSee('Verified Kody Certificate')
        ->assertSee('Verified Java Foundations')
        ->assertSee($learner->username)
        ->assertSee($instructor->username);

    $this->get(route('certificates.verify', 'KODY-CERT-0000000000'))->assertNotFound();
});
