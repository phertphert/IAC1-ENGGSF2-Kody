<?php

namespace App\Services\Gamification;

use App\Enums\Role;
use App\Models\LearningCourse;
use App\Models\User;
use App\Services\Account\CurrentAccountSession;
use App\Services\Administration\AuditRecorder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class VerifiedCertificates
{
    public function courseQualifies(LearningCourse $course): bool
    {
        $course->loadMissing('creator.creatorVerification', 'publishedRevision');
        $creator = $course->creator;

        return $course->status !== 'Deleted'
            && ! $course->isWithdrawn()
            && $course->published_revision_id !== null
            && $creator !== null
            && $creator->account_role === Role::Instructor
            && $creator->hasCreatorBadge();
    }

    /**
     * @return array{qualifies: bool, earned: bool, completed_count: int, total_count: int, certificate: ?object}
     */
    public function status(?User $learner, LearningCourse $course): array
    {
        $qualifies = $this->courseQualifies($course);
        if (! $qualifies || $learner === null) {
            return ['qualifies' => $qualifies, 'earned' => false, 'completed_count' => 0, 'total_count' => 0, 'certificate' => null];
        }

        $enrollment = DB::table('course_enrollments')
            ->where('user_id', $learner->id)
            ->where('course_id', $course->id)
            ->first();

        if ($enrollment === null) {
            return ['qualifies' => true, 'earned' => false, 'completed_count' => 0, 'total_count' => 0, 'certificate' => null];
        }

        $total = DB::table('course_revision_modules')
            ->where('course_revision_id', $enrollment->course_revision_id)
            ->count();

        $completed = DB::table('course_module_progress')
            ->where('enrollment_id', $enrollment->id)
            ->whereNotNull('completed_at')
            ->count();

        $earned = $total > 0 && $completed >= $total;
        $certificate = DB::table('course_certificates')
            ->where('user_id', $learner->id)
            ->where('course_id', $course->id)
            ->first();

        return [
            'qualifies' => true,
            'earned' => $earned,
            'completed_count' => $completed,
            'total_count' => $total,
            'certificate' => $certificate,
        ];
    }

    public function issueOrFetch(User $actor, string $sessionId, LearningCourse $course): object
    {
        return DB::transaction(function () use ($actor, $sessionId, $course): object {
            $learner = User::whereKey($actor->id)->lockForUpdate()->firstOrFail();
            app(CurrentAccountSession::class)->assert($learner, $sessionId);

            $state = $this->status($learner, $course);
            abort_unless($state['qualifies'] && $state['earned'], 403, 'Complete all lessons in a Verified Instructor course to download a certificate.');

            if ($state['certificate'] !== null) {
                return $state['certificate'];
            }

            $enrollment = DB::table('course_enrollments')
                ->where('user_id', $learner->id)
                ->where('course_id', $course->id)
                ->firstOrFail();

            $revisionTitle = DB::table('course_revisions')->where('id', $enrollment->course_revision_id)->value('title')
                ?? $course->publishedRevision?->title
                ?? 'Kody Verified Course';

            $code = 'KODY-CERT-'.strtoupper(Str::random(10));
            $now = now();
            DB::table('course_certificates')->insert([
                'user_id' => $learner->id,
                'course_id' => $course->id,
                'course_revision_id' => $enrollment->course_revision_id,
                'certificate_code' => $code,
                'course_title' => mb_substr((string) $revisionTitle, 0, 150),
                'instructor_username' => mb_substr((string) ($course->creator?->username ?? 'Verified Instructor'), 0, 60),
                'issued_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $certificate = DB::table('course_certificates')
                ->where('user_id', $learner->id)
                ->where('course_id', $course->id)
                ->firstOrFail();

            app(AuditRecorder::class)->record(
                $learner->id,
                $learner->id,
                'certificate.issued',
                'course_certificate',
                (string) $certificate->id,
                ['course_id' => $course->id, 'code' => $certificate->certificate_code]
            );

            return $certificate;
        });
    }
}
