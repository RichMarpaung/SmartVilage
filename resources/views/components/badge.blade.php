@props(['tone' => 'emerald'])

@php
    $tones = [
        'emerald' => 'bg-emerald-50 text-emerald-700 ring-emerald-100',
        'sky' => 'bg-sky-50 text-sky-700 ring-sky-100',
        'amber' => 'bg-amber-50 text-amber-700 ring-amber-100',
        'rose' => 'bg-rose-50 text-rose-700 ring-rose-100',
        'stone' => 'bg-stone-100 text-stone-500 ring-stone-200/70',
    ];
@endphp

<span {{ $attributes->class('inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold ring-1 '.($tones[$tone] ?? $tones['emerald'])) }}>
    {{ $slot }}
</span>
