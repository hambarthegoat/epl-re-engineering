{{--
    Layout of the account pages Jetstream serves outside the panels: /user/profile,
    /user/api-tokens and /teams/{team}. It carries the members' panel identity (the
    network mark, Plus Jakarta Sans, blue on slate), a way back to Home, and tabs
    between the three pages.
--}}
@php
    $user = auth()->user();
    $team = $user?->currentTeam;
    $homeUrl = route('filament.app.pages.home');
    $tabs = array_values(array_filter([
        ['label' => __('Profile'), 'url' => route('profile.show'), 'active' => request()->routeIs('profile.show')],
        Route::has('api-tokens.index')
            ? ['label' => __('API tokens'), 'url' => route('api-tokens.index'), 'active' => request()->routeIs('api-tokens.index')]
            : null,
        $team !== null && Route::has('teams.show')
            ? ['label' => __('Team settings'), 'url' => route('teams.show', $team), 'active' => request()->routeIs('teams.show', 'teams.create')]
            : null,
    ]));
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name') }}</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link rel="stylesheet" href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700&display=swap">
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif

    @include('partials.brand-styles')

    <style>
        /* Plus Jakarta Sans, as on /app, with the same widened word space (its own is about 0.17em). */
        body { --font-sans: 'Plus Jakarta Sans', ui-sans-serif, system-ui, -apple-system, 'Segoe UI', sans-serif; word-spacing: 0.07em; }
    </style>

    @livewireStyles
</head>
<body class="min-h-screen bg-slate-50 bg-linear-to-b from-blue-100/70 to-transparent to-[26rem] bg-no-repeat font-sans text-slate-900 antialiased dark:bg-slate-950 dark:from-blue-950/40 dark:text-slate-100">
    <header class="sticky top-0 z-30 border-b border-slate-200/80 bg-white/90 backdrop-blur-lg dark:border-white/10 dark:bg-slate-900/85">
        <div class="mx-auto flex h-16 max-w-7xl items-center gap-3 px-4 sm:px-6 lg:px-8">
            <a href="{{ $homeUrl }}" class="flex items-center gap-2.5" aria-label="{{ config('app.name') }}">
                <svg class="size-8 shrink-0" viewBox="0 0 32 32" fill="none" aria-hidden="true">
                    <rect width="32" height="32" rx="9" fill="#2563eb" />
                    <path d="M10.5 12.5h11M10.5 12.5 16 21.5M21.5 12.5 16 21.5" stroke="#bfdbfe" stroke-width="1.8" stroke-linecap="round" />
                    <circle cx="10.5" cy="12.5" r="3" fill="#fff" />
                    <circle cx="21.5" cy="12.5" r="3" fill="#fff" />
                    <circle cx="16" cy="21.5" r="3" fill="#fff" />
                </svg>
                <span class="hidden text-lg font-bold tracking-tight whitespace-nowrap sm:inline">{{ config('app.name') }}</span>
            </a>

            <div class="ms-auto flex items-center gap-2 sm:gap-3">
                <a href="{{ $homeUrl }}" class="rounded-full px-3 py-1.5 text-sm font-semibold whitespace-nowrap text-slate-600 transition hover:bg-blue-50 hover:text-blue-700 dark:text-slate-300 dark:hover:bg-white/5">
                    &larr; {{ __('Back to Home') }}
                </a>
                @if ($user !== null)
                    <span class="hidden text-sm text-slate-500 md:inline dark:text-slate-400">{{ $user->name }}</span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="rounded-full px-3 py-1.5 text-sm font-semibold whitespace-nowrap text-slate-600 transition hover:bg-blue-50 hover:text-blue-700 dark:text-slate-300 dark:hover:bg-white/5">
                            {{ __('Sign out') }}
                        </button>
                    </form>
                @endif
            </div>
        </div>

        @if (count($tabs) > 1)
            <nav class="mx-auto flex max-w-7xl gap-1 overflow-x-auto px-4 pb-3 sm:px-6 lg:px-8" aria-label="{{ __('Account') }}">
                @foreach ($tabs as $tab)
                    <a href="{{ $tab['url'] }}" @class([
                        'rounded-full px-3.5 py-1.5 text-sm font-semibold whitespace-nowrap transition',
                        'bg-blue-600 text-white shadow-sm shadow-blue-600/30' => $tab['active'],
                        'text-slate-600 hover:bg-blue-50 hover:text-blue-700 dark:text-slate-300 dark:hover:bg-white/5' => ! $tab['active'],
                    ]) @if ($tab['active']) aria-current="page" @endif>{{ $tab['label'] }}</a>
                @endforeach
            </nav>
        @endif
    </header>

    @isset($header)
        <div class="mx-auto max-w-7xl px-4 pt-8 sm:px-6 lg:px-8 [&_h2]:text-2xl [&_h2]:font-bold [&_h2]:tracking-tight [&_h2]:text-slate-950 dark:[&_h2]:text-white">
            {{ $header }}
        </div>
    @endisset

    <main>
        {{ $slot }}
    </main>

    @stack('modals')

    @livewireScripts
</body>
</html>
