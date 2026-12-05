@php use App\Modules\Booking\Support\Availability as A; use App\View\Format; @endphp
<section class="space-y-6">
    <div class="flex items-center gap-3">
        @if ($serviceId !== null)
            <button type="button" wire:click="back" class="btn-icon shrink-0" aria-label="{{ __('booking.book.back') }}">
                <x-svg-icon name="arrow-left" />
            </button>
        @endif
        <div class="min-w-0">
            <p class="eyebrow">{{ __('booking.book.steps.'.($services !== null ? 'service' : ($date === null ? 'day' : ($summary === null ? 'time' : 'confirm')))) }}</p>
            <h1 class="page-title truncate">{{ $service?->name ?? __('booking.book.title') }}</h1>
        </div>
    </div>

    {{-- Progress: service → day → time → confirm. --}}
    @php($step = $services !== null ? 1 : ($date === null ? 2 : ($summary === null ? 3 : 4)))
    <ol class="grid grid-cols-4 gap-2" aria-label="{{ __('booking.book.progress') }}">
        @foreach (['service', 'day', 'time', 'confirm'] as $i => $name)
            <li class="flex flex-col gap-1.5">
                <span @class(['h-1.5 rounded-full', 'bg-brand-600' => $i + 1 <= $step, 'bg-slate-200' => $i + 1 > $step])></span>
                <span @class(['text-[11px] font-semibold', 'text-brand-700' => $i + 1 === $step, 'text-slate-500' => $i + 1 !== $step])>
                    {{ __('booking.book.steps.'.$name) }}@if ($i + 1 === $step)<span class="sr-only"> ({{ __('booking.book.current_step') }})</span>@endif
                </span>
            </li>
        @endforeach
    </ol>

    @if ($services !== null)
        <ul class="grid gap-3 sm:grid-cols-2">
            @foreach ($services as $item)
                <li>
                    <button type="button" wire:click="chooseService({{ $item->id }})" class="card-link group w-full text-left">
                        <div class="flex items-start gap-4">
                            <span class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-brand-50 text-brand-600 transition group-hover:bg-brand-600 group-hover:text-white">
                                <x-svg-icon name="bolt" class="size-6" />
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-lg font-bold">{{ $item->name }}</span>
                                <span class="mt-1 flex flex-wrap gap-2">
                                    <span class="badge-gray"><x-svg-icon name="clock" class="size-3.5" />{{ $item->duration_minutes }}′</span>
                                    <span class="badge-gold">{{ __('booking.book.cost', ['credits' => Format::credits($item->credit_cost)]) }}</span>
                                </span>
                                @if ($item->description)<span class="mt-2 block text-sm text-slate-600">{{ $item->description }}</span>@endif
                            </span>
                            <x-svg-icon name="chevron-right" class="mt-3 size-5 shrink-0 text-slate-400" />
                        </div>
                    </button>
                </li>
            @endforeach
        </ul>
    @elseif ($date === null)
        <div class="card">
            <div class="mb-4 flex items-center justify-between">
                <button type="button" wire:click="moveMonth(-1)" class="btn-icon" aria-label="{{ __('booking.book.previous_month') }}"><x-svg-icon name="chevron-left" /></button>
                <h2 class="text-lg font-bold">{{ ucfirst($monthStart->locale(app()->getLocale())->translatedFormat('F Y')) }}</h2>
                <button type="button" wire:click="moveMonth(1)" class="btn-icon" aria-label="{{ __('booking.book.next_month') }}"><x-svg-icon name="chevron-right" /></button>
            </div>
            <div class="grid grid-cols-7 gap-1.5 text-center text-sm" role="grid" aria-label="{{ __('booking.book.calendar') }}">
                @foreach (range(1, 7) as $wd)
                    <div class="pb-1 text-xs font-bold text-slate-500 uppercase" role="columnheader">{{ mb_substr(__('scheduling.weekdays.'.$wd), 0, 3) }}</div>
                @endforeach
                @for ($i = 1; $i < $monthStart->dayOfWeekIso; $i++)<div></div>@endfor
                @for ($d = $monthStart; $d->month === $monthStart->month; $d = $d->addDay())
                    @php($key = $d->format('Y-m-d'))
                    @php($state = $days[$key] ?? null)
                    @if ($state === A::AVAILABLE || $state === A::FULL)
                        <button type="button" wire:click="chooseDate('{{ $key }}')" role="gridcell"
                            aria-label="{{ $d->format('d/m') }}: {{ __('booking.day_states.'.$state) }}"
                            @class(['relative flex aspect-square flex-col items-center justify-center rounded-xl font-bold transition',
                                'bg-brand-600 text-white shadow-lift hover:bg-brand-700' => $state === A::AVAILABLE,
                                'bg-gold-100 text-gold-700 hover:bg-gold-200' => $state === A::FULL,
                                'ring-2 ring-gold-400 ring-offset-2' => $key === $today])>
                            {{ $d->day }}
                        </button>
                    @else
                        <div role="gridcell" aria-label="{{ $d->format('d/m') }}{{ $state ? ': '.__('booking.day_states.'.$state) : '' }}"
                            @class(['flex aspect-square items-center justify-center rounded-xl',
                                'text-slate-300' => $key < $today || $state === A::PAST,
                                'bg-slate-100 text-slate-400 line-through' => $state === A::CLOSED,
                                'text-slate-500' => $key >= $today && $state !== A::PAST && $state !== A::CLOSED,
                                'ring-2 ring-gold-400' => $key === $today])>
                            {{ $d->day }}
                        </div>
                    @endif
                @endfor
            </div>
            <ul class="mt-4 flex flex-wrap gap-x-4 gap-y-2 text-xs text-slate-600" aria-label="{{ __('booking.book.legend') }}">
                <li class="flex items-center gap-1.5"><span class="size-3 rounded bg-brand-600"></span>{{ __('booking.day_states.available') }}</li>
                <li class="flex items-center gap-1.5"><span class="size-3 rounded bg-gold-100 ring-1 ring-gold-300"></span>{{ __('booking.day_states.full') }}</li>
                <li class="flex items-center gap-1.5"><span class="size-3 rounded bg-slate-100"></span>{{ __('booking.day_states.closed') }}</li>
            </ul>
        </div>
    @elseif ($summary === null)
        <h2 class="section-title">{{ ucfirst(\Carbon\CarbonImmutable::parse($date)->locale(app()->getLocale())->translatedFormat('l d F')) }}</h2>
        <x-status />
        @if ($error)
            <div role="alert" class="alert-error"><x-svg-icon name="warning" class="size-5 shrink-0" /><p>{{ $error }}</p></div>
        @endif
        <ul class="space-y-3">
            @forelse ($slots as $slot)
                @php($taken = max(0, ($slot['capacity'] ?? 0) - $slot['free']))
                <li class="card flex flex-wrap items-center gap-4">
                    <div class="flex w-16 shrink-0 flex-col items-center rounded-2xl bg-brand-50 py-2 text-brand-700">
                        <x-svg-icon name="clock" class="size-4" />
                        <span class="text-lg font-extrabold tabular-nums">{{ $slot['time'] }}</span>
                    </div>
                    <div class="min-w-0 flex-1">
                        @if (! empty($slot['instructor']))
                            <p class="flex items-center gap-1 text-sm font-semibold text-slate-700"><x-svg-icon name="user" class="size-4" />{{ $slot['instructor'] }}</p>
                        @endif
                        <p class="mt-1 text-sm text-slate-600">
                            @if ($slot['mine']) <span class="badge-green"><x-svg-icon name="check-circle" class="size-3.5" />{{ __('booking.book.already_mine') }}</span>
                            @elseif ($slot['state'] === A::AVAILABLE) {{ trans_choice('booking.book.free_seats', $slot['free'], ['count' => $slot['free']]) }}
                            @else <span class="badge-gold">{{ __('booking.day_states.'.$slot['state']) }}</span> @endif
                        </p>
                        @if (! empty($slot['capacity']))
                            <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-slate-100" role="presentation">
                                <div @class(['h-full rounded-full', 'bg-brand-600' => $slot['free'] > 0, 'bg-gold-400' => $slot['free'] <= 0]) style="width: {{ min(100, (int) round($taken / max(1, $slot['capacity']) * 100)) }}%"></div>
                            </div>
                        @endif
                    </div>
                    <div class="w-full sm:w-auto">
                        @if ($slot['state'] === A::AVAILABLE && ! $slot['mine'])
                            <button type="button" wire:click="chooseSession('{{ $slot['public_id'] }}')" class="btn-primary w-full sm:w-auto">{{ __('booking.book.select') }}</button>
                        @elseif ($slot['my_position'] !== null)
                            <div class="flex items-center justify-between gap-3 text-sm sm:flex-col sm:items-end">
                                <span class="badge-brand">{{ __('booking.waitlist.your_position', ['position' => $slot['my_position']]) }}</span>
                                <button type="button" wire:click="leaveWaitlist('{{ $slot['public_id'] }}')" class="btn-ghost min-h-0 px-2 py-1">{{ __('booking.waitlist.leave') }}</button>
                            </div>
                        @elseif ($slot['state'] === A::FULL && ! $slot['mine'] && $slot['waitlist_open'])
                            <button type="button" wire:click="joinWaitlist('{{ $slot['public_id'] }}')" class="btn-secondary w-full flex-col gap-0 sm:w-auto">
                                {{ __('booking.waitlist.join') }}
                                <span class="text-xs font-medium text-slate-500">{{ trans_choice('booking.waitlist.waiting', $slot['waiting'], ['count' => $slot['waiting']]) }}</span>
                            </button>
                        @endif
                    </div>
                </li>
            @empty
                <li class="card py-8 text-center text-slate-600">{{ __('booking.book.no_sessions') }}</li>
            @endforelse
        </ul>
    @else
        <div class="card space-y-5">
            <h2 class="text-xl font-bold">{{ __('booking.book.confirm_title') }}</h2>
            <dl class="divide-y divide-slate-100 rounded-2xl bg-slate-50 px-4 text-sm">
                <div class="flex justify-between gap-4 py-3"><dt class="text-slate-500">{{ __('catalog.service.label') }}</dt><dd class="text-right font-bold">{{ $service->name }}</dd></div>
                <div class="flex justify-between gap-4 py-3"><dt class="text-slate-500">{{ __('booking.fields.when') }}</dt><dd class="text-right font-bold">{{ ucfirst($summary['when']->locale(app()->getLocale())->translatedFormat('l d/m/Y H:i')) }}</dd></div>
                <div class="flex justify-between gap-4 py-3"><dt class="text-slate-500">{{ __('scheduling.fields.instructor') }}</dt><dd class="text-right font-bold">{{ $summary['session']->instructor->fullName() }}</dd></div>
                <div class="flex justify-between gap-4 py-3"><dt class="text-slate-500">{{ __('booking.fields.cost') }}</dt><dd class="text-right font-bold">{{ __('booking.book.cost', ['credits' => $summary['cost']]) }}</dd></div>
            </dl>
            <p class="flex items-start gap-2 text-sm text-slate-600"><x-svg-icon name="info" class="size-5 shrink-0 text-brand-600" />{{ __('booking.book.cancel_until', ['time' => $summary['deadline']->format('d/m H:i')]) }}</p>
            @if (! $summary['payable'])
                <div role="alert" class="alert-warning"><x-svg-icon name="warning" class="size-5 shrink-0" /><p>{{ __((string) $summary['rejection']) }} <a href="{{ route('app.membership') }}" class="font-bold underline">{{ __('membership.mine.nav') }}</a></p></div>
            @endif
            @if ($error)
                <div role="alert" class="alert-error"><x-svg-icon name="warning" class="size-5 shrink-0" /><p>{{ $error }}</p></div>
            @endif
            <x-form.checkbox name="remind">{{ __('booking.book.remind') }}</x-form.checkbox>
            <button type="button" wire:click="confirm" wire:loading.attr="disabled" @disabled(! $summary['payable']) class="btn-primary w-full py-3 text-base">
                <x-svg-icon name="check-circle" />{{ __('booking.book.confirm') }}
            </button>
        </div>
    @endif
</section>
