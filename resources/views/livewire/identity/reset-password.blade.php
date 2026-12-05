<x-auth-card :title="$heading">
    <form wire:submit="save" class="space-y-4" novalidate>
        <x-form.input name="email" type="email" :label="__('identity.fields.email')" autocomplete="email" required />
        <x-form.input name="password" type="password" :label="__('identity.fields.new_password')" autocomplete="new-password" :hint="__('identity.fields.password_hint')" required />
        <x-form.input name="password_confirmation" type="password" :label="__('identity.fields.password_confirmation')" autocomplete="new-password" required />
        <x-form.button class="w-full! py-3 text-base">{{ __('identity.reset.submit') }}</x-form.button>
    </form>
</x-auth-card>
