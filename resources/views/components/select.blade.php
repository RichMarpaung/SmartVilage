@props(['disabled' => false])

<div class="relative">
    <select @disabled($disabled) {{ $attributes->class('h-12 w-full appearance-none rounded-2xl border border-stone-200 bg-white px-4 pr-11 text-sm font-medium text-stone-700 outline-none transition focus:border-emerald-400 focus:ring-4 focus:ring-emerald-100') }}>
        {{ $slot }}
    </select>
    <span class="pointer-events-none absolute right-3 top-1/2 grid h-7 w-7 -translate-y-1/2 place-items-center rounded-xl bg-stone-50 text-stone-500">
        <x-icon name="chevron-right" class="h-4 w-4 rotate-90" />
    </span>
</div>
