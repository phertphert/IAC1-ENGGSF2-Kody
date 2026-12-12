@extends('layouts.learning')
@section('title')@yield('code') · Kody @endsection
@section('content')
@php
    $statusCode = trim($__env->yieldContent('code'));
    $recoveryHint = match ($statusCode) {
        '403' => 'If you switched accounts or recently changed roles, try signing in again or heading back to your dashboard.',
        '419' => 'Your form token expired while the page was idle. Refresh or return to the previous page to submit safely.',
        '429' => 'You sent several requests in a short window. Give it a few seconds and try again.',
        default => 'Let’s find a comfortable way back. Your saved progress stays with your account.',
    };
@endphp
<section class="kody-error" role="region" aria-labelledby="kody-error-heading">
    <div class="kody-error-card">
        <x-kody-art name="thinking" size="148"/>
        <p class="overline"><x-kody-art name="error" size="24"/> KODY · @yield('code')</p>
        <h1 id="kody-error-heading">@yield('message')</h1>
        <p class="kody-error-copy">{{ $recoveryHint }}</p>
        <div class="result-actions">
            <a class="button button-play" href="{{ url('/') }}">Go to Kody</a>
            <a class="button button-secondary" href="{{ url('/help') }}">Find help</a>
        </div>
    </div>
</section>
@endsection
