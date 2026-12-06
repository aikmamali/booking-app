@php
    use App\Modules\Booking\Support\Availability as A;
    $locale = app()->getLocale();
    // Each class type keeps one colour everywhere (cards, chips, dots).
    $palette = [
        ['dot' => 'bg-brand-600', 'soft' => 'bg-brand-50 text-brand-700', 'bar' => 'bg-brand-600'],
        ['dot' => 'bg-gold-400', 'soft' => 'bg-gold-100 text-gold-700', 'bar' => 'bg-gold-400'],
        ['dot' => 'bg-emerald-500', 'soft' => 'bg-emerald-50 text-emerald-700', 'bar' => 'bg-emerald-500'],
        ['dot' => 'bg-rose-500', 'soft' => 'bg-rose-50 text-rose-700', 'bar' => 'bg-rose-500'],
        ['dot' => 'bg-violet-500', 'soft' => 'bg-violet-50 text-violet-700', 'bar' => 'bg-violet-500'],
        ['dot' => 'bg-sky-500', 'soft' => 'bg-sky-50 text-sky-700', 'bar' => 'bg-sky-500'],
    ];
    $colourOf = [];
    foreach ($services->values() as $i => $item) { $colourOf[$item->id] = $palette[$i % count($palette)]; }
    $initials = fn (string $name): string => collect(explode(' ', $name))->filter()->map(fn ($p) => mb_substr($p, 0, 1))->take(2)->implode('');
    $selected = \Carbon\CarbonImmutable::parse($date)->locale($locale);
    $nextDay = collect(array_keys($days))->first(fn ($d) => $d > $date && in_array($days[$d], [A::AVAILABLE, A::FULL], true));
