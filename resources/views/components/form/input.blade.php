@props(['name', 'label', 'type' => 'text', 'autocomplete' => null, 'hint' => null, 'required' => false])

<div>
    <label for="{{ $name }}" class="label">
        {{ $label }}@if ($required)<span aria-hidden="true" class="text-brand-600"> *</span>@endif
    </label>
    <input
        id="{{ $name }}"
        type="{{ $type }}"
        wire:model="{{ $name }}"
        @if ($autocomplete) autocomplete="{{ $autocomplete }}" @endif
        @if ($required) required aria-required="true" @endif
        @if ($hint) aria-describedby="{{ $name }}-hint" @endif
        @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror
        {{ $attributes->merge(['class' => 'input']) }}
    >
    @if ($hint)
        <p id="{{ $name }}-hint" class="mt-1.5 text-xs text-slate-500">{{ $hint }}</p>
    @endif
    @error($name)
        <p id="{{ $name }}-error" class="mt-1.5 text-sm font-medium text-red-700">{{ $message }}</p>
    @enderror
</div>
