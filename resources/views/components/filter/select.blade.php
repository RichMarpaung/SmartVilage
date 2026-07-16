@props(['label' => 'Filter data'])

<div class="relative min-w-0">
    <select aria-label="{{ $label }}" {{ $attributes->class('h-11 w-full appearance-none rounded-2xl border border-stone-200 bg-white px-4 pr-10 text-sm font-medium text-stone-700 outline-none transition focus:border-emerald-400 focus:ring-4 focus:ring-emerald-100') }}>
        {{ $slot }}
    </select>
    <x-icon name="chevron-right" class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 rotate-90 text-stone-400" />
</div>
