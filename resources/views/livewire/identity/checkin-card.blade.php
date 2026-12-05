<section class="mx-auto max-w-sm space-y-5">
    <h1 class="page-title text-center">{{ __('identity.card.title') }}</h1>
    <x-status :message="$status" />

    <div class="hero relative overflow-hidden rounded-3xl p-6 text-center text-white shadow-lift">
        <img src="/images/mark.svg" alt="" class="pointer-events-none absolute -bottom-8 -left-6 h-40 w-auto -rotate-12 opacity-20">
        <img src="/images/logo-white.svg" alt="{{ __('app.name') }}" class="mx-auto h-16 w-auto">
        <p class="mt-4 text-xl font-extrabold">{{ $user->fullName() }}</p>
        <div class="mx-auto mt-5 w-64 rounded-2xl bg-white p-4 shadow-card" role="img" aria-label="{{ __('identity.card.qr_label') }}">{!! $qr !!}</div>
        <p class="mt-4 text-sm text-brand-100">{{ __('identity.card.hint') }}</p>
    </div>

    @if ($confirmingReissue)
        <div class="alert-warning flex-col">
            <p>{{ __('identity.card.reissue_warning') }}</p>
            <div class="flex gap-2">
                <button type="button" wire:click="reissue" class="btn-primary">{{ __('identity.card.reissue_confirm') }}</button>
                <button type="button" wire:click="$set('confirmingReissue', false)" class="btn-secondary">{{ __('booking.book.back') }}</button>
            </div>
        </div>
    @else
        <p class="text-center"><button type="button" wire:click="$set('confirmingReissue', true)" class="btn-ghost"><x-svg-icon name="refresh" />{{ __('identity.card.reissue') }}</button></p>
    @endif
</section>
