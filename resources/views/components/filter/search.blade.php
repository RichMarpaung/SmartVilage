@props([
    'placeholder' => 'Cari data...',
    'label' => 'Cari data',
    'loadingTarget' => null,
    'wrapperClass' => '',
])

<label class="relative block min-w-0 {{ $wrapperClass }}">
    <span class="sr-only">{{ $label }}</span>
    <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-stone-400" />
    <input
        type="search"
        aria-label="{{ $label }}"
        placeholder="{{ $placeholder }}"
        {{ $attributes->class('h-11 w-full rounded-2xl border border-stone-200 bg-white pl-10 pr-9 text-sm font-medium text-stone-700 outline-none transition placeholder:text-stone-400 focus:border-emerald-400 focus:ring-4 focus:ring-emerald-100') }}
    >
    @isset($after)
        {{ $after }}
    @elseif($loadingTarget)
        <span wire:loading wire:target="{{ $loadingTarget }}" class="absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 animate-spin rounded-full border-2 border-emerald-200 border-t-emerald-600"></span>
    @endif
</label>
