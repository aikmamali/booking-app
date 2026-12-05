<x-auth-card :title="__('identity.login.title')" :subtitle="__('app.auth.login_subtitle')">
    <x-status />
    <form wire:submit="login" class="space-y-4" novalidate>
        <x-form.input name="email" type="email" :label="__('identity.fields.email')" autocomplete="email" required />
        <x-form.input name="password" type="password" :label="__('identity.fields.password')" autocomplete="current-password" required />
        <div class="flex items-center justify-between gap-3">
            <x-form.checkbox name="remember">{{ __('identity.login.remember') }}</x-form.checkbox>
            <a href="{{ route('app.password.request') }}" class="text-sm font-semibold text-brand-600 hover:text-brand-700">{{ __('identity.forgot.link') }}</a>
        </div>
        <x-form.button class="w-full! py-3 text-base">{{ __('identity.login.submit') }}</x-form.button>
    </form>
    <x-slot:footer>
        <p>{{ __('identity.login.no_account') }} <a href="{{ route('app.register') }}" class="font-bold text-brand-600 hover:text-brand-700">{{ __('identity.register.title') }}</a></p>
    </x-slot:footer>
</x-auth-card>
