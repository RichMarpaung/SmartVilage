@props(['padding' => 'p-5 sm:p-6'])

<div {{ $attributes->class('rounded-[1.7rem] border border-white/80 bg-white/90 shadow-lg shadow-emerald-950/5 backdrop-blur '.$padding) }}>
    {{ $slot }}
</div>
