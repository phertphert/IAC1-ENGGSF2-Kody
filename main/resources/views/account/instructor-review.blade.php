@extends('layouts.learning')
@section('title', 'Review instructor application — Kody')
@section('content')
<section class="review-page page-width">
    <a class="quiet-link" href="{{ route('instructor-reviews.index') }}"><x-action-icon name="left"/> All applications</a>
    <p class="overline">INSTRUCTOR APPLICATION REVIEW</p>
    <h1>{{ $application->user->username }}</h1>
    <p class="profile-role-line"><x-role-badge :user="$application->user" :show-verified="true"/><span class="status-pill" data-status="{{ $application->user->account_status->value }}">{{ $application->user->account_status->value }}</span></p>
    <p>{{ $application->institution_name }} · {{ $application->specialization }}</p>
    <p>Application status: <b>{{ $application->verification_status }}</b></p>

    @if($application->user->hasScheduledInstructorReview())
        <p class="notice">@if($application->user->instructorReviewIsDue())
            Learner access is on hold until updated credentials are approved.
        @else
            Updated credentials are due {{ $application->user->instructor_review_due_at->utc()->format('M j, Y') }} (UTC).
        @endif</p>
    @endif

    <x-credential-preview
        :meta="$documentMeta"
        :inline-url="route('instructor-reviews.credential', [$application, 'inline' => 1])"
        :download-url="route('instructor-reviews.credential', $application)"
        download-label="Download private credentials"
        :title="$application->user->username.' teaching credentials'"
    />

    @if($errors->any())<div class="form-errors" role="alert">{{ $errors->first() }}</div>@endif
    @if($application->verification_status === 'Pending')
        <form method="post" action="{{ route('instructor-reviews.review', $application) }}" class="account-form review-form">@csrf
            <input type="hidden" name="record_version" value="{{ $application->record_version }}">
            <label>Decision<select name="decision" required><option value="">Choose a decision</option><option value="Approved">Approve Instructor access</option><option value="Rejected">Reject application</option></select></label>
            <label>Feedback (required for rejection)<textarea name="verification_notes" maxlength="255" rows="4">{{ old('verification_notes') }}</textarea></label>
            <label>Next credential review (optional, on approval)<input type="date" name="review_due" min="{{ now()->addDay()->toDateString() }}" value="{{ old('review_due') }}"></label>
            <p class="field-hint">At midnight UTC on this date, learner access goes on hold if updated credentials have not been approved.</p>
            <label class="review-check"><input type="checkbox" name="credibility_reviewed" value="1" required> I have manually reviewed the credentials and their credibility.</label>
            <p class="form-note">Approval grants Instructor access or clears a credential hold. Rejection does not restore content under a hold.</p>
            <button type="submit" class="button button-dark">Save review</button>
        </form>
    @else
        <p class="notice">This application has been reviewed. @if($application->verification_notes){{ $application->verification_notes }}@endif</p>
    @endif

    @if($application->verification_status === 'Approved' && $application->user->account_role === \App\Enums\Role::Instructor && $application->user->account_status === \App\Enums\AccountStatus::Active && !$application->user->instructorReviewIsDue())
        <details class="lesson-note" @if($errors->hasAny(['timing', 'review_due', 'confirmed'])) open @endif>
            <summary>Require updated credentials</summary>
            <form method="post" action="{{ route('instructor-reviews.schedule', $application) }}" class="account-form review-form">@csrf
                <input type="hidden" name="record_version" value="{{ $application->record_version }}">
                <input type="hidden" name="previous_due" value="{{ $application->user->instructor_review_due_at?->timestamp }}">
                <label>When to require review<select name="timing" required><option value="later" @selected(old('timing') === 'later')>Set a deadline</option><option value="now" @selected(old('timing') === 'now')>Put learner access on hold now</option></select></label>
                <label>Deadline (for scheduled reviews)<input type="date" name="review_due" min="{{ now()->addDay()->toDateString() }}" value="{{ old('review_due', $application->user->instructor_review_due_at?->utc()->toDateString()) }}"></label>
                <label class="review-check"><input type="checkbox" name="confirmed" value="1" required> I understand that learners lose access to this instructor’s content when the hold starts.</label>
                <button type="submit" class="button button-secondary">Save reverification requirement</button>
            </form>
        </details>
    @endif

    <p class="field-hint">Qualification documents are private. Check the name, issuing organisation, date and relevance before deciding. Record any concerns in the review.</p>
    @can('verifyCreator', $application->user)
        <div class="badge-status-card lesson-note">
            <div>
                <strong>Qualifications badge</strong>
                <p class="field-hint">
                    @if($application->user->hasCreatorBadge())Badge active on this creator’s public profile.
                    @elseif($badgeRequest)Badge review requested — waiting on staff decision.
                    @else Role approval does not automatically issue a qualifications badge.
                    @endif
                </p>
            </div>
            <a class="button button-secondary" href="{{ route('creator-badges.show', $application->user) }}">Review qualifications badge</a>
        </div>
    @endcan
    <details class="lesson-note">
        <summary>Submitted qualification history</summary>
        <ul class="review-list">
            @foreach($versions as $version)
                @php
                    $vMeta = $versionMeta[$version->application_version] ?? ['available' => false, 'extension' => '', 'size' => null, 'previewable' => false];
                @endphp
                <li>
                    <span>Submission {{ $version->application_version }} · {{ $version->verification_status }}@if(!empty($vMeta['extension'])) · {{ strtoupper($vMeta['extension']) }}@endif</span>
                    <span class="credential-history-actions">
                        @if($vMeta['previewable'])<a class="quiet-link" href="{{ route('instructor-reviews.version-credential', [$application, $version->application_version, 'inline' => 1]) }}" target="_blank" rel="noopener noreferrer">Preview</a>@endif
                        <a href="{{ route('instructor-reviews.version-credential', [$application, $version->application_version]) }}" data-navigation-download>Download private document</a>
                    </span>
                </li>
            @endforeach
        </ul>
        {{ $versions->links() }}
    </details>
</section>
@endsection
