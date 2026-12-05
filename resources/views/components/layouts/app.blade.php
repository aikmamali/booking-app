<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#2350C1">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" type="image/png" sizes="32x32" href="/icons/favicon-32.png">
    <link rel="icon" type="image/png" sizes="192x192" href="/icons/icon-192.png">
    <link rel="apple-touch-icon" href="/icons/apple-touch-icon.png">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <title>{{ isset($title) ? $title.' · ' : '' }}{{ __('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link rel="stylesheet" href="https://fonts.bunny.net/css?family=manrope:400,500,600,700,800&display=swap">
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
@php
    $tabs = [
        ['app.home', 'app.nav.home', 'home'],
        ['app.book', 'booking.book.nav', 'plus-circle'],
        ['app.bookings', 'booking.mine.nav', 'calendar'],
        ['app.membership', 'membership.mine.nav', 'ticket'],
        ['app.card', 'identity.card.nav', 'qr'],
    ];
    $isCurrent = fn (string $route): bool => request()->routeIs($route, $route.'.*') && ! ($route === 'app.home' && ! request()->routeIs('app.home'));
@endphp
<body class="min-h-dvh font-sans antialiased">
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:rounded-lg focus:bg-white focus:px-3 focus:py-2">{{ __('app.skip_to_content') }}</a>

    <header class="sticky top-0 z-30 border-b border-slate-200/70 bg-white/85 backdrop-blur supports-[backdrop-filter]:bg-white/70">
        <div class="mx-auto flex h-16 max-w-5xl items-center justify-between gap-4 px-4">
            <a href="{{ auth()->check() ? route('app.home') : route('app.login') }}" class="flex shrink-0 items-center" aria-label="{{ __('app.name') }}">
                <img src="/images/logo.svg" alt="{{ __('app.name') }}" class="h-10 w-auto" width="53" height="40">
            </a>

            @auth
                <nav class="hidden items-center gap-1 md:flex" aria-label="{{ __('app.nav.label') }}">
                    @foreach ($tabs as [$route, $label, $icon])
                        <a href="{{ route($route) }}" @if ($isCurrent($route)) aria-current="page" @endif
                            @class(['flex items-center gap-2 rounded-xl px-3 py-2 text-sm font-semibold transition',
                                'bg-brand-50 text-brand-700' => $isCurrent($route),
                                'text-slate-600 hover:bg-slate-100 hover:text-ink' => ! $isCurrent($route)])>
                            <x-svg-icon :name="$icon" class="size-5" />{{ __($label) }}
                        </a>
                    @endforeach
                </nav>
                <div class="flex items-center gap-2">
                    <a href="{{ route('app.profile') }}" class="btn-icon" aria-label="{{ __('identity.profile.nav') }}" @if (request()->routeIs('app.profile')) aria-current="page" @endif>
                        <x-svg-icon name="user-circle" class="size-6" />
                    </a>
                    <form method="POST" action="{{ route('app.logout') }}">
                        @csrf
                        <button type="submit" class="btn-icon" aria-label="{{ __('identity.logout') }}" title="{{ __('identity.logout') }}">
                            <x-svg-icon name="logout" class="size-5" />
                        </button>
                    </form>
                </div>
            @else
                <div class="flex items-center gap-2 text-sm">
                    <a href="{{ route('app.login') }}" class="btn-ghost">{{ __('identity.login.title') }}</a>
                    <a href="{{ route('app.register') }}" class="btn-primary">{{ __('identity.register.title') }}</a>
                </div>
            @endauth
        </div>
    </header>

    <main id="main" @class(['mx-auto max-w-5xl px-4 pt-6', 'pb-28 md:pb-10' => auth()->check(), 'pb-10' => ! auth()->check()])>
        {{ $slot }}
    </main>

    <footer @class(['mx-auto max-w-5xl px-4 text-xs text-slate-500', 'pb-28 md:pb-8' => auth()->check(), 'pb-8' => ! auth()->check()])>
        <p class="font-semibold text-brand-600">{{ __('app.tagline') }}</p>
        <p class="mt-1">
            <a href="{{ route('app.terms') }}" class="underline-offset-4 hover:underline">{{ __('identity.legal.terms') }}</a>
            ·
            <a href="{{ route('app.privacy') }}" class="underline-offset-4 hover:underline">{{ __('identity.legal.privacy') }}</a>
        </p>
    </footer>

    @auth
        {{-- Mobile tab bar: the five everyday destinations, reachable with the thumb. --}}
        <nav class="fixed inset-x-0 bottom-0 z-30 border-t border-slate-200 bg-white/95 pb-[env(safe-area-inset-bottom)] backdrop-blur md:hidden" aria-label="{{ __('app.nav.label') }}">
            <ul class="mx-auto grid max-w-md grid-cols-5">
                @foreach ($tabs as [$route, $label, $icon])
                    <li>
                        <a href="{{ route($route) }}" @if ($isCurrent($route)) aria-current="page" @endif
                            @class(['flex flex-col items-center gap-0.5 py-2 text-[11px] font-semibold transition',
                                'text-brand-600' => $isCurrent($route),
                                'text-slate-500 hover:text-ink' => ! $isCurrent($route)])>
                            <span @class(['flex h-7 w-12 items-center justify-center rounded-full transition', 'bg-brand-50' => $isCurrent($route)])>
                                <x-svg-icon :name="$icon" class="size-6" />
                            </span>
                            {{ __($label) }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>
    @endauth

    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js'));
        }
    </script>
</body>
</html>
