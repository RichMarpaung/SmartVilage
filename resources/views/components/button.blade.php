@props([
    'variant' => 'primary',
    'size' => 'md',
    'type' => 'button',
    'href' => null,
    'disabled' => false,
])

@php
    $base = 'group inline-flex cursor-pointer items-center justify-center gap-2 font-semibold transition disabled:cursor-not-allowed disabled:opacity-45';

    $variants = [
        'primary' => 'bg-emerald-600 text-white shadow-lg shadow-emerald-700/20 hover:bg-emerald-700',
        'secondary' => 'border border-stone-200 bg-white text-stone-700 hover:bg-stone-50',
        'soft' => 'border border-stone-200 bg-white text-stone-600 hover:border-emerald-200 hover:bg-emerald-50 hover:text-emerald-800',
        'warning' => 'border border-amber-100 bg-amber-50 text-amber-700 hover:bg-amber-100',
        'danger' => 'border border-rose-100 bg-rose-50 text-rose-600 hover:bg-rose-100',
        'ghost' => 'text-stone-600 hover:bg-stone-100/70 hover:text-stone-900',
    ];

    $sizes = [
        'sm' => 'rounded-xl px-3 py-1.5 text-xs',
        'md' => 'rounded-2xl px-5 py-2.5 text-sm',
    ];

    $classes = trim($base.' '.($variants[$variant] ?? $variants['primary']).' '.($sizes[$size] ?? $sizes['md']));
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" @disabled($disabled) {{ $attributes->class($classes) }}>
        {{ $slot }}
    </button>
@endif
