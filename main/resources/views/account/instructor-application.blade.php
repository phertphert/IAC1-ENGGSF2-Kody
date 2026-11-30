@extends('layouts.account')
@section('title', 'Apply as an Instructor — Kody')
@section('shell-class', 'account-shell-wide')
@section('content')
@include('layouts.local-role-demo')
<p class="eyebrow">INSTRUCTOR APPLICATION</p>
@if($renewal)
<h1>Update your teaching credentials</h1>
@if(auth()->user()->instructorReviewIsDue())
<p class="intro">Learner access to your published content is on hold until staff approves updated credentials. Your content, purchase records, and learner progress are preserved.</p>
@else
<p class="intro">Submit updated credentials before {{ auth()->user()->instructor_review_due_at->utc()->format('M j, Y') }} (UTC) so staff can review them before learner access goes on hold.</p>
@endif
@else
<h1>Become a learning creator</h1>
<p class="intro">Apply for Instructor access by sharing your teaching credentials for staff review. Your current learning access stays active while your application is checked.</p>

<ul class="creator-steps role-benefits" aria-label="What Instructors can do">
    <li><strong>Build interactive modules</strong><span>Author articles, videos, coding games, and graded practice quizzes.</span></li>
    <li><strong>Organize guided courses</strong><span>Combine your approved modules into structured sequential or open courses.</span></li>
    <li><strong>Publish coding challenges &amp; profile</strong><span>Create coding problems, share your public Instructor profile, and request a staff-reviewed qualifications badge.</span></li>
</ul>
@endif

@if($errors->any())<div class="form-errors" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
@if($application)<div class="notice"><strong>Current application status: {{ $application->verification_status }}</strong>@if($application->verification_notes)<p>{{ $application->verification_notes }}</p>@endif</div>@endif

<section class="instructor-guidelines-summary lesson-note" aria-labelledby="guidelines-summary-heading">
    <div class="guidelines-summary-head">
        <h2 id="guidelines-summary-heading">Document guidelines &amp; privacy transparency</h2>
        <a class="quiet-link" href="{{ route('help.instructor-guidelines') }}">Read full guidelines</a>
    </div>
    <div class="guidelines-summary-grid">
        <div>
            <strong>Valid documents</strong>
            <ul>
                <li>Current faculty/teacher ID or appointment letter</li>
                <li>Diploma, academic transcript, or PRC teaching license (LPT)</li>
                <li>Accredited CS/IT/technical certification with issuer &amp; date</li>
            </ul>
            <p class="field-hint">Not accepted: unreadable crops, expired IDs without renewal proof, social profiles, or password-protected PDFs. Black out unrelated ID/bank numbers before uploading.</p>
        </div>
        <div>
            <strong>Who can access it &amp; transparency</strong>
            <ul>
                <li>Stored privately outside the web root — never shown on your public profile or to learners.</li>
                <li>Only authorized <strong>Moderators and Administrators</strong> can view or download your file (no self-review).</li>
                <li>Every preview, download, and decision is <strong>audit-logged</strong>; rejected submissions include written feedback.</li>
            </ul>
        </div>
    </div>
</section>

@if($pendingContributor)<p class="notice">Your Contributor application is awaiting review. Wait for its decision before applying for Instructor access.</p>
@elseif(!$application || $application->verification_status === 'Rejected' || ($renewal && $application->verification_status === 'Approved'))
<form class="account-form" method="POST" enctype="multipart/form-data" action="{{ route('instructor-application.store') }}">@csrf
<input type="hidden" name="record_version" value="{{ $application?->record_version ?? 0 }}">
<div class="form-row">
    <label>Institution<input name="institution_name" value="{{ old('institution_name', $application?->institution_name) }}" maxlength="100" required placeholder="School, university, or organization"></label>
    <label>Specialization<input name="specialization" value="{{ old('specialization', $application?->specialization) }}" maxlength="100" required placeholder="e.g. Computer Science, Web Development"></label>
</div>
@php
    $credMaxKb = (int) config('account.credentials.max_kilobytes', 5120);
@endphp
<label>Teaching credentials<input type="file" name="credential_document" accept="application/pdf,image/jpeg,image/png,.pdf,.jpg,.jpeg,.png" data-file-constraints data-max-bytes="{{ $credMaxKb * 1024 }}" data-max-files="1" data-allowed-types="application/pdf,image/jpeg,image/png" data-allowed-extensions="pdf,jpg,jpeg,png" required><small class="file-constraints-note">Accepted formats: <strong>PDF, JPEG, or PNG</strong> · Maximum size: <strong>{{ number_format($credMaxKb / 1024, 1) }} MB</strong> · Standard unencrypted files only. Stored privately for authorized staff reviewers.</small></label>
<p class="file-constraint-feedback" data-file-feedback="credential_document" role="status" aria-live="polite" hidden></p>
<label class="checkbox-label"><input type="checkbox" name="confirmed" value="1" required> I confirm these credentials are ready for review.</label>
<button class="primary-button">{{ $renewal ? 'Submit updated credentials' : ($application ? 'Resubmit application' : 'Apply to become a creator') }}</button></form>
@else<p class="lesson-note">Your application is awaiting staff review. Another submission is available only if an application is returned.</p>@endif

<section class="application-history" aria-labelledby="instructor-history-heading">
    <h2 id="instructor-history-heading">Your application history</h2>
    <div class="review-list">
        @forelse($history as $version)
            <div class="lesson-note">
                <b>Submission {{ $version->application_version }} · {{ $version->verification_status }}</b>
                @if($version->verification_notes)<p>{{ $version->verification_notes }}</p>@endif
            </div>
        @empty
            <p class="field-hint">Your submitted Instructor applications and review decisions will appear here.</p>
        @endforelse
    </div>
    @if($history instanceof \Illuminate\Contracts\Pagination\Paginator){{ $history->links() }}@endif
</section>
<p class="secondary-link"><a href="{{ route('account.show') }}">Back to your profile</a></p>
@endsection
