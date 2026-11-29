@extends('layouts.learning')
@section('title', 'Privacy notice | Kody')
@section('content')
<article class="page-width legal-page">
    <h1>Privacy notice</h1>
    <p class="field-hint">Updated 29 November 2026 · <a href="{{ route('legal.privacy.2026-11-18') }}">Previous version</a></p>
    <p>The Kody project team uses your information to run your account, deliver learning activities, review applications, process transactions and keep the platform safe.</p>

    <h2>Account and public profile</h2>
    <p>We keep account details, a password hash, terms acceptance, security records, learning progress, submitted solutions and reactions. Others may see your username, published content, eligible leaderboard results and creator or role details you choose to publish. Your account email and uploaded verification files are not public profile fields.</p>

    <h2>Private verification documents</h2>
    <p>Instructor and contributor applications can include institution and qualification details, supporting documents and review history. Submit only the proof requested and avoid including unrelated personal information. We store supporting files privately. Authorized reviewers may access them to check eligibility, document a decision or review updated proof. Your public role or badge may reflect the decision; it does not expose the documents.</p>
    <p>We may retain previous submissions, decisions and access records where needed for review, appeals, safety or a legal obligation. Contact support for a private way to submit an update. Do not send verification documents, passwords or payment details in your first email.</p>

    <h2>Purchases and service providers</h2>
    <p>We keep transaction references, amounts, credit activity, receipt preferences and refund records for support, reconciliation and disputes. If you request a creator payout, we also use the recipient and payout details needed to process and track it. Authorized financial staff can access the records needed for their duties.</p>
    <p>When checkout is enabled, Xendit processes the payment information you enter on its checkout page and sends Kody a transaction reference and status. Kody does not collect card details through that page. When Mailgun delivery is enabled, it processes recipient addresses and the contents of account messages and any receipt email you request.</p>
    <p>When external code evaluation is enabled, the execution provider receives submitted code and the test data needed to evaluate it. Do not put personal information or credentials in submitted code. If you use Google sign-in where offered, Google supplies the account identity needed to sign you in. Embedded media may contact its provider.</p>

    <h2>Browser, protection and retention</h2>
    <p>Session cookies keep you signed in. Local browser settings remember your theme, guides and guest practice. Access controls and private storage restrict access to sensitive records.</p>
    <p>We keep information while needed for these purposes. Account deletion removes or anonymizes eligible data. Necessary transaction, shared learning and audit records may remain for obligations, disputes or security. Backup copies are handled separately.</p>

    <h2>Your choices and contact</h2>
    <p>Use account settings to update your details or request deletion. For access, correction, objection, deletion or other privacy requests, email <a href="mailto:kody.support@gmail.com">kody.support@gmail.com</a>. We may verify your identity before acting or releasing private records. You may also raise a privacy complaint with the Philippine National Privacy Commission.</p>
    <p>Kody project team, University of Baguio, General Luna Road, Baguio City 2600, Philippines (correspondence address).</p>
    <p><a href="{{ route('legal.terms.2026-11-29') }}">Terms and conditions</a></p>
</article>
@endsection
