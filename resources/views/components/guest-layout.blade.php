<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'Boilerplate Laravel') }}</title>

    @fonts
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif

    @include('partials.brand-styles')

    <style>
        body {
            margin: 0; font-family: var(--font-sans); color: var(--ink); background: var(--canvas);
            -webkit-font-smoothing: antialiased; font-size: .9375rem;
        }

        /* centered auth stage with a soft blue glow */
        .cs-auth {
            min-height: 100vh; min-height: 100svh;
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            padding: clamp(1.25rem, 5vw, 2.5rem); position: relative; overflow: hidden;
        }
        .cs-auth::before {
            content: ""; position: absolute; inset: 0; z-index: 0; pointer-events: none;
            background:
                radial-gradient(60% 55% at 50% -10%, color-mix(in oklab, var(--brand-primary) 16%, transparent), transparent 70%);
        }
        .cs-auth > * { position: relative; z-index: 1; }

        .cs-logo { display: inline-flex; margin-bottom: 1.4rem; }
        .cs-logo svg { width: 44px; height: 44px; }

        .cs-card {
            width: 100%; max-width: 27rem;
            background: var(--surface); border: 1px solid var(--border);
            border-radius: var(--r-lg); box-shadow: var(--shadow-lg);
            padding: clamp(1.5rem, 4vw, 2.25rem);
        }

        .cs-home { margin-top: 1.5rem; font-size: .8125rem; color: var(--ink-muted); }
        .cs-home a { color: var(--ink-muted); text-decoration: none; }
        .cs-home a:hover { color: var(--brand-emphasis); }

        /* brand links inside the card (forgot / already registered / terms) */
        .cs-card a { color: var(--brand-emphasis); }
        .cs-card a:hover { color: var(--brand-deep); }
    </style>
</head>
<body>
    <div class="cs-auth">
        {{ $slot }}
    </div>
    @stack('modals')
</body>
</html>
