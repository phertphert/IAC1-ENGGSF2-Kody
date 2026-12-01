@extends('layouts.account')
@section('title', 'Finish creating your account — Kody')
@section('shell-class', 'account-shell-auth')
@section('content')
<header class="auth-header">
    <div class="auth-emblem" aria-hidden="true"><x-kody-art size="64"/></div>
    <p class="overline">GOOGLE SIGN-UP</p>
    <h1>Finish creating your account</h1>
    <p class="intro">Google verified <strong>{{ $googleEmail }}</strong>. Choose your public username and a backup Kody password to finish.</p>
</header>
@include('layouts.form-errors')
<form action="{{ route('google.register.store') }}" method="post" class="account-form" data-kody-transition-form="google-register">
    @csrf
    <div class="auth-field">
        <label for="google-username">Username (required)</label>
        <input id="google-username" name="username" value="{{ old('username', $suggestedUsername) }}" autocomplete="username" minlength="6" maxlength="30" aria-describedby="google-username-help" required placeholder="Choose a unique username">
        <small id="google-username-help">6–30 characters and case-sensitive. Your email stays private.</small>
    </div>
    <x-password-field name="password" label="Backup Kody password (required)" :minlength="12" hint="12–32 characters, including uppercase, lowercase, a number and a symbol. Lets you manage account security or sign in if you unlink Google." />
    <x-password-field name="password_confirmation" label="Confirm password (required)" :minlength="12"/>
    <input type="hidden" name="terms_version" value="{{ \App\Support\RegistrationTerms::VERSION }}">
    <label class="checkbox-row terms-agreement" for="terms_accepted"><input id="terms_accepted" type="checkbox" name="terms_accepted" value="1" required> <span>I agree to the <a href="{{ route('legal.terms') }}">Terms and conditions</a>.</span></label>
    <p class="form-note">Read how we use your information in the <a href="{{ route('legal.privacy') }}">Privacy notice</a>.</p>
    <button type="submit" class="button google-oauth-button"><x-google-mark /><span>Create account with Google</span></button>
</form>
<p class="secondary-link auth-links">
    <a href="{{ route('register') }}">Use a different email instead</a>
    <a href="{{ route('login') }}">Already have an account? Sign in</a>
</p>
@endsection
