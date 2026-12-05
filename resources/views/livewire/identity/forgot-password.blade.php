<x-auth-card :title="__('identity.forgot.title')" :subtitle="__('identity.forgot.intro')">
    <x-status :message="$status" />
    <form wire:submit="send" class="space-y-4" novalidate>
        <x-form.input name="email" type="email" :label="__('identity.fields.email')" autocomplete="email" required />
        <x-form.button class="w-full! py-3 text-base">{{ __('identity.forgot.submit') }}</x-form.button>
    </form>
    <x-slot:footer>
        <p><a href="{{ route('app.login') }}" class="inline-flex items-center gap-1 font-bold text-brand-600 hover:text-brand-700"><x-svg-icon name="arrow-left" class="size-4" />{{ __('identity.login.back') }}</a></p>
    </x-slot:footer>
</x-auth-card>
