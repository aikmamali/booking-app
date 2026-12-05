@php use App\Modules\Booking\Enums\FixedSeatStatus; @endphp
<section class="space-y-6">
    <h1 class="page-title">{{ __('booking.fixed_seats.mine_title') }}</h1>
    <p class="text-sm text-slate-700">{{ __('booking.fixed_seats.intro') }}</p>
    <x-status />

    @if ($seats->isNotEmpty())
        <ul class="space-y-3">
            @foreach ($seats as $seat)
                @php($class = $classes[$seat->schedule_id] ?? null)
                <li class="card">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <p class="font-semibold">{{ $class?->label() ?? '—' }}</p>
                            <p class="text-sm text-slate-600">{{ $seat->season->label() }}</p>
                        </div>
                        <span @class([
                            'rounded-full px-2 py-0.5 text-sm',
                            'bg-brand-100 text-brand-900' => $seat->status === FixedSeatStatus::Active,
                            'bg-gold-100 text-gold-900' => $seat->status === FixedSeatStatus::Requested,
                            'bg-slate-100 text-slate-800' => ! $seat->status->holdsPlace(),
                        ])>{{ $seat->status->label() }}</span>
                    </div>
                    @if ($seat->revoked_reason)
                        <p class="mt-1 text-sm text-slate-700">{{ $seat->revoked_reason }}</p>
                    @endif
                    @if ($seat->status->holdsPlace())
                        <button type="button" wire:click="leave('{{ $seat->public_id }}')" wire:confirm="{{ __('booking.fixed_seats.leave_confirm') }}"
                            class="mt-2 text-sm underline">{{ $seat->status === FixedSeatStatus::Requested ? __('booking.fixed_seats.withdraw') : __('booking.fixed_seats.leave') }}</button>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif

    <section aria-labelledby="request-heading" class="card">
        <h2 id="request-heading" class="section-title mb-3">{{ __('booking.fixed_seats.request_title') }}</h2>
        @if ($seasons->isEmpty())
            <p class="text-sm text-slate-700">{{ __('booking.fixed_seats.no_season') }}</p>
        @else
            <form wire:submit="request" class="space-y-3">
                <div>
                    <label for="season" class="label">{{ __('booking.fixed_seats.season') }}</label>
                    <select id="season" wire:model.live="seasonId" class="input">
                        @foreach ($seasons as $season)
                            <option value="{{ $season->id }}">{{ $season->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="schedule" class="label">{{ __('booking.fixed_seats.class') }}</label>
                    <select id="schedule" wire:model="scheduleId" class="input" @error('scheduleId') aria-invalid="true" aria-describedby="schedule-error" @enderror>
                        <option value="">{{ __('booking.fixed_seats.choose') }}</option>
                        @foreach ($choices as $choice)
                            <option value="{{ $choice->id }}">{{ $choice->label() }}</option>
                        @endforeach
                    </select>
                    @error('scheduleId') <p id="schedule-error" class="mt-1.5 text-sm font-medium text-red-700">{{ $message }}</p> @enderror
                </div>
                <button type="submit" class="btn-primary">{{ __('booking.fixed_seats.request') }}</button>
            </form>
        @endif
    </section>
</section>
