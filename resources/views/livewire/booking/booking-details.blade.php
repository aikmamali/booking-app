@php
    use App\Modules\Booking\Enums\BookingStatus;
    $local = $when->locale(app()->getLocale());
    $badge = match ($booking->status) {
        BookingStatus::Confirmed => 'badge-brand',
        BookingStatus::Attended => 'badge-green',
        BookingStatus::PendingCredits, BookingStatus::PendingPayment => 'badge-gold',
        default => 'badge-gray',
    };
@endphp
<section class="mx-auto max-w-2xl space-y-5">
    <a href="{{ route('app.bookings') }}" class="inline-flex items-center gap-1 text-sm font-semibold text-brand-600 hover:text-brand-700"><x-svg-icon name="arrow-left" class="size-4" />{{ __('booking.mine.title') }}</a>

    <div class="hero relative overflow-hidden rounded-3xl p-6 text-white shadow-lift">
        <img src="/images/mark.svg" alt="" class="pointer-events-none absolute -right-4 -bottom-8 h-40 w-auto rotate-12 opacity-20">
        <span class="badge bg-white/20 text-white">{{ $booking->status->label() }}</span>
        <h1 class="mt-3 text-3xl font-extrabold tracking-tight">{{ $booking->session->service->name }}</h1>
        <p class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-brand-100">
            <span class="inline-flex items-center gap-1.5"><x-svg-icon name="calendar" class="size-4" />{{ ucfirst($local->translatedFormat('l d/m/Y')) }}</span>
            <span class="inline-flex items-center gap-1.5"><x-svg-icon name="clock" class="size-4" />{{ $local->format('H:i') }}</span>
            <span class="inline-flex items-center gap-1.5"><x-svg-icon name="user" class="size-4" />{{ $booking->session->instructor->fullName() }}</span>
        </p>
    </div>
    <x-status />
    @if ($error)
        <div role="alert" class="alert-error"><x-svg-icon name="warning" class="size-5 shrink-0" /><p>{{ $error }}</p></div>
    @endif

    <dl class="card divide-y divide-slate-100 py-1 text-sm">
        <div class="flex justify-between gap-4 py-3"><dt class="text-slate-500">{{ __('booking.fields.reference') }}</dt><dd class="font-mono font-bold">{{ $booking->reference() }}</dd></div>
        <div class="flex justify-between gap-4 py-3"><dt class="text-slate-500">{{ __('booking.fields.status') }}</dt><dd><span class="{{ $badge }}">{{ $booking->status->label() }}</span></dd></div>
        <div class="flex justify-between gap-4 py-3"><dt class="text-slate-500">{{ __('booking.fields.cost') }}</dt><dd class="font-bold">{{ __('booking.book.cost', ['credits' => \App\View\Format::credits($booking->credits_charged)]) }}</dd></div>
        @if ($booking->cancel_reason)
            <div class="flex justify-between gap-4 py-3"><dt class="text-slate-500">{{ __('booking.fields.cancel_reason') }}</dt><dd class="text-right">{{ $booking->cancel_reason === 'rescheduled' ? __('booking.history.rescheduled') : $booking->cancel_reason }}</dd></div>
        @endif
    </dl>

    @if ($booking->status->isActive())
        <div class="grid grid-cols-2 gap-2">
            <a href="{{ route('app.bookings.ics', $booking->public_id) }}" class="btn-secondary"><x-svg-icon name="calendar" class="size-4" />{{ __('booking.details.ics') }}</a>
            <a href="{{ $googleUrl }}" target="_blank" rel="noopener" class="btn-secondary"><x-svg-icon name="calendar" class="size-4" />{{ __('booking.details.google') }}</a>
        </div>

        <div class="card space-y-4">
            <h2 class="section-title">{{ __('booking.details.change') }}</h2>
            @if (! $terms->customerMayCancel())
                <p class="text-sm text-slate-700">{{ __('booking.details.too_late', ['time' => $deadline->format('d/m H:i')]) }}</p>
            @else
                <p class="text-sm text-slate-700">
                    {{ $terms->refundsCredit() ? __('booking.details.refund_until', ['time' => $deadline->format('d/m H:i')]) : __('booking.details.no_refund') }}
                </p>
                @if (! $confirmingCancel && ! $rescheduling)
                    <div class="flex flex-wrap gap-2">
                        <button type="button" wire:click="$set('confirmingCancel', true)" class="btn-danger">{{ __('booking.details.cancel') }}</button>
                        @if ($terms->customerMayReschedule())
                            <button type="button" wire:click="$set('rescheduling', true)" class="btn-secondary">{{ __('booking.details.reschedule') }}</button>
                        @endif
                    </div>
                @endif
                @if ($confirmingCancel)
                    <form wire:submit="cancel" class="space-y-3">
                        <x-form.input name="reason" :label="__('booking.details.reason')" />
                        <div class="flex gap-2">
                            <x-form.button variant="danger">{{ __('booking.details.confirm_cancel') }}</x-form.button>
                            <button type="button" wire:click="$set('confirmingCancel', false)" class="btn-secondary">{{ __('booking.book.back') }}</button>
                        </div>
                    </form>
                @endif
                @if ($rescheduling)
                    <form wire:submit="reschedule" class="space-y-3">
                        <label for="newSessionId" class="label">{{ __('booking.details.new_time') }}</label>
                        <select id="newSessionId" wire:model="newSessionId" class="input">
                            <option value="">—</option>
                            @foreach ($alternatives as $slot)
                                <option value="{{ $slot['public_id'] }}">{{ \Carbon\CarbonImmutable::parse($slot['date'])->locale(app()->getLocale())->translatedFormat('D d/m') }} {{ $slot['time'] }} ({{ trans_choice('booking.book.free_seats', $slot['free'], ['count' => $slot['free']]) }})</option>
                            @endforeach
                        </select>
                        <div class="flex gap-2">
                            <x-form.button>{{ __('booking.details.confirm_reschedule') }}</x-form.button>
                            <button type="button" wire:click="$set('rescheduling', false)" class="btn-secondary">{{ __('booking.book.back') }}</button>
                        </div>
                    </form>
                @endif
            @endif
        </div>
    @endif

    <div>
        <h2 class="section-title mb-3">{{ __('booking.details.history') }}</h2>
        <ol class="card space-y-2 text-sm">
            @foreach ($history as $entry)
                <li>
                    <span class="text-slate-600">{{ app(\App\Shared\BusinessTime::class)->toLocal(\Carbon\CarbonImmutable::parse($entry->created_at))->format('d/m H:i') }}</span>
                    · {{ __('booking.history.'.($entry->event ?? 'updated'), ['status' => __('booking.status.'.($entry->properties['attributes']['status'] ?? $booking->status->value))]) }}
                </li>
            @endforeach
        </ol>
    </div>
</section>
