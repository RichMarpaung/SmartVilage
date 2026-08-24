@props(['maxWidth' => 'max-w-2xl'])

<div class="fixed inset-0 z-50 grid place-items-center bg-emerald-950/45 p-4 backdrop-blur-sm" role="presentation">
    <div role="dialog" aria-modal="true" tabindex="-1" x-data x-init="$nextTick(() => $el.focus())" {{ $attributes->class('w-full '.$maxWidth.' rounded-[1.6rem] bg-white shadow-2xl shadow-emerald-950/20 outline-none focus:ring-4 focus:ring-emerald-300/50') }}>
        {{ $slot }}
    </div>
</div>
