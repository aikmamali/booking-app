@props(['message' => null])

@php($text = $message ?? session('status'))
@if ($text)
    <div role="status" class="alert-info mb-4">
        <x-svg-icon name="check-circle" class="size-5 shrink-0 text-brand-600" />
        <p>{{ $text }}</p>
    </div>
@endif
