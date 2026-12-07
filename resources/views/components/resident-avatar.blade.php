@props([
    'resident' => null,
    'size' => 'md',
])

@php
    $dimensions = match ($size) {
        'lg' => 'h-16 w-16 rounded-2xl text-xl',
        'xl' => 'h-20 w-20 rounded-2xl text-2xl sm:h-24 sm:w-24',
        default => 'h-10 w-10 rounded-xl text-sm',
    };

    $canShowPhoto = $resident !== null
        && ! empty($resident->photo_path)
        && auth()->user()?->hasPermission('population.view');

    $initial = strtoupper(substr((string) ($resident?->full_name ?? 'A'), 0, 1));
@endphp

@if ($canShowPhoto)
    <img
        src="{{ route('residents.photo', $resident->uid) }}"
        alt="Foto {{ $resident->full_name }}"
        loading="lazy"
        {{ $attributes->merge(['class' => "{$dimensions} shrink-0 object-cover ring-1 ring-stone-200"]) }}
    >
@else
    <span {{ $attributes->merge(['class' => "grid {$dimensions} shrink-0 place-items-center bg-emerald-50 font-bold text-emerald-700 ring-1 ring-emerald-100"]) }}>
        {{ $initial }}
    </span>
@endif
