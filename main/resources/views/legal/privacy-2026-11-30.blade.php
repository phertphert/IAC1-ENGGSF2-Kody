@extends('layouts.learning')
@section('title', 'Privacy notice | Kody')
@section('content')
<article class="page-width legal-page">
    <h1>Privacy notice</h1>
    <p class="field-hint">Updated 30 November 2026 · Previous versions: <a href="{{ route('legal.privacy.2026-11-29') }}">29 November 2026</a> · <a href="{{ route('legal.privacy.2026-11-18') }}">18 November 2026</a></p>
    <p>The Kody project team uses your information to run your account on <strong>kody.games</strong>, deliver learning activities, review applications, process transactions and keep the platform safe.</p>

    <h2>Account, onboarding and public profile</h2>
    <p>When you register, we collect your username, email address, password hash and the exact version and timestamp of the terms you accept. During onboarding, we also store the coding skill track you select (Beginner, Intermediate or Expert) so the Tower opens on your preferred track. We keep security records, learning progress, submitted solutions and reactions. Others may see your username, published content, eligible leaderboard results and creator or role details you choose to publish. Your account email, optional personal names, coding track preference and uploaded verification files are not public profile fields.</p>

    <h2>Private verification documents and uploaded files</h2>
    <p>Instructor and contributor applications can include institution and qualification details, supporting documents and review history. Submit only the proof requested and avoid including unrelated personal information. Profile pictures are cropped and re-encoded to remove image metadata before private storage. We store supporting verification files and lesson attachments privately; authorized reviewers may access verification documents to check eligibility, document a decision or review updated proof. Your public role or qualifications badge reflects the review decision and never exposes the underlying documents.</p>
    <p>We may retain previous submissions, decisions and access records where needed for review, appeals, safety or a legal obligation. Contact support for a private way to submit an update. Do not send verification documents, passwords or payment details in your first email.</p>

    <h2>Infrastructure and service providers</h2>
    <p>We use trusted third-party infrastructure providers to operate Kody:</p>
    <ul>
        <li><strong>Render:</strong> hosts the Kody web application and background delivery processes over HTTPS. During the initial pilot phase, private uploaded files stored on local service storage may be cleared across service redeployments until dedicated private object storage is enabled.</li>
        <li><strong>Supabase:</strong> hosts Kody's encrypted PostgreSQL database for accounts, sessions, curriculum, progress and audit logs.</li>
        <li><strong>Mailgun:</strong> delivers account verification codes and links, password recovery messages, enforcement/review notices and optional purchase acknowledgments from our authenticated domain.</li>
    </ul>
    <p>We keep transaction references, amounts, credit activity, receipt preferences and refund records for support, reconciliation and disputes. If you request a creator payout, we also use the recipient and payout details needed to process and track it. Authorized financial staff can access the records needed for their duties.</p>
    <p>When checkout is enabled, Xendit processes the payment information you enter on its checkout page and sends Kody a transaction reference and status; Kody does not collect card details through that page. When external code evaluation is enabled, the execution provider receives submitted code and the test data needed to evaluate it—do not put personal information or credentials in submitted code. If you use Google sign-in where offered, Google supplies the account identity needed to sign you in. Embedded lesson videos may contact their provider.</p>

    <h2>Browser, protection and retention</h2>
    <p>Secure, HTTP-only session cookies keep you signed in. Local browser settings remember your theme, guides and guest practice. Access controls, TLS encryption and private storage restrict access to sensitive records.</p>
    <p>We keep information while needed for these purposes. Account deletion removes or anonymizes eligible data and queues private files for removal. Necessary transaction, shared learning and audit records may remain for obligations, disputes or security. Backup copies are handled separately.</p>

    <h2>Your choices and contact</h2>
    <p>Use account settings to update your details, remove your profile picture or request account deletion. For access, correction, objection, deletion or other privacy requests, email <a href="mailto:{{ config('support.email') }}">{{ config('support.email') }}</a>. We may verify your identity before acting or releasing private records. You may also raise a privacy complaint with the Philippine National Privacy Commission.</p>
    <p>Kody project team, University of Baguio, General Luna Road, Baguio City 2600, Philippines (correspondence address).</p>
    <p><a href="{{ route('legal.terms.2026-11-30') }}">Terms and conditions</a></p>
</article>
@endsection
