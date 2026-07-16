@props(['total', 'from' => null, 'to' => null, 'noun' => 'data'])

<p {{ $attributes->class('text-sm text-stone-500') }}>
    <span class="font-bold tabular-nums text-stone-700">{{ number_format($total, 0, ',', '.') }}</span> {{ $noun }}
    @if($from !== null && $to !== null)
        <span class="text-stone-300">·</span>
        menampilkan {{ number_format($from, 0, ',', '.') }}–{{ number_format($to, 0, ',', '.') }}
    @endif
</p>
