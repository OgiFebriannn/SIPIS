@props(['name', 'label', 'type' => 'text'])

<div class="grid gap-1.5">
    <label for="{{ $name }}" class="text-sm font-medium">{{ $label }}</label>
    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}"
           {{ $attributes->class(['rounded-md border border-stone-300 bg-white px-3 py-2 disabled:bg-stone-100']) }}>
</div>
