{{-- Apply validated theme, rail, and first-open startup state before painting; unavailable storage falls back safely. --}}
@php
    $kodyHeadTransition = $kodyTransition ?? session('kody_transition');
    $hasKodyHeadTransition = is_string($kodyHeadTransition) && in_array($kodyHeadTransition, ['boot', 'register', 'google-register', 'login', 'google-login', 'google-link', 'email-verified', 'logout'], true);
@endphp
<script>
    (() => {
        let preference;
        try { preference = localStorage.getItem('kody-theme'); } catch {}
        try { document.documentElement.dataset.rail = localStorage.getItem('kody-rail') === 'expanded' ? 'expanded' : 'collapsed'; } catch { document.documentElement.dataset.rail = 'collapsed'; }
        document.documentElement.dataset.theme = preference === 'light' || preference === 'dark'
            ? preference : (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
        let booted = false;
        try { booted = sessionStorage.getItem('kody-booted') === '1'; } catch {}
        if (!booted || @json($hasKodyHeadTransition)) {
            document.documentElement.dataset.kodyBoot = 'loading';
            window.__kodyBootStart = Date.now();
        }
    })();
</script>
<style>
    html[data-kody-boot="loading"] .kody-splash { display: flex !important; opacity: 1; visibility: visible; }
    html[data-kody-boot="loading"] { background: #f6f9fc; }
    html[data-theme="dark"][data-kody-boot="loading"] { background: #08111f; }
</style>
<noscript><style>.kody-splash { display: none !important; }</style></noscript>
