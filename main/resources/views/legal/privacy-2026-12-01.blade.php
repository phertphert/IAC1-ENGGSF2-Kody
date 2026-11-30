@extends('layouts.learning')
@section('title', 'Privacy notice | Kody')
@section('content')
<article class="page-width legal-page">
    <h1>Privacy notice</h1>
    <p class="field-hint">Updated 1 December 2026 · Previous versions: <a href="{{ route('legal.privacy.2026-11-30') }}">30 November 2026</a> · <a href="{{ route('legal.privacy.2026-11-29') }}">29 November 2026</a> · <a href="{{ route('legal.privacy.2026-11-18') }}">18 November 2026</a></p>
    <p>The Kody project team uses your information to run your account on <strong>kody.games</strong>, deliver learning activities, review Instructor and Contributor applications transparently, process transactions, and keep the platform safe.</p>

    <nav class="legal-toc" aria-label="Table of contents">
        <h2>Table of contents</h2>
        <ol>
            <li><a href="#privacy-account">1. Account, onboarding, and public profile</a></li>
            <li><a href="#privacy-credentials">2. Private verification documents, access controls, and audit logs</a></li>
            <li><a href="#privacy-providers">3. Infrastructure and third-party service providers</a></li>
            <li><a href="#privacy-security-retention">4. Browser storage, protection, and retention</a></li>
            <li><a href="#privacy-rights-contact">5. Your privacy choices and contact</a></li>
        </ol>
    </nav>

    <h2 id="privacy-account">1. Account, onboarding, and public profile</h2>
    <p>When you register, we collect your username, email address, password hash, and the exact version and timestamp of the terms you accept. If you register or connect with Google sign-in, we store a cryptographic hash of your Google account identifier—we do not store Google OAuth access or refresh tokens. During onboarding, we store the coding skill track you select (Beginner, Intermediate, or Expert) so the Tower opens on your preferred track. We keep security records, learning progress, submitted solutions, and reactions. Others may see your username, published content, eligible leaderboard results, and creator details you choose to publish. Your email address, optional personal names, coding track preference, and uploaded verification files are never public profile fields.</p>

    <h2 id="privacy-credentials">2. Private verification documents, access controls, and audit logs</h2>
    <p>Instructor and Contributor applications include institution and qualification details, supporting proof documents, and review history. Follow our <a href="{{ route('help.instructor-guidelines') }}">Instructor Verification Guidelines</a> and submit only the proof requested, redacting unrelated sensitive identifiers (such as government ID or bank numbers) before uploading. Profile pictures are cropped and re-encoded to remove EXIF metadata before private storage.</p>
    <p>Supporting verification files are stored privately outside the public web root. Only authorized Moderators and Administrators may preview or download them to verify eligibility, evaluate an optional qualifications badge, conduct reverification, or handle an appeal. Every view, download, and review decision is recorded in our audit log. Your public role or qualifications badge reflects the review outcome and never exposes your uploaded files. We may retain prior submissions, decisions, and access records where required for appeals, safety, or legal obligations. Do not send verification documents, passwords, or payment details by email.</p>

    <h2 id="privacy-providers">3. Infrastructure and third-party service providers</h2>
    <p>We use trusted infrastructure and service providers to operate Kody:</p>
    <ul>
        <li><strong>Render:</strong> hosts the Kody web application and background delivery processes over HTTPS. During the initial pilot phase, private uploaded files on local service storage may be cleared across redeployments until dedicated private object storage is attached.</li>
        <li><strong>Supabase:</strong> hosts Kody's encrypted PostgreSQL database for accounts, sessions, curriculum, progress, and audit logs.</li>
        <li><strong>Mailgun:</strong> delivers account verification codes and links, password recovery messages, enforcement/review notices, and optional purchase acknowledgments from our authenticated domain.</li>
        <li><strong>Google OAuth (when enabled):</strong> verifies your Google account identity (`openid` and `email` scopes only) when you choose to sign up, sign in, or link Google from your profile.</li>
    </ul>
    <p>When checkout is enabled, Xendit processes payment details on its checkout page and returns transaction references and statuses to Kody; Kody does not collect card details. When external code evaluation is enabled, the execution provider receives submitted code and test inputs—do not include personal information or credentials in submitted code. Embedded lesson videos may contact their video host.</p>

    <h2 id="privacy-security-retention">4. Browser storage, protection, and retention</h2>
    <p>Secure, HTTP-only session cookies keep you signed in. Local browser settings remember your theme, guides, and guest practice. Access controls, TLS encryption, audit logging, and private storage restrict access to sensitive records.</p>
    <p>We keep information while needed for these purposes. Account deletion removes or anonymizes eligible data and queues private files for removal. Necessary transaction, shared learning, and audit records may remain for legal obligations, disputes, or security. Backup copies are handled separately.</p>

    <h2 id="privacy-rights-contact">5. Your privacy choices and contact</h2>
    <p>Use account settings to update your details, manage Google sign-in, remove your profile picture, or request account deletion. For access, correction, objection, deletion, or other privacy requests, email <a href="mailto:{{ config('support.email') }}">{{ config('support.email') }}</a>. We may verify your identity before acting or releasing private records. You may also raise a privacy complaint with the Philippine National Privacy Commission.</p>
    <p>Kody project team, University of Baguio, General Luna Road, Baguio City 2600, Philippines (correspondence address).</p>
    <p><a href="{{ route('legal.terms') }}">Terms and conditions</a> · <a href="{{ route('help.instructor-guidelines') }}">Instructor Verification Guidelines</a></p>
</article>
@endsection
