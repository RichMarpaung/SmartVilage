@props(['options', 'value', 'property', 'label' => 'Filter kategori'])

<div role="group" aria-label="{{ $label }}" {{ $attributes->class('flex flex-wrap gap-2') }}>
    @foreach($options as $optionValue => $optionLabel)
        <button
            type="button"
            wire:click="$set('{{ $property }}', '{{ $optionValue }}')"
            @class([
                'cursor-pointer rounded-xl px-3.5 py-2 text-xs font-bold transition',
                'bg-emerald-600 text-white shadow-md shadow-emerald-700/15' => $value === $optionValue,
                'border border-stone-200 bg-white text-stone-600 hover:bg-stone-50' => $value !== $optionValue,
            ])
        >{{ $optionLabel }}</button>
    @endforeach
</div>
