{{-- Statistik "Sekilas Desa": teks emerald gelap menyatu di atas foto, tanpa kartu.
     Dipakai dua kali di portal-login: kolom kiri (desktop) dan bawah kartu login (mobile). --}}
<div class="flex w-full flex-col gap-5 text-emerald-950 sm:w-fit sm:flex-row sm:items-center sm:gap-4">
    <div class="sm:w-52 sm:shrink-0">
        <p class="font-semibold">Sekilas Desa</p>
        <p class="text-xs leading-snug text-emerald-900/60">Akumulasi seluruh desa terdaftar.</p>
        {{-- Status sinkron: pill ringkas satu baris --}}
        <p class="mt-2 inline-flex w-fit items-center gap-1.5 whitespace-nowrap rounded-full bg-white/60 px-2.5 py-1 text-[0.65rem] font-medium text-emerald-800 ring-1 ring-inset ring-emerald-900/15 backdrop-blur-sm">
            <span class="relative flex h-1.5 w-1.5 shrink-0">
                <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-500 opacity-60"></span>
                <span class="relative inline-flex h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
            </span>
            Tersinkron · {{ $villageSummary['updated_at'] }}
        </p>
    </div>
    <div class="grid flex-1 grid-cols-2 gap-x-4 gap-y-5 sm:grid-cols-4 sm:gap-x-0 sm:gap-y-4">
        @foreach ($villageSummary['items'] as $summaryItem)
            <div class="sm:border-l sm:border-emerald-900/20 sm:px-5">
                <p class="text-4xl font-extrabold leading-none tracking-tight text-emerald-700 tabular-nums drop-shadow-[0_1px_1px_rgba(255,255,255,0.65)]"
                   x-data="{ shown: 0, target: {{ $summaryItem['value'] }} }"
                   x-init="const start = performance.now();
                           const step = (t) => {
                               const p = Math.min((t - start) / 900, 1);
                               shown = Math.round(target * (1 - Math.pow(1 - p, 3)));
                               if (p < 1) requestAnimationFrame(step);
                           };
                           requestAnimationFrame(step)"
                   x-text="shown.toLocaleString('id-ID')">{{ number_format($summaryItem['value'], 0, ',', '.') }}</p>
                <p class="mt-1.5 text-[0.8rem] font-medium text-emerald-900/70">{{ $summaryItem['label'] }}</p>
            </div>
        @endforeach
    </div>
</div>
