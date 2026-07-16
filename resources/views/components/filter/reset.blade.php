@props(['label' => 'Reset'])

<button type="button" {{ $attributes->class('inline-flex h-11 cursor-pointer items-center justify-center gap-2 rounded-2xl border border-stone-200 bg-stone-50 px-4 text-sm font-semibold text-stone-600 transition hover:bg-stone-100') }}>
    <x-icon name="close" class="h-4 w-4" /> {{ $label }}
</button>
