{{-- Ornamen "desa": pemandangan bukit sawah berundak + rumah + pohon kelapa.
     Dekoratif murni (pointer-events-none), tint emerald lembut, memudar ke atas
     agar menyatu dengan sidebar. Mengisi ruang bawah sidebar. --}}
<div class="pointer-events-none relative -mx-4 -mb-4 mt-2 shrink-0 overflow-hidden" aria-hidden="true">
    <svg viewBox="0 0 288 150" preserveAspectRatio="xMidYMax slice" fill="none" class="h-[9.5rem] w-full">
        {{-- Gunung latar --}}
        <path d="M-10 150 L58 74 L104 118 L150 66 L214 128 L288 82 V150 Z" fill="#10b981" fill-opacity="0.08" />

        {{-- Bukit sawah berundak (terasering) kiri + garis kontur --}}
        <path d="M-10 150 Q54 96 128 118 V150 Z" fill="#059669" fill-opacity="0.12" />
        <path d="M6 128 Q60 110 110 122" stroke="#047857" stroke-opacity="0.18" stroke-width="1.4" stroke-linecap="round" />
        <path d="M0 136 Q58 120 116 130" stroke="#047857" stroke-opacity="0.15" stroke-width="1.4" stroke-linecap="round" />
        <path d="M-4 144 Q56 130 120 139" stroke="#047857" stroke-opacity="0.12" stroke-width="1.4" stroke-linecap="round" />

        {{-- Pohon kelapa --}}
        <path d="M212 150 C210 128 208 112 205 96" stroke="#047857" stroke-opacity="0.35" stroke-width="2.4" stroke-linecap="round" />
        <path d="M205 95 Q188 88 176 94" stroke="#059669" stroke-opacity="0.32" stroke-width="2.2" stroke-linecap="round" />
        <path d="M205 95 Q192 80 182 74" stroke="#059669" stroke-opacity="0.32" stroke-width="2.2" stroke-linecap="round" />
        <path d="M205 95 Q222 88 234 94" stroke="#059669" stroke-opacity="0.32" stroke-width="2.2" stroke-linecap="round" />
        <path d="M205 95 Q220 80 230 74" stroke="#059669" stroke-opacity="0.32" stroke-width="2.2" stroke-linecap="round" />
        <path d="M205 95 Q206 82 208 74" stroke="#059669" stroke-opacity="0.32" stroke-width="2.2" stroke-linecap="round" />

        {{-- Rumah desa (atap pelana) --}}
        <path d="M150 150 V120 H186 V150 Z" fill="#059669" fill-opacity="0.20" />
        <path d="M143 121 L168 102 L193 121 Z" fill="#047857" fill-opacity="0.30" />
        <rect x="163" y="130" width="10" height="20" rx="1" fill="#065f46" fill-opacity="0.28" />

        {{-- Tanah depan --}}
        <path d="M-10 150 Q100 132 180 138 T298 134 V150 Z" fill="#10b981" fill-opacity="0.14" />
    </svg>
    {{-- Fade atas agar ornamen menyatu ke sidebar --}}
    <span class="absolute inset-x-0 top-0 h-14 bg-gradient-to-b from-white/85 to-transparent"></span>
</div>
