<?php

namespace App\Services\Account;

use App\Enums\AccountStatus;
use App\Models\User;
use App\Services\Administration\AuditRecorder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreatorRatings
{
    /**
     * @return array{average: ?float, count: int, reviews: Collection<int, object>}
     */
    public function summary(int $creatorId, int $limit = 6): array
    {
        $stats = DB::table('creator_ratings')
            ->where('creator_id', $creatorId)
            ->selectRaw('COUNT(*)::int AS total, ROUND(AVG(rating)::numeric, 1) AS avg_rating')
            ->first();

        $reviews = DB::table('creator_ratings')
            ->join('users', 'users.id', '=', 'creator_ratings.rater_id')
            ->where('creator_ratings.creator_id', $creatorId)
            ->where('users.account_status', AccountStatus::Active->value)
            ->orderByDesc('creator_ratings.updated_at')
            ->limit($limit)
            ->get([
                'creator_ratings.id',
                'creator_ratings.rating',
                'creator_ratings.review',
                'creator_ratings.updated_at',
                'users.username as rater_username',
            ]);

        return [
            'average' => $stats && (int) $stats->total > 0 ? (float) $stats->avg_rating : null,
            'count' => (int) ($stats->total ?? 0),
            'reviews' => $reviews,
        ];
    }

    public function canRate(?User $rater, User $creator): bool
    {
        if ($rater === null || $rater->id === $creator->id || $rater->account_status !== AccountStatus::Active || $rater->email_verified_at === null) {
            return false;
        }

        // Require at least one completed module, enrolled course completion, or passed coding challenge authored by this creator.
        $completedModule = DB::table('learning_activity_days')
            ->join('learning_modules', DB::raw("CONCAT('module-', learning_modules.id)"), '=', 'learning_activity_days.level')
            ->where('learning_activity_days.user_id', $rater->id)
            ->where('learning_modules.created_by', $creator->id)
            ->exists();
        if ($completedModule) {
            return true;
        }

        $readModule = DB::table('module_read_completions')
            ->join('learning_modules', 'learning_modules.id', '=', 'module_read_completions.module_id')
            ->where('module_read_completions.user_id', $rater->id)
            ->where('learning_modules.created_by', $creator->id)
            ->exists();
        if ($readModule) {
            return true;
        }

        $completedCourseLesson = DB::table('course_module_progress')
            ->join('course_enrollments', 'course_enrollments.id', '=', 'course_module_progress.enrollment_id')
            ->join('learning_courses', 'learning_courses.id', '=', 'course_enrollments.course_id')
            ->where('course_enrollments.user_id', $rater->id)
            ->where('learning_courses.created_by', $creator->id)
            ->whereNotNull('course_module_progress.completed_at')
            ->exists();
        if ($completedCourseLesson) {
            return true;
        }

        return DB::table('challenge_submissions')
            ->join('challenge_participations', 'challenge_participations.id', '=', 'challenge_submissions.participation_id')
            ->join('coding_challenges', 'coding_challenges.id', '=', 'challenge_participations.challenge_id')
            ->where('challenge_participations.user_id', $rater->id)
            ->where('coding_challenges.created_by', $creator->id)
            ->where('challenge_submissions.status', 'Passed')
            ->exists();
    }

    public function save(User $actor, string $sessionId, User $creator, int $rating, ?string $review): void
    {
        DB::transaction(function () use ($actor, $sessionId, $creator, $rating, $review): void {
            $rater = User::whereKey($actor->id)->lockForUpdate()->firstOrFail();
            app(CurrentAccountSession::class)->assert($rater, $sessionId);
            abort_unless(app(CreatorProfiles::class)->visible($creator), 404);
            if ($rater->id === $creator->id) {
                throw ValidationException::withMessages(['rating' => 'You cannot rate your own creator profile.']);
            }
            if (! $this->canRate($rater, $creator)) {
                throw ValidationException::withMessages(['rating' => 'Complete at least one published module, course lesson, or challenge by this creator before rating.']);
            }

            $cleanReview = $review !== null ? trim($review) : null;
            if ($cleanReview === '') {
                $cleanReview = null;
            }

            DB::table('creator_ratings')->updateOrInsert(
                ['creator_id' => $creator->id, 'rater_id' => $rater->id],
                [
                    'rating' => $rating,
                    'review' => $cleanReview,
                    'created_at' => DB::table('creator_ratings')->where('creator_id', $creator->id)->where('rater_id', $rater->id)->value('created_at') ?? now(),
                    'updated_at' => now(),
                ]
            );

            app(AuditRecorder::class)->record($rater->id, $creator->id, 'creator.rated', 'user', (string) $creator->id, ['rating' => $rating]);
        });
    }
}
