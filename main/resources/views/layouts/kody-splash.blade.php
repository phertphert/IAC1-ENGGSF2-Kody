@php
    $allowedTransitions = [
        'boot' => [
            'eyebrow' => 'WELCOME TO KODY',
            'title' => 'Starting up Kody…',
            'subtitle' => 'A little play. A lot of possibility.',
            'art' => 'mascot',
        ],
        'register' => [
            'eyebrow' => 'ACCOUNT CREATED',
            'title' => 'Welcome to Kody!',
            'subtitle' => 'Preparing your email verification…',
            'art' => 'celebration',
        ],
        'google-register' => [
            'eyebrow' => 'GOOGLE SIGN-UP COMPLETE',
            'title' => 'Welcome aboard!',
            'subtitle' => 'Setting up your Kody workspace…',
            'art' => 'celebration',
        ],
        'login' => [
            'eyebrow' => 'WELCOME BACK',
            'title' => 'Signing you in…',
            'subtitle' => 'Loading your progress and workspace…',
            'art' => 'mascot',
        ],
        'google-login' => [
            'eyebrow' => 'SIGNED IN WITH GOOGLE',
            'title' => 'Welcome back!',
            'subtitle' => 'Loading your Kody workspace…',
            'art' => 'mascot',
        ],
        'google-link' => [
            'eyebrow' => 'GOOGLE LINKED',
            'title' => 'Google account connected!',
            'subtitle' => 'Sign in again to continue securely…',
            'art' => 'celebration',
        ],
        'email-verified' => [
            'eyebrow' => 'EMAIL VERIFIED',
            'title' => 'You’re all set!',
            'subtitle' => 'Activating your Kody account…',
            'art' => 'celebration',
        ],
        'logout' => [
            'eyebrow' => 'SIGNED OUT',
            'title' => 'See you next time!',
            'subtitle' => 'Returning to Kody sign-in…',
            'art' => 'mascot',
        ],
    ];
    $rawTransition = $kodyTransition ?? session('kody_transition');
    $activeTransition = is_string($rawTransition) && array_key_exists($rawTransition, $allowedTransitions)
        ? $rawTransition
        : null;
    $splashCopy = $allowedTransitions[$activeTransition ?? 'boot'];
    $splashAsset = asset(config('branding.assets.'.$splashCopy['art'], config('branding.assets.mascot')));
@endphp
<div
    class="kody-splash"
    data-kody-splash
    data-kody-transition="{{ $activeTransition ?? '' }}"
    data-mascot-src="{{ asset(config('branding.assets.mascot')) }}"
    data-celebration-src="{{ asset(config('branding.assets.celebration')) }}"
    role="status"
    aria-live="polite"
    aria-label="{{ $splashCopy['title'] }}"
    hidden
>
    <div class="kody-splash-card">
        <div class="kody-splash-art-wrap" aria-hidden="true">
            <img
                class="kody-art kody-splash-art"
                data-splash-art
                src="{{ $splashAsset }}"
                width="108"
                height="108"
                alt=""
                loading="eager"
                fetchpriority="high"
                decoding="async"
            >
        </div>
        <p class="overline kody-splash-eyebrow" data-splash-eyebrow>{{ $splashCopy['eyebrow'] }}</p>
        <h2 class="kody-splash-title" data-splash-title>{{ $splashCopy['title'] }}</h2>
        <p class="kody-splash-subtitle" data-splash-subtitle>{{ $splashCopy['subtitle'] }}</p>
        <div class="kody-splash-bar" aria-hidden="true"><span></span></div>
        <span class="loading-dots" aria-hidden="true"><i></i><i></i><i></i></span>
    </div>
</div>
