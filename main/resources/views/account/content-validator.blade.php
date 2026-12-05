@extends('layouts.account')
@section('title', 'Content Validator Program — Kody')
@section('shell-class', 'account-shell-wide')
@section('content')
<p class="overline">INSTRUCTOR PEER VALIDATION</p>
<h1>Apply as a Content Validator</h1>
<p class="intro">Qualified Verified Instructors can serve as peer Content Validators (pseudo-moderators) to review other creators’ pending modules, courses, and coding challenges. Approved validators earn <strong>{{ $qualifications['reward_kb'] }} KodeBits</strong> per completed peer review.</p>

@include('layouts.form-errors')

<section class="lesson-note" aria-labelledby="validator-qualifications-heading">
    <h2 id="validator-qualifications-heading">Qualifications checklist</h2>
    <ul>
        <li><strong>Active Verified Instructor:</strong> {{ $qualifications['is_instructor'] ? 'Met' : 'Not met' }}</li>
        <li><strong>Staff-reviewed Qualifications Badge:</strong> {{ $qualifications['has_badge'] ? 'Met' : 'Required — request your badge under Public creator profile' }}</li>
        <li><strong>Clean standing (no pending reverification hold):</strong> {{ $qualifications['clean_standing'] ? 'Met' : 'Pending reverification' }}</li>
        <li><strong>Published creator track record ({{ $qualifications['min_modules'] }} published modules or {{ $qualifications['min_courses'] }} published course):</strong> {{ $qualifications['published_modules'] }} modules, {{ $qualifications['published_courses'] }} courses ({{ $qualifications['content_met'] ? 'Met' : 'Not yet met' }})</li>
    </ul>
    <p class="field-hint">Scope &amp; safeguards: Content Validators can review other creators’ pending modules, courses, and challenges only. Self-review is blocked, private user documents and financial tools remain strictly restricted to staff, and every decision is audit-logged.</p>
</section>

@if($application)
    <div class="notice">
        <p><strong>Current validator status: {{ $application->status }}</strong></p>
        @if($application->review_notes)<p>{{ $application->review_notes }}</p>@endif
        @if($application->status === 'Approved')
            <p>You can review pending peer submissions in <a href="{{ route('module-reviews.index') }}">Module reviews</a>, <a href="{{ route('course-reviews.index') }}">Course reviews</a>, and <a href="{{ route('challenge-reviews.index') }}">Challenge reviews</a>. Each completed peer review credits {{ $qualifications['reward_kb'] }} KodeBits to your wallet.</p>
        @endif
    </div>
@endif

@if($qualifications['eligible'] && (! $application || in_array($application->status, ['Rejected', 'Revoked'], true)))
    <form class="account-form" method="post" action="{{ route('validator.application.store') }}">
        @csrf
        <label for="validator-motivation">Why do you want to validate peer content? (20–500 characters)</label>
        <textarea id="validator-motivation" name="motivation" rows="4" minlength="20" maxlength="500" required placeholder="Describe your teaching subjects and how you evaluate clarity, accuracy, and learner fairness.">{{ old('motivation', $application?->motivation) }}</textarea>
        <label class="review-check">
            <input type="checkbox" name="confirmed" value="1" required>
            I agree to review peer content objectively, never self-review, and follow Kody’s review standards.
        </label>
        <button class="primary-button" type="submit">Submit Content Validator application</button>
    </form>
@elseif(! $qualifications['eligible'])
    <p class="notice">Meet all four qualifications above before applying. <a class="quiet-link" href="{{ route('creator-profile.edit') }}#qualifications-badge">Check your Qualifications badge</a></p>
@endif
<p class="secondary-link"><a href="{{ route('account.show') }}">Back to your profile</a></p>
@endsection
