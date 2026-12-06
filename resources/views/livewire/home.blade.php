@php
    use App\View\Format;
    $time = app(\App\Shared\BusinessTime::class);
    $locale = app()->getLocale();
    $next = $upcoming[0] ?? null;
    $later = array_slice($upcoming, 1);
@endphp
<section class="space-y-6">
    <x-status />

    {{-- Hero: greeting, credits and the two everyday actions. --}}
    <div class="hero relative overflow-hidden rounded-3xl p-6 text-white shadow-lift sm:p-8">
        <img src="/images/mark.svg" alt="" class="pointer-events-none absolute -right-6 -bottom-10 h-56 w-auto rotate-12 opacity-20 sm:h-64">
        <p class="text-sm font-bold text-gold-300">{{ __('app.tagline') }}</p>
        <h1 class="mt-1 text-3xl font-extrabold tracking-tight">{{ __('app.home.heading') }}, {{ auth()->user()?->first_name }}</h1>

        <div class="mt-6 flex flex-wrap items-end gap-x-8 gap-y-4">
            <div>
                <p class="text-sm text-brand-100">{{ __('app.home.credits') }}</p>
                <p class="text-5xl leading-none font-extrabold tabular-nums">{{ Format::credits($credits) }}</p>
                @if ($nextExpiry)
                    <p class="mt-2 text-sm text-brand-100">{{ __('app.home.valid_until', ['date' => Format::date($nextExpiry)]) }}</p>
                @else
                    <p class="mt-2 text-sm text-brand-100">{{ __('app.home.no_membership') }}</p>
                @endif
            </div>
        </div>

        <div class="mt-6 flex flex-wrap gap-3">
            <a href="{{ route('app.book') }}" class="btn-accent">
                <x-svg-icon name="plus-circle" />{{ __('booking.book.title') }}
            </a>
            <a href="{{ route('app.card') }}" class="btn bg-white/15 text-white ring-1 ring-white/30 hover:bg-white/25">
                <x-svg-icon name="qr" />{{ __('identity.card.title') }}
            </a>
        </div>
    </div>

    {{-- Progress: gentle, personal, no leaderboards. --}}
    <div class="grid grid-cols-3 gap-3" aria-label="{{ __('app.home.progress') }}" role="group">
        <div class="card p-3 text-center sm:p-4">
            <p class="text-3xl font-extrabold text-brand-600 tabular-nums">{{ $progress->thisMonth }}</p>
            <p class="mt-1 text-xs font-semibold text-slate-500">{{ __('app.home.this_month') }}</p>
        </div>
        <div class="card p-3 text-center sm:p-4">
            <p class="flex items-center justify-center gap-1 text-3xl font-extrabold text-gold-500 tabular-nums"><x-svg-icon name="bolt" class="size-6" />{{ $progress->weekStreak }}</p>
            <p class="mt-1 text-xs font-semibold text-slate-500">{{ __('app.home.week_streak') }}</p>
        </div>
        <div class="card p-3 text-center sm:p-4">
            <p class="text-3xl font-extrabold text-ink tabular-nums">{{ $progress->total }}</p>
            <p class="mt-1 text-xs font-semibold text-slate-500">{{ __('app.home.total') }}</p>
        </div>
    </div>
    @if ($progress->weekStreak >= 2)
        <p class="-mt-3 text-center text-sm font-semibold text-slate-600">{{ trans_choice('app.home.streak_cheer', $progress->weekStreak, ['count' => $progress->weekStreak]) }}</p>
    @endif

    {{-- Next class. --}}
    <div>
        <div class="mb-3 flex items-center justify-between">
            <h2 class="section-title">{{ __('booking.mine.next') }}</h2>
            <a href="{{ route('app.bookings') }}" class="text-sm font-semibold text-brand-600 hover:text-brand-700">{{ __('app.home.all_bookings') }}</a>
        </div>

        @if ($next)
            @php($at = $time->toLocal($next->startsAt)->locale($locale))
            <a href="{{ route('app.bookings.show', $next->publicId) }}" class="card-link flex items-center gap-4">
                <div class="flex w-16 shrink-0 flex-col items-center rounded-2xl bg-brand-600 py-2 text-white">
                    <span class="text-xs font-bold uppercase">{{ $at->translatedFormat('D') }}</span>
                    <span class="text-2xl leading-tight font-extrabold">{{ $at->format('d') }}</span>
                    <span class="text-xs">{{ $at->translatedFormat('M') }}</span>
                </div>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-lg font-bold">{{ $next->serviceName }}</p>
                    <p class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-slate-600">
                        <span class="inline-flex items-center gap-1"><x-svg-icon name="clock" class="size-4" />{{ $at->format('H:i') }}</span>
                        <span class="inline-flex items-center gap-1"><x-svg-icon name="user" class="size-4" />{{ $next->instructorName }}</span>
                    </p>
                </div>
                <x-svg-icon name="chevron-right" class="size-5 shrink-0 text-slate-400" />
            </a>

            @if ($later !== [])
                <ul class="mt-3 space-y-2">
                    @foreach ($later as $booking)
                        @php($at = $time->toLocal($booking->startsAt)->locale($locale))
                        <li>
                            <a href="{{ route('app.bookings.show', $booking->publicId) }}" class="flex items-center justify-between rounded-xl bg-white px-4 py-3 text-sm ring-1 ring-slate-200 transition hover:ring-brand-300">
                                <span><span class="font-bold">{{ ucfirst($at->translatedFormat('D d/m')) }} · {{ $at->format('H:i') }}</span> <span class="text-slate-600">{{ $booking->serviceName }}</span></span>
                                <x-svg-icon name="chevron-right" class="size-4 text-slate-400" />
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        @else
            <div class="card flex flex-col items-center gap-3 py-8 text-center">
                <span class="flex size-12 items-center justify-center rounded-2xl bg-gold-100 text-gold-700"><x-svg-icon name="bolt" class="size-6" /></span>
                <p class="font-semibold">{{ __('booking.mine.none_upcoming') }}</p>
                <a href="{{ route('app.book') }}" class="btn-primary">{{ __('booking.book.title') }}</a>
            </div>
        @endif
    </div>

    @if ($progress->favouriteServiceId !== null)
        <a href="{{ route('app.book', ['service' => $progress->favouriteServiceId]) }}" class="card-link flex items-center gap-4">
            <span class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-gold-100 text-gold-700"><x-svg-icon name="refresh" class="size-6" /></span>
            <span class="min-w-0 flex-1">
                <span class="block text-xs font-bold tracking-wide text-slate-500 uppercase">{{ __('app.home.favourite') }}</span>
                <span class="block truncate text-lg font-bold">{{ $progress->favouriteServiceName }}</span>
            </span>
            <span class="btn-secondary shrink-0">{{ __('app.home.book_again') }}</span>
        </a>
    @endif

    @if ($announcements !== [])
        <div>
            <h2 class="section-title mb-3">{{ __('communication.announcements.title') }}</h2>
            <div aria-label="{{ __('communication.announcements.title') }}" role="region" class="-mx-4 flex snap-x gap-3 overflow-x-auto px-4 pb-2">
                @foreach ($announcements as $announcement)
                    <article class="w-72 shrink-0 snap-start overflow-hidden rounded-2xl bg-white shadow-card ring-1 ring-slate-900/5">
                        @if ($announcement['image_url'])
                            <img src="{{ $announcement['image_url'] }}" alt="" class="h-36 w-full object-cover">
                        @endif
                        <div class="p-4">
                            <h3 class="font-bold">{{ $announcement['title'] }}</h3>
                            @if ($announcement['body'])<p class="mt-1 text-sm text-slate-600">{{ $announcement['body'] }}</p>@endif
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    @endif
</section>
