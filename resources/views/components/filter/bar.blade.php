@props(['layout' => 'toolbar'])

@php
    $layoutClass = match ($layout) {
        'population' => 'grid gap-3 sm:grid-cols-2 xl:grid-cols-[minmax(16rem,1fr)_12rem_14rem_12rem]',
        'accounts' => 'grid gap-3 lg:grid-cols-[minmax(16rem,1fr)_14rem_12rem_auto]',
        default => 'flex flex-wrap items-center justify-between gap-3',
    };
@endphp

<div {{ $attributes->class('border-t border-stone-100 px-5 py-3.5 sm:px-6 '.$layoutClass) }}>
    {{ $slot }}
</div>
