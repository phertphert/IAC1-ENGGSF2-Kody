@extends('layouts.learning')
@section('title', 'Terms and conditions | Kody')
@section('content')
<article class="page-width legal-page">
    <h1>Terms and conditions</h1>
    <p class="field-hint">Version 30 November 2026 · Previous versions: <a href="{{ route('legal.terms.2026-11-29') }}">29 November 2026</a> · <a href="{{ route('legal.terms.2026-11-18') }}">18 November 2026</a></p>
    <p>By creating a Kody account on <strong>kody.games</strong>, you agree to these terms with the Kody project team.</p>

    <h2>Your account and learning</h2>
    <p>Use an email address you control and keep your password private. You must verify your email address before signing in. Your username is public, while your email address and optional personal names stay private. If you cannot enter this agreement yourself, involve your parent or guardian before registering. Do not impersonate others, submit someone else's work as your own, harass others, misuse rewards, disrupt the platform or access private information without permission.</p>
    <p>Kody provides interactive programming games, lessons, courses and assessments. Your chosen starting skill track is a learning preference only—you can switch tracks at any time—and platform progress does not confer a professional qualification or guarantee employment.</p>

    <h2>Buying and spending KodeBits</h2>
    <p>When checkout is available, the wallet shows the price in Philippine pesos and how many KodeBits you will receive. KodeBits are credits for eligible purchases within Kody. You cannot withdraw your wallet balance as cash. Kody credits the balance once its payment provider, Xendit, confirms payment. Developer Mode purchases use test funds.</p>
    <p>Check the listed KodeBit price before unlocking paid content. You can find confirmed top-ups and their payment acknowledgments in your wallet. Select the receipt checkbox at checkout if you also want Kody to email the acknowledgment. The acknowledgment is not a tax invoice.</p>

    <h2>Refunds and purchase problems</h2>
    <p>Under Kody's standard policy, request a top-up refund within 14 days of initiating the purchase if the entire original top-up remains unspent and unreserved. Request a refund for unused paid content within 7 days of unlocking it; an approved content refund returns KodeBits to your wallet. Requests are reviewed. Contact support with your reference number for missing credits, duplicate charges, unavailable paid content or other disputes. These policy limits do not take away remedies required by applicable law.</p>

    <h2>Uploaded files, publishing and instructor verification</h2>
    <p>Upload only files you own or have permission to share, and keep files within Kody's published format and size limits (JPEG or PNG for profile pictures; PDF, JPEG or PNG for private credential documents; standard PDF, DOCX or PPTX for lesson attachments). Do not upload malicious, encrypted, macro-enabled or executable files.</p>
    <p>You keep ownership of lessons, courses and challenges you author and allow Kody to store, review, display and deliver your work to operate the platform. Publication and teaching roles require staff review.</p>
    <p>Instructors must keep their verification documents and qualification details accurate and current. Tell support if a document expires, is revoked or no longer reflects your qualifications. If your proof is out of date or can no longer be verified, you must provide current proof for reverification. Staff can place learner access on hold immediately or set a deadline. If proof has not been approved by that deadline, learner access to your published content is automatically hidden until approval. Open your Kody profile to submit updated documents privately or check review status. Do not email credentials or publish them on your profile.</p>
    <p>If paid content becomes unavailable, contact support so we can review your purchase and available remedies. Content withdrawal does not erase financial or learning records. Restoring publication is subject to the outcome of verification and any separate moderation restrictions.</p>

    <h2>Instructor earnings</h2>
    <p>Eligible instructors can request a payout of settled sales earnings, which are separate from their personal KodeBit balance. The earnings page shows the applicable share, when earnings become available, and the minimum withdrawal amount. Refunds and disputes can affect settlement. Payouts depend on eligibility, review and provider availability.</p>

    <h2>Moderation, privacy and changes</h2>
    <p>Staff may restrict accounts or withdraw content for safety or rule violations. You can ask for a review through support. The <a href="{{ route('legal.privacy.2026-11-30') }}">Privacy notice</a> explains what we collect, which service providers help run Kody, and how to exercise your privacy rights.</p>
    <p>Features can change or be interrupted, including during pilot hosting maintenance. We publish material changes to these terms in a new dated version and will explain them when requesting new acceptance. We record only the version you actually accept.</p>

    <h2>Contact</h2>
    <p>Kody project team<br>University of Baguio, General Luna Road<br>Baguio City 2600, Philippines<br><a href="mailto:{{ config('support.email') }}">{{ config('support.email') }}</a></p>
    <p class="field-hint">This is the project's correspondence address. The University of Baguio is not the platform operator, and the address does not imply endorsement.</p>
</article>
@endsection
