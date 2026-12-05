<x-auth-card :title="__('identity.verify.title')" :subtitle="__('identity.verify.intro', ['email' => auth()->user()?->email])">
    <x-status :message="$status" />
    <form wire:submit="resend">
        <x-form.button class="w-full! py-3 text-base">{{ __('identity.verify.resend') }}</x-form.button>
    </form>
</x-auth-card>
