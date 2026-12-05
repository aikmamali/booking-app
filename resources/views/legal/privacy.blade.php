<x-layouts.app :title="__('identity.legal.privacy')">
    <article class="space-y-4">
        <h1 class="page-title">{{ __('identity.legal.privacy') }}</h1>
        <p class="rounded-md border border-gold-300 bg-gold-50 px-3 py-2 text-sm text-gold-900" role="note">{{ __('identity.legal.draft_notice') }}</p>
        <p class="text-sm text-slate-600">{{ __('identity.legal.version', ['version' => app(\App\Modules\Identity\Settings\IdentitySettings::class)->terms_version]) }}</p>
        <p>{{ __('identity.legal.privacy_body') }}</p>
    </article>
</x-layouts.app>
