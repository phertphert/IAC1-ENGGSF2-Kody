<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    @include('layouts.favicon')
    <title>A little pause · Kody</title>
    <style>
        :root {
            --page: #f6f4ee; --surface: #ffffff; --text: #172235; --muted: #4b596d;
            --border: #cfc8ba; --edge: #d8d1c4; --accent: #1f5bd4; --accent-edge: #123680;
            --accent-soft: #e6efff; --accent-text: #1743a0;
        }
        @media (prefers-color-scheme: dark) {
            :root {
                --page: #0f1621; --surface: #172131; --text: #eef1f7; --muted: #b0bfd4;
                --border: #364761; --edge: #090e16; --accent: #2f68d6; --accent-edge: #1c4494;
                --accent-soft: #1f3557; --accent-text: #a9c8ff;
            }
        }
        * { box-sizing: border-box; }
        body {
            margin: 0; min-height: 100dvh; display: grid; place-items: center; padding: 24px;
            background-color: var(--page);
            background-image: radial-gradient(color-mix(in srgb, var(--border) 60%, transparent) 1.25px, transparent 1.25px);
            background-size: 22px 22px;
            color: var(--text); font: 16px/1.6 system-ui, -apple-system, sans-serif;
        }
        main {
            width: min(100%, 540px); padding: 36px 28px; text-align: center;
            background: var(--surface); border: 1.5px solid var(--border);
            border-radius: 20px; box-shadow: 0 5px 0 var(--edge);
        }
        img { width: 132px; height: 148px; object-fit: contain; display: block; margin: 0 auto 12px; }
        .badge {
            display: inline-block; margin: 0 0 10px; padding: 4px 12px; border-radius: 999px;
            background: var(--accent-soft); color: var(--accent-text);
            font-size: 12px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase;
        }
        h1 { margin: 0 0 10px; font-size: 28px; line-height: 1.25; }
        p { margin: 0 0 22px; color: var(--muted); }
        .actions { display: flex; flex-wrap: wrap; justify-content: center; gap: 12px; }
        a, button {
            display: inline-flex; align-items: center; justify-content: center; min-height: 44px;
            padding: 10px 22px; border-radius: 14px; font: 700 15px/1.3 system-ui, sans-serif;
            text-decoration: none; cursor: pointer;
        }
        a { background: var(--accent); color: #fff; border: 1.5px solid var(--accent-edge); box-shadow: 0 3px 0 var(--accent-edge); }
        button { background: var(--surface); color: var(--text); border: 1.5px solid var(--border); box-shadow: 0 2px 0 var(--edge); }
        a:focus-visible, button:focus-visible { outline: 3px solid var(--accent); outline-offset: 3px; }
    </style>
</head>
<body>
    <main role="region" aria-labelledby="error-500-title">
        <img src="{{ asset(config('branding.assets.mascot')) }}" alt="">
        <p class="badge">KODY · {{ $code ?? 500 }}</p>
        <h1 id="error-500-title">A little pause in the adventure.</h1>
        <p>{{ ($code ?? 500) === 503 ? 'Kody is briefly undergoing maintenance. Your progress is safe—please check back shortly.' : 'We couldn’t open this page right now. Your saved progress is safe—please try again in a moment.' }}</p>
        <div class="actions">
            <a href="{{ url('/') }}">Back to Kody</a>
            <button type="button" onclick="window.location.reload()">Try again</button>
        </div>
    </main>
</body>
</html>
