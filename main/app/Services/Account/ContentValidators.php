<?php

namespace App\Services\Account;

use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Models\LearningCourse;
use App\Models\LearningModule;
use App\Models\User;
use App\Services\Administration\AuditRecorder;
use App\Services\Transactions\WalletLedger;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ContentValidators
{
    public const MIN_MODULES = 2;

    public const MIN_COURSES = 1;

    public const REVIEW_REWARD_KB = 5;

    public function isApproved(?User $user): bool
    {
        if ($user === null || $user->account_status !== AccountStatus::Active || $user->email_verified_at === null) {
            return false;
        }
        if ($user->account_role !== Role::Instructor || $user->hasScheduledInstructorReview()) {
            return false;
        }
        if (! $user->hasCreatorBadge()) {
            return false;
        }

        return DB::table('content_validator_applications')
            ->where('user_id', $user->id)
            ->where('status', 'Approved')
            ->exists();
    }

    /**
     * @return array{eligible: bool, is_instructor: bool, has_badge: bool, clean_standing: bool, published_modules: int, published_courses: int, content_met: bool, min_modules: int, min_courses: int, reward_kb: int}
     */
    public function qualifications(User $user): array
    {
        $isInstructor = $user->account_role === Role::Instructor && $user->account_status === AccountStatus::Active && $user->email_verified_at !== null;
        $hasBadge = $user->hasCreatorBadge();
        $cleanStanding = ! $user->hasScheduledInstructorReview();
        $publishedModules = LearningModule::where('created_by', $user->id)->where('status', 'Published')->count();
        $publishedCourses = LearningCourse::where('created_by', $user->id)->where('status', 'Published')->count();
        $contentMet = $publishedModules >= self::MIN_MODULES || $publishedCourses >= self::MIN_COURSES;

        return [
            'eligible' => $isInstructor && $hasBadge && $cleanStanding && $contentMet,
            'is_instructor' => $isInstructor,
            'has_badge' => $hasBadge,
            'clean_standing' => $cleanStanding,
            'published_modules' => $publishedModules,
            'published_courses' => $publishedCourses,
            'content_met' => $contentMet,
            'min_modules' => self::MIN_MODULES,
            'min_courses' => self::MIN_COURSES,
            'reward_kb' => self::REVIEW_REWARD_KB,
        ];
    }

    public function apply(User $actor, string $sessionId, string $motivation): void
    {
        DB::transaction(function () use ($actor, $sessionId, $motivation): void {
            $user = User::whereKey($actor->id)->lockForUpdate()->firstOrFail();
            app(CurrentAccountSession::class)->assert($user, $sessionId);
            if ($user->account_role !== Role::Instructor) {
                throw new AuthorizationException('Only Verified Instructors may apply as Content Validators.');
            }
            $qual = $this->qualifications($user);
            if (! $qual['eligible']) {
                throw ValidationException::withMessages(['motivation' => 'Meet all Content Validator qualifications (Verified Instructor badge, clean standing, and at least 2 published modules or 1 published course) before applying.']);
            }
            $existing = DB::table('content_validator_applications')->where('user_id', $user->id)->lockForUpdate()->first();
            if ($existing !== null && in_array($existing->status, ['Pending', 'Approved'], true)) {
                throw ValidationException::withMessages(['motivation' => 'Your Content Validator application is already '.$existing->status.'.']);
            }

            $version = ($existing?->record_version ?? 0) + 1;
            DB::table('content_validator_applications')->updateOrInsert(
                ['user_id' => $user->id],
                [
                    'status' => 'Pending',
                    'motivation' => trim($motivation),
                    'published_modules_count' => $qual['published_modules'],
                    'published_courses_count' => $qual['published_courses'],
                    'review_notes' => null,
                    'reviewed_by' => null,
                    'reviewed_at' => null,
                    'record_version' => $version,
                    'created_at' => $existing?->created_at ?? now(),
                    'updated_at' => now(),
                ]
            );

            app(AuditRecorder::class)->record($user->id, $user->id, 'content_validator.applied', 'user', (string) $user->id, ['version' => $version]);
        });
    }

    public function decide(User $actor, string $sessionId, int $applicationId, int $expectedVersion, string $decision, ?string $notes): void
    {
        if (! in_array($decision, ['Approved', 'Rejected', 'Revoked'], true)) {
            throw ValidationException::withMessages(['decision' => 'Choose a valid validator decision.']);
        }
        if (in_array($decision, ['Rejected', 'Revoked'], true) && trim((string) $notes) === '') {
            throw ValidationException::withMessages(['review_notes' => 'Provide a written reason when rejecting or revoking Content Validator status.']);
        }

        DB::transaction(function () use ($actor, $sessionId, $applicationId, $expectedVersion, $decision, $notes): void {
            $reviewer = User::whereKey($actor->id)->lockForUpdate()->firstOrFail();
            app(CurrentAccountSession::class)->assert($reviewer, $sessionId);
            if ($reviewer->account_role !== Role::Administrator) {
                throw new AuthorizationException('Only Administrators can approve or revoke Content Validators.');
            }

            $app = DB::table('content_validator_applications')->where('id', $applicationId)->lockForUpdate()->first();
            abort_if($app === null, 404);
            if ((int) $app->user_id === $reviewer->id) {
                throw new AuthorizationException('You cannot review your own Content Validator application.');
            }
            if ((int) $app->record_version !== $expectedVersion) {
                throw ValidationException::withMessages(['decision' => 'This application changed. Reload before deciding.']);
            }
            if ($decision === 'Approved') {
                $applicant = User::findOrFail($app->user_id);
                if (! $this->qualifications($applicant)['eligible']) {
                    throw ValidationException::withMessages(['decision' => 'The applicant no longer meets Content Validator qualifications.']);
                }
            }

            DB::table('content_validator_applications')->where('id', $app->id)->update([
                'status' => $decision,
                'review_notes' => $notes !== null && trim($notes) !== '' ? trim($notes) : null,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'record_version' => $expectedVersion + 1,
                'updated_at' => now(),
            ]);

            app(AuditRecorder::class)->record(
                $reviewer->id,
                (int) $app->user_id,
                'content_validator.'.strtolower($decision),
                'content_validator_application',
                (string) $app->id,
                ['version' => $expectedVersion + 1]
            );
        });
    }

    /** Credit bounded KodeBit perk when an approved Content Validator completes a peer content review. */
    public function rewardCompletedReview(User $reviewer, string $kind, int $contentId, int $revisionNumber): void
    {
        if (! $this->isApproved($reviewer)) {
            return;
        }
        $kb = self::REVIEW_REWARD_KB;
        $reference = "validator-review:{$kind}:{$contentId}:v{$revisionNumber}";
        app(WalletLedger::class)->credit($reviewer->id, $reference, 'Reward', $kb, 0, 0);
        app(AuditRecorder::class)->record(
            $reviewer->id,
            $reviewer->id,
            'content_validator.reward_credited',
            $kind,
            (string) $contentId,
            ['revision' => $revisionNumber, 'kodebits' => $kb]
        );
    }
}
