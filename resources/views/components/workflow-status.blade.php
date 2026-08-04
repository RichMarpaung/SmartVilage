@props([
    'status',
    'context' => 'generic',
    'label' => null,
    'tooltip' => null,
    'assignee' => null,
    'tone' => null,
    'compact' => false,
    'focusable' => true,
])

@php
    $meta = \App\Support\WorkflowStatus::resolve(
        (string) $status,
        (string) $context,
        $label ? (string) $label : null,
        $tooltip ? (string) $tooltip : null,
        $assignee ? (string) $assignee : null,
    );
    $tones = [
        'emerald' => 'bg-emerald-50 text-emerald-700 ring-emerald-100',
        'sky' => 'bg-sky-50 text-sky-700 ring-sky-100',
        'amber' => 'bg-amber-50 text-amber-700 ring-amber-100',
        'rose' => 'bg-rose-50 text-rose-700 ring-rose-100',
        'stone' => 'bg-stone-100 text-stone-600 ring-stone-200/70',
    ];
    $resolvedTone = $tone ?: $meta['tone'];
    $statusTipId = 'status-tip-'.\Illuminate\Support\Str::random(10);
@endphp

<span
    x-data="{ statusTipOpen: false }"
    @mouseenter="statusTipOpen = true"
    @mouseleave="statusTipOpen = false"
    @focusin="statusTipOpen = true"
    @focusout="statusTipOpen = false"
    @keydown.escape="statusTipOpen = false"
    class="relative inline-flex max-w-full"
>
    <span
        @if($focusable) tabindex="0" @endif
        aria-label="{{ $meta['label'] }}. {{ $meta['tooltip'] }}"
        aria-describedby="{{ $statusTipId }}"
        {{ $attributes->class([
            'inline-flex max-w-full items-center gap-1 rounded-full font-bold ring-1 ring-inset outline-none transition focus:ring-2 focus:ring-emerald-400 focus:ring-offset-1',
            $compact ? 'px-2 py-1 text-[0.65rem]' : 'px-2.5 py-1 text-xs',
            $tones[$resolvedTone] ?? $tones['stone'],
        ]) }}
    >
        <span class="truncate">{{ $meta['label'] }}</span>
        <span aria-hidden="true" class="text-[0.62rem] opacity-60">ⓘ</span>
    </span>

    <span
        id="{{ $statusTipId }}"
        role="tooltip"
        x-cloak
        x-show="statusTipOpen"
        x-transition.opacity.duration.150ms
        class="pointer-events-none absolute right-0 z-50 rounded-xl bg-stone-900 px-3 py-2 text-left text-xs font-medium leading-5 text-white shadow-xl"
        style="bottom: calc(100% + 0.5rem); width: max-content; max-width: min(20rem, calc(100vw - 2rem)); white-space: normal;"
    >
        {{ $meta['tooltip'] }}
        <span class="absolute right-5 top-full border-4 border-transparent border-t-stone-900"></span>
    </span>
</span>
