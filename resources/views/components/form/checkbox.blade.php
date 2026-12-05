@props(['name'])

<div>
    <label class="flex cursor-pointer items-start gap-3 text-sm text-slate-700">
        <input type="checkbox" id="{{ $name }}" wire:model="{{ $name }}" class="mt-0.5 size-5 shrink-0 rounded-md border-slate-300 accent-brand-600"
            @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror>
        <span>{{ $slot }}</span>
    </label>
    @error($name)
        <p id="{{ $name }}-error" class="mt-1.5 text-sm font-medium text-red-700">{{ $message }}</p>
    @enderror
</div>
