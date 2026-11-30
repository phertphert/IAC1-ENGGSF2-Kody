@extends('layouts.learning')
@section('title', 'Terms and conditions | Kody')
@section('content')
<article class="page-width legal-page">
    <h1>Terms and conditions</h1>
    <p class="field-hint">Version 1 December 2026 · Previous versions: <a href="{{ route('legal.terms.2026-11-30') }}">30 November 2026</a> · <a href="{{ route('legal.terms.2026-11-29') }}">29 November 2026</a> · <a href="{{ route('legal.terms.2026-11-18') }}">18 November 2026</a></p>
    <p>By creating a Kody account on <strong>kody.games</strong>, you agree to these Terms and Conditions with the Kody project team. Please read every section carefully before registering or applying for creator roles.</p>

    <nav class="legal-toc" aria-label="Table of contents">
        <h2>Table of contents</h2>
        <ol>
            <li><a href="#account-and-eligibility">1. Acceptance, eligibility, and account security</a></li>
            <li><a href="#learning-services">2. Learning services, skill tracks, and educational scope</a></li>
            <li><a href="#kodebits-and-purchases">3. Buying and spending KodeBits</a></li>
            <li><a href="#refunds-and-disputes">4. Refunds, purchase problems, and consumer remedies</a></li>
            <li><a href="#content-and-ip">5. User-generated content, ownership, and licensing</a></li>
            <li><a href="#file-uploads">6. Uploaded files, format constraints, and prohibited content</a></li>
            <li><a href="#instructor-verification">7. Instructor and Contributor verification, document access, and transparency</a></li>
            <li><a href="#reverification-and-holds">8. Ongoing credential accuracy, reverification, and learner-access holds</a></li>
            <li><a href="#instructor-earnings">9. Instructor earnings and payouts</a></li>
            <li><a href="#moderation-and-appeals">10. Moderation, account restrictions, and appeals</a></li>
            <li><a href="#privacy-providers-availability">11. Privacy, third-party providers, availability, and disclaimers</a></li>
            <li><a href="#changes-and-contact">12. Changes to these terms and contact information</a></li>
        </ol>
    </nav>

    <h2 id="account-and-eligibility">1. Acceptance, eligibility, and account security</h2>
    <p>You must use an email address you control (or a verified Google account where Google sign-in is enabled) and keep your Kody password private. Email registrations require verifying your email address before signing in; Google sign-up requires choosing a public username, setting a backup Kody password, and explicitly accepting these terms.</p>
    <p>Your username is public, while your email address and optional personal names stay private. If you are not legally able to enter this agreement on your own, involve your parent or legal guardian before registering. Kody enforces a single active account session for security; signing in from a new browser or device may prompt you to confirm taking over an existing session.</p>
    <p>You agree not to impersonate others, submit someone else's work or credentials as your own, harass other users, manipulate rewards or leaderboards, probe or disrupt the platform, bypass access controls, or access private data without authorization.</p>

    <h2 id="learning-services">2. Learning services, skill tracks, and educational scope</h2>
    <p>Kody provides interactive programming games (Tower and Arcade), structured lessons, courses, quizzes, and coding challenges. Your chosen starting skill track (Beginner, Intermediate, or Expert) is a learning preference only—you can switch tracks at any time without losing cleared floors. Progress, scores, streaks, and Expert-track completions are formative learning records and do not confer a professional certification, academic credit, or guarantee of employment.</p>

    <h2 id="kodebits-and-purchases">3. Buying and spending KodeBits</h2>
    <p>When checkout is enabled, the wallet shows the exact price in Philippine pesos (PHP) and the number of KodeBits you will receive. KodeBits are closed-loop credits for eligible content unlocks inside Kody and cannot be withdrawn as cash. Kody credits your balance only after its payment provider, Xendit, confirms settlement. Developer Mode purchases use test funds only.</p>
    <p>Review the listed KodeBit price before unlocking paid content. Confirmed top-ups and payment acknowledgments remain visible in your wallet. Select the receipt checkbox at checkout if you also want Kody to email an acknowledgment. A Kody payment acknowledgment is not a tax invoice.</p>

    <h2 id="refunds-and-disputes">4. Refunds, purchase problems, and consumer remedies</h2>
    <p>Under Kody's standard policy, you may request a top-up refund within 14 days of initiating the purchase if the entire original top-up remains unspent and unreserved. You may request a refund for unused paid content within 7 days of unlocking it; an approved content refund returns KodeBits to your wallet. All requests are manually reviewed. Contact support with your reference number for missing credits, duplicate charges, unavailable paid content, or other disputes. These policy limits do not take away any statutory rights or remedies under applicable Philippine law.</p>

    <h2 id="content-and-ip">5. User-generated content, ownership, and licensing</h2>
    <p>Submit only lessons, courses, coding challenges, and resources that you own or have permission to use, and credit third-party sources accurately where required. You retain ownership of your original authored content and grant Kody a non-exclusive license to store, review, display, stream, and deliver your content solely as needed to operate, moderate, and maintain the platform. Publishing content and obtaining Instructor or Contributor roles require staff review.</p>

    <h2 id="file-uploads">6. Uploaded files, format constraints, and prohibited content</h2>
    <p>You may upload files only within Kody's published format, dimension, and size limits: JPEG or PNG up to 2 MB (up to 6 megapixels, cropped and re-encoded to strip metadata) for profile pictures; standard unencrypted PDF, JPEG, or PNG up to {{ number_format((int) config('account.credentials.max_kilobytes', 5120) / 1024, 1) }} MB for Instructor or Contributor verification documents; and standard PDF, DOCX, or PPTX up to {{ number_format((int) config('content-media.max_kilobytes', 20480) / 1024, 0) }} MB (up to 5 attachments per module revision) for lesson resources.</p>
    <p>Encrypted, password-protected, macro-enabled, executable, corrupted, or malicious files are prohibited and rejected. Do not upload sensitive personal data unrelated to the purpose of the upload.</p>

    <h2 id="instructor-verification">7. Instructor and Contributor verification, document access, and transparency</h2>
    <p>Applicants for Instructor or Contributor access must provide truthful institution/qualification details and valid supporting proof as described in our <a href="{{ route('help.instructor-guidelines') }}">Instructor Verification Guidelines</a>. Accepted proof includes official institutional/faculty IDs, teaching appointment or employment verification letters, academic diplomas or transcripts in relevant fields, professional teaching licenses (such as PRC LPT), or verifiable industry/technical certifications. Unreadable images, expired documents without renewal proof, third-party documents, and unverified social media links are not accepted.</p>
    <p>To protect applicant privacy and ensure transparent review:</p>
    <ul>
        <li><strong>Private storage only:</strong> Supporting verification documents are stored privately outside the public web root and are never displayed on your public profile or shared with learners or other creators.</li>
        <li><strong>Restricted reviewer access:</strong> Only authorized Kody Moderators and Administrators may view or download your supporting documents, strictly to verify eligibility, evaluate an optional qualifications badge request, conduct reverification, or review an appeal. Staff cannot review their own applications.</li>
        <li><strong>Full audit logging:</strong> Every staff preview, download, approval, rejection, badge decision, and reverification schedule is recorded in Kody's audit log with actor, subject, action, and timestamp.</li>
        <li><strong>Separate qualifications badge:</strong> Approving your Instructor or Contributor role grants creator studio access only; an optional public Qualifications Badge requires an explicit separate review and never exposes the underlying files.</li>
        <li><strong>Redaction guidance:</strong> Before uploading, redact unrelated personal numbers (such as government ID numbers, tax IDs, bank details, or home street addresses) while keeping your name, issuing authority, qualification, and issue/expiry date clearly legible.</li>
    </ul>

    <h2 id="reverification-and-holds">8. Ongoing credential accuracy, reverification, and learner-access holds</h2>
    <p>Instructors must keep their verification documents and qualification details accurate and current. Notify support promptly if a credential expires, is revoked, or no longer reflects your qualifications. If proof becomes outdated or can no longer be verified, you must submit updated proof privately through your Kody profile for reverification.</p>
    <p>Staff may place learner access to published Instructor content on hold immediately or set a reverification deadline (effective at midnight UTC on the scheduled date). If updated proof is not approved before that deadline, learner access to your published content is automatically hidden until staff approves updated proof. Do not email credentials or publish them on your public profile. Content holds or withdrawals do not erase historical financial or learning records; if paid content becomes unavailable, learners may contact support to review available remedies.</p>

    <h2 id="instructor-earnings">9. Instructor earnings and payouts</h2>
    <p>Eligible Instructors may request payouts of settled sales earnings, which are tracked separately from personal KodeBit balances. The earnings page displays the applicable revenue share, settlement availability, and minimum withdrawal threshold. Refunds, chargebacks, and disputes can adjust settled balances. Payout processing depends on eligibility, staff review, and payment-provider availability.</p>

    <h2 id="moderation-and-appeals">10. Moderation, account restrictions, and appeals</h2>
    <p>Staff may suspend or restrict accounts, remove prohibited files, or withdraw published content for safety, academic integrity, legal compliance, or violations of these terms. If you believe an action was made in error, you may request a review through <a href="{{ route('contact') }}#appeals">Contact support</a> with your username and a brief explanation. Appeals are reviewed against account history and do not automatically restore access.</p>

    <h2 id="privacy-providers-availability">11. Privacy, third-party providers, availability, and disclaimers</h2>
    <p>The <a href="{{ route('legal.privacy') }}">Privacy notice</a> explains what data Kody collects, which infrastructure and service providers help operate the platform (including Render, Supabase, Mailgun, and optional Google sign-in, Xendit, and external code execution when enabled), how private files are protected, and how to exercise your privacy rights.</p>
    <p>Platform features may change, pause, or be interrupted for maintenance or pilot hosting updates. During initial pilot hosting on ephemeral local storage, uploaded files may be cleared across service redeployments until dedicated private object storage is attached; keep personal copies of any files you upload. To the extent permitted by applicable law, Kody is provided on an "as is" and "as available" basis.</p>

    <h2 id="changes-and-contact">12. Changes to these terms and contact information</h2>
    <p>We publish material changes to these terms in a new dated version and explain what changed when requesting new acceptance. We retain only the exact version and timestamp you actually accept and preserve archived versions for reference.</p>
    <p>Kody project team<br>University of Baguio, General Luna Road<br>Baguio City 2600, Philippines<br><a href="mailto:{{ config('support.email') }}">{{ config('support.email') }}</a></p>
    <p class="field-hint">This is the project's correspondence address. The University of Baguio is not the platform operator, and the address does not imply endorsement.</p>
</article>
@endsection
