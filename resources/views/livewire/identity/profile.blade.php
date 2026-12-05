<div class="mx-auto max-w-2xl space-y-6">
    <div class="flex items-center gap-4">
        <span class="flex size-14 items-center justify-center rounded-2xl bg-brand-600 text-xl font-extrabold text-white">{{ mb_substr(auth()->user()?->first_name ?? '', 0, 1) }}{{ mb_substr(auth()->user()?->last_name ?? '', 0, 1) }}</span>
        <div>
            <h1 class="page-title">{{ __('identity.profile.title') }}</h1>
            <p class="text-slate-600">{{ auth()->user()?->email }}</p>
        </div>
    </div>
    <x-status />
    <div class="card"><livewire:identity.edit-profile-form /></div>
    <div class="card"><livewire:communication.notification-preferences-form /></div>
    <div class="card"><livewire:identity.change-password-form /></div>
    <livewire:identity.delete-account-form />
</div>
