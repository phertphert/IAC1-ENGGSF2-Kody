<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;

trait HasStaffWithdrawal
{
    public function isWithdrawn(): bool
    {
        return $this->staff_withdrawn_at !== null;
    }

    public function isUnavailable(): bool
    {
        if ($this->isWithdrawn()) {
            return true;
        }

        if ($this->relationLoaded('creator') && $this->creator !== null
            && array_key_exists('instructor_review_due_at', $this->creator->getAttributes())) {
            return $this->creator->instructorReviewIsDue();
        }

        return User::whereKey($this->created_by)->where('instructor_review_due_at', '<=', now())->exists();
    }

    /** @param Builder<static> $query */
    public function scopeAvailableToLearners(Builder $query): void
    {
        self::constrainLearnerAvailability($query);
    }

    /** @template T of \Illuminate\Database\Eloquent\Model
     * @param  Builder<T>  $query
     */
    public static function constrainLearnerAvailability(Builder $query): void
    {
        $model = $query->getModel();
        $query->whereNull($model->qualifyColumn('staff_withdrawn_at'));
        self::excludeInstructorReviewHolds($query->getQuery(), $model->getTable());
    }

    public static function excludeInstructorReviewHolds(QueryBuilder $query, string $table): void
    {
        $query->whereNotExists(function (QueryBuilder $owner) use ($table): void {
            $owner->selectRaw('1')->from('users as publication_owner')
                ->whereColumn('publication_owner.id', $table.'.created_by')
                ->where('publication_owner.instructor_review_due_at', '<=', now());
        });
    }
}
