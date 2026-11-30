@extends('layouts.learning')
@section('title', 'Instructor Verification Guidelines | Kody')
@section('content')
@php
    $credMaxKb = (int) config('account.credentials.max_kilobytes', 5120);
    $credMaxMb = number_format($credMaxKb / 1024, 1);
@endphp
<article class="page-width legal-page guidelines-page">
    <p class="overline">INSTRUCTOR APPLICATION GUIDE</p>
    <h1>Instructor Verification &amp; Transparency Guidelines</h1>
    <p class="intro">Before applying for Instructor access on <strong>kody.games</strong>, review what documents are valid, how your files are protected, who can access them, and how every review decision is tracked transparently.</p>

    <nav class="legal-toc" aria-label="Guideline sections">
        <h2>Table of contents</h2>
        <ol>
            <li><a href="#valid-documents">1. Valid documents you can upload</a></li>
            <li><a href="#not-accepted">2. What is not accepted</a></li>
            <li><a href="#file-requirements">3. Technical file rules &amp; what to redact</a></li>
            <li><a href="#who-has-access">4. Who has access to your documents</a></li>
            <li><a href="#transparency-safeguards">5. Transparency &amp; accountability commitments</a></li>
            <li><a href="#review-lifecycle">6. Review timeline, qualifications badge &amp; reverification</a></li>
        </ol>
    </nav>

    <h2 id="valid-documents">1. Valid documents you can upload</h2>
    <p>Upload <strong>one clear, current document</strong> that confirms your identity and teaching or subject-matter qualification in programming, computer science, IT, or education. Any of the following are accepted:</p>
    <div class="guidelines-grid">
        <section class="guidelines-card">
            <h3>Academic &amp; Faculty Proof</h3>
            <ul>
                <li>Current <strong>Faculty / Teacher Employment ID</strong> issued by a school, college, or university.</li>
                <li>Official <strong>Teaching Appointment Letter</strong> or certificate of employment showing your role and institution.</li>
                <li>Recent <strong>institutional syllabus or teaching assignment</strong> listing your name and department.</li>
            </ul>
        </section>
        <section class="guidelines-card">
            <h3>Degrees, Licenses &amp; Certifications</h3>
            <ul>
                <li><strong>College/University Diploma</strong> or official academic transcript in CS, IT, Engineering, or Education.</li>
                <li><strong>Professional Teaching License</strong> (for example, PRC Licensed Professional Teacher / LPT).</li>
                <li><strong>Accredited Industry or Technical Certification</strong> (verifiable issuer, credential name, and date).</li>
            </ul>
        </section>
    </div>

    <h2 id="not-accepted">2. What is not accepted</h2>
    <ul class="guidelines-list">
        <li>Blurry, dark, heavily cropped, or unreadable photos where your name or issuing institution cannot be verified.</li>
        <li>Unverified social media profiles, screenshots of personal blogs, or self-authored résumés with no official issuer.</li>
        <li>Expired licenses or IDs without accompanying renewal proof.</li>
        <li>Documents belonging to another person or altered/forged credentials.</li>
        <li>Password-protected/encrypted PDFs, executable files, macros, archives (ZIP/RAR), or Word/PowerPoint files.</li>
    </ul>

    <h2 id="file-requirements">3. Technical file rules &amp; what to redact</h2>
    <ul class="guidelines-list">
        <li><strong>Accepted formats:</strong> Standard <code>PDF</code>, <code>JPEG</code>, or <code>PNG</code> only (verified by MIME type and file signature).</li>
        <li><strong>Maximum file size:</strong> <strong>{{ $credMaxMb }} MB</strong> per submission (images up to 8000 px per side and 25 megapixels).</li>
        <li><strong>Must be clearly legible:</strong> Your full name, issuing institution or authority, qualification/role title, and issue or validity date.</li>
        <li><strong>Privacy redaction tip:</strong> Before uploading, black out unrelated sensitive numbers such as government tax IDs (TIN/SSS/SSN), bank details, QR payment codes, or full home street addresses. We only need proof of your teaching or subject-matter qualification.</li>
    </ul>

    <h2 id="who-has-access">4. Who has access to your documents</h2>
    <div class="guidelines-grid">
        <section class="guidelines-card">
            <h3>Who CAN view your file</h3>
            <ul>
                <li><strong>Authorized Kody Moderators &amp; Administrators only</strong> — strictly to review your application, verify an optional Qualifications Badge request, handle an appeal, or review updated proof during reverification.</li>
                <li><strong>No self-review:</strong> Staff members are blocked from reviewing or approving their own applications.</li>
            </ul>
        </section>
        <section class="guidelines-card">
            <h3>Who CANNOT view your file</h3>
            <ul>
                <li><strong>Never public:</strong> Stored privately outside the public web root — never indexed, never served on a public URL, and never attached to your public creator profile.</li>
                <li><strong>Hidden from learners &amp; other creators:</strong> Learners only see your public Instructor role and, if separately granted, your Qualifications Badge — never your uploaded documents.</li>
            </ul>
        </section>
    </div>

    <h2 id="transparency-safeguards">5. Transparency &amp; accountability commitments</h2>
    <ol class="guidelines-list">
        <li><strong>Every view and download is audit-logged:</strong> Whenever a Moderator or Administrator previews or downloads your private file, Kody records an immutable audit event with the reviewer ID, your account ID, submission version, and timestamp.</li>
        <li><strong>Sandboxed private streaming:</strong> Inline previews are served with <code>no-store, private</code> cache headers, <code>X-Content-Type-Options: nosniff</code>, and strict Content-Security-Policy sandboxing so files are never cached publicly.</li>
        <li><strong>Written review feedback:</strong> Reviewers confirm a manual credibility checklist before saving a decision. If an application is returned/rejected, reviewers must provide written notes explaining what to fix before you resubmit.</li>
        <li><strong>Preserved submission history:</strong> You can inspect every submission version and staff decision in your Instructor Application History at any time.</li>
        <li><strong>Never email credentials:</strong> Always submit initial or updated proof through the encrypted upload form in your Kody profile—never send credential documents by ordinary email.</li>
        <li><strong>Account deletion &amp; erasure:</strong> Deleting your Kody account queues your private files for permanent erasure, with audit/legal retention handled transparently under our <a href="{{ route('legal.privacy') }}">Privacy notice</a>.</li>
    </ol>

    <h2 id="review-lifecycle">6. Review timeline, qualifications badge &amp; reverification</h2>
    <ul class="guidelines-list">
        <li><strong>Keep learning while you wait:</strong> Your existing Learner access remains active while staff review your application.</li>
        <li><strong>Role approval vs. Qualifications Badge:</strong> Approving your Instructor application unlocks Module Studio, Course Builder, and Challenge Studio. A public <strong>Qualifications Badge</strong> is requested and reviewed separately from your profile so badges always represent an explicit staff check.</li>
        <li><strong>Keeping credentials current:</strong> If a credential expires or staff schedule a reverification deadline (effective at midnight UTC), you will receive an in-app notice and can upload replacement proof privately from your profile before any learner-access hold starts.</li>
    </ul>

    <div class="guidelines-cta">
        @auth
            @if(in_array(auth()->user()->account_role, [\App\Enums\Role::Learner, \App\Enums\Role::Contributor], true) || auth()->user()->hasScheduledInstructorReview())
                <a class="button button-play" href="{{ route('instructor-application.create') }}">Go to Instructor application</a>
            @elseif(auth()->user()->account_role === \App\Enums\Role::Instructor)
                <a class="button button-play" href="{{ route('creator-profile.edit') }}#qualifications-badge">Upload or manage credentials</a>
            @endif
        @else
            <a class="button button-play" href="{{ route('register', ['role' => 'educator']) }}">Register as an educator</a>
            <a class="button button-secondary" href="{{ route('login') }}">Sign in to apply</a>
        @endauth
        <a class="quiet-link" href="{{ route('legal.terms') }}">Read full Terms and conditions</a>
        <a class="quiet-link" href="{{ route('legal.privacy') }}">Read Privacy notice</a>
    </div>
</article>
@endsection
