@php use App\View\Format; use App\Modules\Membership\Enums\MembershipStatus; @endphp
<section class="space-y-6">
    <h1 class="page-title">{{ __('membership.mine.title') }}</h1>

    @forelse ($memberships as $membership)
        @php
            $balance = $balances[$membership->id];
            $total = (float) $membership->credits->toDecimal();
            $left = (float) $balance->toDecimal();
            $pct = $total > 0 ? (int) round(min(100, $left / $total * 100)) : 0;
            $active = $membership->status === MembershipStatus::Active;
        @endphp
        <article class="space-y-4" aria-labelledby="membership-{{ $membership->public_id }}">
            {{-- The pack as a card: what is left at a glance. --}}
            <div @class(['relative overflow-hidden rounded-3xl p-6 text-white shadow-lift', 'hero' => $active, 'bg-slate-500' => ! $active])>
                <img src="/images/mark.svg" alt="" class="pointer-events-none absolute -top-6 -right-4 h-40 w-auto rotate-12 opacity-25">
                <div class="flex items-start justify-between gap-3">
                    <h2 id="membership-{{ $membership->public_id }}" class="text-lg font-bold">{{ $membership->package_name }}</h2>
                    <span class="badge bg-white/20 text-white">{{ $membership->status->label() }}</span>
                </div>
                <p class="mt-6 text-sm text-white/80">{{ __('membership.fields.balance') }}</p>
                <p class="text-5xl font-extrabold tabular-nums">{{ Format::credits($balance) }}<span class="text-xl font-semibold text-white/70"> / {{ Format::credits($membership->credits) }}</span></p>
                <div class="mt-4 h-2 overflow-hidden rounded-full bg-white/20" role="progressbar" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100" aria-label="{{ __('membership.fields.balance') }}">
                    <div class="h-full rounded-full bg-gold-400" style="width: {{ $pct }}%"></div>
                </div>
                <p class="mt-3 text-sm text-white/80">{{ Format::date($membership->starts_on) }} – {{ Format::date($membership->ends_on) }}</p>
            </div>

            @if ($membership->status === MembershipStatus::Frozen && $membership->frozen_until !== null)
                <div class="alert-info"><x-svg-icon name="info" class="size-5 shrink-0" /><p>{{ __('membership.mine.frozen_until', ['date' => Format::date($membership->frozen_until)]) }}</p></div>
            @endif

            <details class="card group">
                <summary class="flex cursor-pointer list-none items-center justify-between font-bold">
                    {{ __('membership.ledger.title') }}
                    <x-svg-icon name="chevron-right" class="size-5 text-slate-400 transition group-open:rotate-90" />
                </summary>
                <ul class="mt-3 divide-y divide-slate-100 text-sm">
                    @foreach ($membership->transactions as $entry)
                        <li class="flex items-center justify-between gap-3 py-2.5">
                            <span>
                                <span class="block font-semibold">{{ $entry->type->label() }}</span>
                                <span class="text-xs text-slate-500">{{ $entry->created_at->setTimezone(app(\App\Shared\BusinessTime::class)->timezone())->format('d/m/Y H:i') }}</span>
                            </span>
                            <span class="text-right">
                                <span @class(['block font-bold tabular-nums', 'text-emerald-700' => $entry->amount->isPositive(), 'text-slate-700' => ! $entry->amount->isPositive()])>{{ ($entry->amount->isPositive() ? '+' : '').Format::credits($entry->amount) }}</span>
                                <span class="text-xs text-slate-500">{{ __('membership.ledger.balance_after') }} {{ Format::credits($entry->balance_after) }}</span>
                            </span>
                        </li>
                    @endforeach
                </ul>
            </details>
        </article>
    @empty
        <div class="card flex flex-col items-center gap-3 py-10 text-center">
            <span class="flex size-12 items-center justify-center rounded-2xl bg-gold-100 text-gold-700"><x-svg-icon name="ticket" class="size-6" /></span>
            <p class="font-semibold text-slate-700">{{ __('membership.mine.empty') }}</p>
        </div>
    @endforelse

    <livewire:communication.trainer-notes />
</section>