@endphp
<section class="space-y-5">
    <div>
        <p class="eyebrow">{{ __('booking.book.eyebrow') }}</p>
        <h1 class="page-title">{{ __('booking.book.schedule_title') }}</h1>
    </div>

    {{-- Day strip: today and the days that can be booked. --}}
    <div class="-mx-4 overflow-x-auto px-4 pb-1" role="tablist" aria-label="{{ __('booking.book.calendar') }}">
        <div class="flex gap-2">
            @foreach ($strip as $day)
                @php($key = $day->format('Y-m-d'))
                @php($state = $days[$key] ?? null)
                @php($active = $key === $date)
                <button type="button" role="tab" aria-selected="{{ $active ? 'true' : 'false' }}" wire:click="chooseDate('{{ $key }}')"
                    aria-label="{{ ucfirst($day->locale($locale)->translatedFormat('l d/m')) }}{{ $state ? ': '.__('booking.day_states.'.$state) : '' }}"
                    @class(['flex w-14 shrink-0 flex-col items-center gap-0.5 rounded-2xl py-2.5 transition',
                        'bg-brand-600 text-white shadow-lift' => $active,
                        'bg-white text-ink ring-1 ring-slate-200 hover:ring-brand-300' => ! $active])>
                    <span @class(['text-[11px] font-bold uppercase', 'text-brand-100' => $active, 'text-slate-500' => ! $active])>{{ $key === $today ? __('booking.book.today') : $day->locale($locale)->translatedFormat('D') }}</span>
                    <span class="text-xl leading-tight font-extrabold">{{ $day->format('d') }}</span>
                    <span @class(['size-1.5 rounded-full',
                        'bg-gold-300' => $active && $state === A::AVAILABLE,
                        'bg-brand-600' => ! $active && $state === A::AVAILABLE,
                        'bg-gold-400' => $state === A::FULL,
                        'bg-transparent' => ! in_array($state, [A::AVAILABLE, A::FULL], true)])></span>
                </button>
            @endforeach
        </div>
    </div>

    {{-- Class type filter. --}}
    <div class="-mx-4 overflow-x-auto px-4" role="group" aria-label="{{ __('booking.book.filter') }}">
        <div class="flex gap-2">
            <button type="button" wire:click="chooseService(null)" aria-pressed="{{ $serviceId === null ? 'true' : 'false' }}"
                @class(['rounded-full px-4 py-2 text-sm font-bold whitespace-nowrap transition',
                    'bg-ink text-white' => $serviceId === null,
                    'bg-white text-slate-600 ring-1 ring-slate-200 hover:text-ink' => $serviceId !== null])>{{ __('booking.book.all_classes') }}</button>
            @foreach ($services as $item)
                <button type="button" wire:click="chooseService({{ $item->id }})" aria-pressed="{{ $serviceId === $item->id ? 'true' : 'false' }}"
                    @class(['flex items-center gap-2 rounded-full px-4 py-2 text-sm font-bold whitespace-nowrap transition',
                        'bg-ink text-white' => $serviceId === $item->id,
                        'bg-white text-slate-600 ring-1 ring-slate-200 hover:text-ink' => $serviceId !== $item->id])>
                    <span class="size-2 rounded-full {{ $colourOf[$item->id]['dot'] }}"></span>{{ $item->name }}
                </button>
            @endforeach
        </div>
    </div>

    <x-status />
    @if ($error && $summary === null)
        <div role="alert" class="alert-error"><x-svg-icon name="warning" class="size-5 shrink-0" /><p>{{ $error }}</p></div>
    @endif

    <h2 class="section-title">{{ ucfirst($selected->translatedFormat('l d F')) }}</h2>

    <ul class="space-y-3">
        @forelse ($slots as $slot)
            @php($colour = $colourOf[$slot['service_id']] ?? $palette[0])
            @php($taken = max(0, $slot['capacity'] - $slot['free']))
            @php($few = $slot['state'] === A::AVAILABLE && $slot['free'] <= 2)
            <li @class(['card relative flex gap-4 overflow-hidden pl-5', 'opacity-60' => in_array($slot['state'], [A::PAST, A::CLOSED], true) && ! $slot['mine']])>
                <span class="absolute inset-y-0 left-0 w-1.5 {{ $colour['bar'] }}" aria-hidden="true"></span>
                <div class="w-14 shrink-0 text-center">
                    <p class="text-lg leading-tight font-extrabold tabular-nums">{{ $slot['time'] }}</p>
                    <p class="text-xs text-slate-500 tabular-nums">{{ $slot['ends'] }}</p>
                </div>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-base font-bold">{{ $slot['service'] }}</p>
                    <p class="mt-1 flex items-center gap-2 text-sm text-slate-600">
                        <span class="flex size-6 items-center justify-center rounded-full text-[10px] font-extrabold {{ $colour['soft'] }}" aria-hidden="true">{{ $initials($slot['instructor']) }}</span>
                        <span class="truncate">{{ $slot['instructor'] }}</span>
                    </p>
                    <div class="mt-2 flex flex-wrap gap-1.5">
                        <span class="badge-gray"><x-svg-icon name="clock" class="size-3.5" />{{ $slot['duration'] }}′</span>
                        <span class="badge-gray">{{ __('booking.book.cost', ['credits' => $slot['credits']]) }}</span>
                        @if ($slot['mine'])
                            <span class="badge-green"><x-svg-icon name="check-circle" class="size-3.5" />{{ __('booking.book.already_mine') }}</span>
                        @elseif ($slot['state'] === A::AVAILABLE)
                            <span class="{{ $few ? 'badge-gold' : 'badge-brand' }}">{{ $few ? trans_choice('booking.book.last_seats', $slot['free'], ['count' => $slot['free']]) : trans_choice('booking.book.free_seats', $slot['free'], ['count' => $slot['free']]) }}</span>
                        @elseif ($slot['state'] === A::FULL)
                            <span class="badge-gold">{{ __('booking.day_states.full') }}</span>
                        @else
                            <span class="badge-gray">{{ __('booking.day_states.'.$slot['state']) }}</span>
                        @endif
                    </div>
                    @if ($slot['capacity'] > 0)
                        <div class="mt-2.5 h-1 overflow-hidden rounded-full bg-slate-100" aria-hidden="true">
                            <div class="h-full rounded-full {{ $slot['free'] > 0 ? $colour['bar'] : 'bg-gold-400' }}" style="width: {{ min(100, (int) round($taken / $slot['capacity'] * 100)) }}%"></div>
                        </div>
                    @endif
                </div>
                <div class="flex shrink-0 flex-col items-end justify-center gap-1">
                    @if ($slot['state'] === A::AVAILABLE && ! $slot['mine'])
                        <button type="button" wire:click="chooseSession('{{ $slot['public_id'] }}')" class="btn-primary px-4">{{ __('booking.book.select') }}</button>
                    @elseif ($slot['my_position'] !== null)
                        <span class="badge-brand" title="{{ __('booking.waitlist.your_position', ['position' => $slot['my_position']]) }}">#{{ $slot['my_position'] }}<span class="sr-only"> {{ __('booking.waitlist.your_position', ['position' => $slot['my_position']]) }}</span></span>
                        <button type="button" wire:click="leaveWaitlist('{{ $slot['public_id'] }}')" class="text-xs font-semibold text-slate-500 underline">{{ __('booking.waitlist.leave') }}</button>
                    @elseif ($slot['state'] === A::FULL && ! $slot['mine'] && $slot['waitlist_open'])
                        <button type="button" wire:click="joinWaitlist('{{ $slot['public_id'] }}')" class="btn-secondary px-3">{{ __('booking.waitlist.join_short') }}</button>
                        <span class="text-[11px] text-slate-500">{{ trans_choice('booking.waitlist.waiting', $slot['waiting'], ['count' => $slot['waiting']]) }}</span>
                    @endif
                </div>
            </li>
        @empty
            <li class="card flex flex-col items-center gap-3 py-10 text-center">
                <span class="flex size-12 items-center justify-center rounded-2xl bg-brand-50 text-brand-600"><x-svg-icon name="calendar" class="size-6" /></span>
                <p class="font-semibold text-slate-700">{{ __('booking.book.no_sessions') }}</p>
                @if ($nextDay)
                    <button type="button" wire:click="chooseDate('{{ $nextDay }}')" class="btn-secondary">
                        {{ __('booking.book.next_day_with_classes', ['day' => ucfirst(\Carbon\CarbonImmutable::parse($nextDay)->locale($locale)->translatedFormat('l d/m'))]) }}
                        <x-svg-icon name="arrow-right" class="size-4" />
                    </button>
                @endif
            </li>
        @endforelse
    </ul>

    {{-- Confirmation sheet. --}}
    @if ($summary !== null)
        @php($s = $summary['session'])
        <div class="fixed inset-0 z-40 flex items-end justify-center bg-ink/50 backdrop-blur-sm sm:items-center sm:p-4" wire:click.self="back" x-data x-on:keydown.escape.window="$wire.back()">
            <div role="dialog" aria-modal="true" aria-labelledby="confirm-title" class="w-full max-w-md rounded-t-3xl bg-white p-6 pb-[calc(1.5rem+env(safe-area-inset-bottom))] shadow-2xl sm:rounded-3xl" x-init="$nextTick(() => $el.querySelector('[data-autofocus]')?.focus())">
                <div class="mx-auto mb-4 h-1.5 w-10 rounded-full bg-slate-200 sm:hidden" aria-hidden="true"></div>
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="eyebrow">{{ __('booking.book.confirm_title') }}</p>
                        <h2 id="confirm-title" class="mt-1 text-2xl font-extrabold">{{ $s->service->name }}</h2>
                    </div>
                    <button type="button" wire:click="back" class="btn-icon size-9" aria-label="{{ __('booking.book.back') }}"><x-svg-icon name="x" class="size-5" /></button>
                </div>
                <dl class="mt-4 grid grid-cols-2 gap-3 text-sm">
                    <div class="rounded-2xl bg-slate-50 p-3"><dt class="text-slate-500">{{ __('booking.fields.when') }}</dt><dd class="mt-0.5 font-bold">{{ ucfirst($summary['when']->locale($locale)->translatedFormat('D d/m')) }} · {{ $summary['when']->format('H:i') }}</dd></div>
                    <div class="rounded-2xl bg-slate-50 p-3"><dt class="text-slate-500">{{ __('scheduling.fields.instructor') }}</dt><dd class="mt-0.5 truncate font-bold">{{ $s->instructor->fullName() }}</dd></div>
                    <div class="rounded-2xl bg-slate-50 p-3"><dt class="text-slate-500">{{ __('booking.fields.duration') }}</dt><dd class="mt-0.5 font-bold">{{ $s->service->duration_minutes }}′</dd></div>
                    <div class="rounded-2xl bg-slate-50 p-3"><dt class="text-slate-500">{{ __('booking.fields.cost') }}</dt><dd class="mt-0.5 font-bold">{{ __('booking.book.cost', ['credits' => $summary['cost']]) }}</dd></div>
                </dl>
                <p class="mt-4 flex items-start gap-2 text-sm text-slate-600"><x-svg-icon name="info" class="size-5 shrink-0 text-brand-600" />{{ __('booking.book.cancel_until', ['time' => $summary['deadline']->format('d/m H:i')]) }}</p>
                @if (! $summary['payable'])
                    <div role="alert" class="alert-warning mt-4"><x-svg-icon name="warning" class="size-5 shrink-0" /><p>{{ __((string) $summary['rejection']) }} <a href="{{ route('app.membership') }}" class="font-bold underline">{{ __('membership.mine.nav') }}</a></p></div>
                @endif
                @if ($error)
                    <div role="alert" class="alert-error mt-4"><x-svg-icon name="warning" class="size-5 shrink-0" /><p>{{ $error }}</p></div>
                @endif
                <div class="mt-4"><x-form.checkbox name="remind">{{ __('booking.book.remind') }}</x-form.checkbox></div>
                <button type="button" wire:click="confirm" wire:loading.attr="disabled" @disabled(! $summary['payable']) data-autofocus class="btn-primary mt-5 w-full py-3.5 text-base">
                    <x-svg-icon name="check-circle" />{{ __('booking.book.confirm') }}
                </button>
            </div>
        </div>
    @endif
</section>
