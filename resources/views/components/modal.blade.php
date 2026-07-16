@props(['maxWidth' => 'max-w-2xl'])

<div class="fixed inset-0 z-50 grid place-items-center bg-emerald-950/45 p-4 backdrop-blur-sm">
    <div {{ $attributes->class('w-full '.$maxWidth.' rounded-[1.6rem] bg-white shadow-2xl shadow-emerald-950/20') }}>
        {{ $slot }}
    </div>
</div>
