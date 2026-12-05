@php
    use App\Modules\Booking\Livewire\MyBookings as M;
    use App\Modules\Booking\Enums\BookingStatus;
    use App\Modules\Booking\Enums\WaitlistStatus;
    $time = app(\App\Shared\BusinessTime::class);
    $badge = fn (BookingStatus $s): string => match ($s) {
        BookingStatus::Confirmed => 'badge-brand',
        BookingStatus::Attended => 'badge-green',
        BookingStatus::PendingCredits, BookingStatus::PendingPayment => 'badge-gold',
        BookingStatus::Cancelled, BookingStatus::Expired, BookingStatus::NoShow => 'badge-gray',
    };
@endphp
<section class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="page-title">{{ __('booking.mine.title') }}</h1>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('app.fixed-seats') }}" class="btn-secondary"><x-svg-icon name="bookmark" />{{ __('booking.fixed_seats.mine_title') }}</a>
            <a href="{{ route('app.book') }}" class="btn-primary"><x-svg-icon name="plus-circle" />{{ __('booking.book.title') }}</a>
        </div>
    </div>
    <x-status />

    <div role="tablist" class="segmented">
        @foreach (M::VIEWS as $tab)
            <button type="button" role="tab" aria-selected="{{ $view === $tab ? 'true' : 'false' }}" wire:click="show('{{ $tab }}')" class="segmented-item">
                {{ __('booking.mine.views.'.$tab) }}
            </button>
        @endforeach
    </div>

    @if ($from !== null)
        <div class="flex items-center justify-between">
            <button type="button" wire:click="move(-1)" class="btn-icon" aria-label="{{ __('booking.mine.previous') }}"><x-svg-icon name="chevron-left" /></button>
            <span class="font-bold">{{ $from->format('d/m') }} – {{ $to->format('d/m/Y') }}</span>
            <button type="button" wire:click="move(1)" class="btn-icon" aria-label="{{ __('booking.mine.next') }}"><x-svg-icon name="chevron-right" /></button>
        </div>
    @endif

    @if ($waitlist->isNotEmpty())
        <div class="card ring-gold-300">
            <h2 class="mb-3 flex items-center gap-2 font-bold"><x-svg-icon name="users" class="text-gold-600" />{{ __('booking.waitlist.title') }}</h2>
            <ul class="divide-y divide-slate-100 text-sm">
                @foreach ($waitlist as $entry)
                    <li class="flex flex-wrap items-center justify-between gap-3 py-3">
                        <span>
                            <span class="font-bold">{{ $time->toLocal($entry->session->starts_at)->format('d/m H:i') }}</span> · {{ $entry->session->service->name }}
                            <span class="mt-1 block">
                                @if ($entry->status === WaitlistStatus::Offered)
                                    <span class="badge-gold">{{ __('booking.waitlist.offer_until', ['time' => $time->toLocal($entry->offered_until)->format('H:i')]) }}</span>
                                @else
                                    <span class="badge-gray">{{ __('booking.waitlist.your_position', ['position' => $entry->position()]) }}</span>
                                @endif
                            </span>
                        </span>
                        <span class="flex gap-2">
                            @if ($entry->status === WaitlistStatus::Offered)
                                <button type="button" wire:click="acceptOffer('{{ $entry->public_id }}')" class="btn-primary">{{ __('booking.waitlist.accept') }}</button>
                            @endif
                            <button type="button" wire:click="leaveWaitlist('{{ $entry->public_id }}')" class="btn-ghost">{{ __('booking.waitlist.leave') }}</button>
                        </span>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    @forelse ($groups as $day => $bookings)
        @php($d = \Carbon\CarbonImmutable::parse($day)->locale(app()->getLocale()))
        <div>
            <h2 class="mb-2 text-sm font-bold text-slate-500">{{ ucfirst($d->translatedFormat('l d F')) }}</h2>
            <ul class="space-y-2">
                @foreach ($bookings as $booking)
                    <li>
                        <a href="{{ route('app.bookings.show', $booking->public_id) }}" class="card-link flex items-center gap-4 p-3 sm:p-4">
                            <span class="flex w-14 shrink-0 flex-col items-center rounded-xl bg-brand-50 py-1.5 text-brand-700">
                                <span class="text-[11px] font-bold uppercase">{{ $d->translatedFormat('D') }}</span>
                                <span class="text-lg leading-tight font-extrabold">{{ $d->format('d') }}</span>
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block truncate font-bold">{{ $booking->session->service->name }}</span>
                                <span class="flex items-center gap-1 text-sm text-slate-600"><x-svg-icon name="clock" class="size-4" />{{ $time->toLocal($booking->session->starts_at)->format('H:i') }}</span>
                            </span>
                            <span class="{{ $badge($booking->status) }}">{{ $booking->status->label() }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    @empty
        <div class="card flex flex-col items-center gap-3 py-10 text-center">
            <span class="flex size-12 items-center justify-center rounded-2xl bg-brand-50 text-brand-600"><x-svg-icon name="calendar" class="size-6" /></span>
            <p class="font-semibold text-slate-700">{{ __('booking.mine.empty') }}</p>
            <a href="{{ route('app.book') }}" class="btn-primary">{{ __('booking.book.title') }}</a>
        </div>
    @endforelse
</section>
