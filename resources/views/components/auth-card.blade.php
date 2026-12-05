@props(['title', 'subtitle' => null])
{{-- Shared frame for the sign-in, sign-up and password pages. --}}
<section class="mx-auto max-w-md">
    <div class="mb-6 text-center">
        <img src="/images/logo.svg" alt="{{ __('app.name') }}" class="mx-auto h-24 w-auto">
        <h1 class="mt-6 text-2xl font-extrabold tracking-tight">{{ $title }}</h1>
        @if ($subtitle)<p class="mt-1 text-slate-600">{{ $subtitle }}</p>@endif
    </div>
    <div class="card p-6 sm:p-8">
        {{ $slot }}
    </div>
    @isset($footer)
        <div class="mt-6 space-y-2 text-center text-sm text-slate-600">{{ $footer }}</div>
    @endisset
</section>
