@extends('layouts.learning')
@section('title', 'Certificate Verification — Kody')
@section('content')
<section class="review-page page-width">
    <p class="overline">CERTIFICATE VERIFICATION</p>
    @if($certificate)
        <h1>Verified Kody Certificate</h1>
        <div class="notice">
            <p><strong>Certificate code {{ $certificate->certificate_code }} is valid.</strong></p>
            <p>This completion record was server-verified by Kody for a course authored by a staff-verified Instructor.</p>
        </div>
        <dl class="profile-details">
            <dt>Learner</dt><dd>{{ $certificate->learner_username }}</dd>
            <dt>Course</dt><dd>{{ $certificate->course_title }}</dd>
            <dt>Verified Instructor</dt><dd>{{ $certificate->instructor_username }}</dd>
            <dt>Issued date</dt><dd>{{ \Carbon\CarbonImmutable::parse($certificate->issued_at)->setTimezone('Asia/Manila')->format('F j, Y') }} (Asia/Manila)</dd>
        </dl>
    @else
        <h1>Certificate not found</h1>
        <p class="notice">No verified Kody certificate matches code <code>{{ $code }}</code>. Check the code printed on the certificate and try again.</p>
    @endif
    <p class="secondary-link"><a href="{{ route('home') }}">Return to Kody</a></p>
</section>
@endsection
