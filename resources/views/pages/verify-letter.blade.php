<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verifikasi Surat Resmi — {{ $title }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-stone-50 font-sans text-stone-800 antialiased selection:bg-emerald-500 selection:text-white">
    <div class="mx-auto max-w-xl px-4 py-8 sm:py-12">
        <div class="overflow-hidden rounded-3xl border border-stone-200/80 bg-white shadow-xl shadow-stone-200/50">
            <!-- Header Status -->
            <div class="p-6 sm:p-8 text-center {{ $isSigned ? 'bg-gradient-to-b from-emerald-50 to-white' : 'bg-gradient-to-b from-amber-50 to-white' }}">
                <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-2xl {{ $isSigned ? 'bg-emerald-600 text-white shadow-lg shadow-emerald-600/30 ring-4 ring-emerald-100' : 'bg-amber-500 text-white shadow-lg ring-4 ring-amber-100' }}">
                    @if($isSigned)
                        <svg class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                    @else
                        <svg class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" x2="12" y1="8" y2="12"/><line x1="12" x2="12.01" y1="16" y2="16"/></svg>
                    @endif
                </div>

                @if($isSigned)
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-100 px-3 py-1 text-xs font-extrabold uppercase tracking-wider text-emerald-800">
                        Surat Resmi Terverifikasi
                    </span>
                    <h1 class="mt-3 text-xl font-bold text-stone-900 sm:text-2xl">{{ $title }}</h1>
                    <p class="mt-1 font-mono text-xs font-semibold text-stone-500">No. {{ $number }}</p>
                    <p class="mx-auto mt-3 max-w-md rounded-xl bg-emerald-50/90 px-3.5 py-2 text-xs font-medium leading-relaxed text-emerald-800 ring-1 ring-emerald-200/70">
                        Surat ini <strong>benar berasal dan diterbitkan secara resmi</strong> melalui aplikasi <strong>Smart Village</strong>.
                    </p>
                @else
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-100 px-3 py-1 text-xs font-extrabold uppercase tracking-wider text-amber-800">
                        Dokumen Belum Disahkan
                    </span>
                    <h1 class="mt-3 text-xl font-bold text-stone-900 sm:text-2xl">{{ $title }}</h1>
                    <p class="mt-1 font-mono text-xs font-semibold text-stone-500">No. {{ $number }}</p>
                    <p class="mx-auto mt-3 max-w-md rounded-xl bg-amber-50/90 px-3.5 py-2 text-xs font-medium leading-relaxed text-amber-800 ring-1 ring-amber-200/70">
                        Surat ini tercatat pada sistem <strong>Smart Village</strong>, namun masih dalam tahap draf atau menunggu pengesahan resmi.
                    </p>
                @endif
            </div>

            <!-- Content Details (Detail Surat Saja, Tanpa Lampiran Dokumen) -->
            <div class="border-t border-stone-100 px-6 py-5 sm:px-8">
                <p class="mb-2 text-[11px] font-bold uppercase tracking-wider text-stone-400">Detail Surat</p>
                <dl class="divide-y divide-stone-100 text-sm">
                    @if(!empty($letterCode) || !empty($classificationCode))
                        <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4">
                            <dt class="font-medium text-stone-500">Kode Jenis Surat</dt>
                            <dd class="mt-1 font-mono text-xs font-bold text-stone-800 sm:col-span-2 sm:mt-0">
                                {{ $letterCode ?? '-' }}
                                @if(!empty($classificationCode))
                                    <span class="font-normal text-stone-400"> · Klas. {{ $classificationCode }}</span>
                                @endif
                            </dd>
                        </div>
                    @endif

                    @if(!empty($subjectMatter) && mb_strtolower(trim($subjectMatter)) !== mb_strtolower(trim($title)))
                        <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4">
                            <dt class="font-medium text-stone-500">Perihal</dt>
                            <dd class="mt-1 font-semibold text-stone-800 sm:col-span-2 sm:mt-0">
                                {{ $subjectMatter }}
                            </dd>
                        </div>
                    @endif

                    <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4">
                        <dt class="font-medium text-stone-500">Instansi Penerbit</dt>
                        <dd class="mt-1 font-bold text-stone-800 sm:col-span-2 sm:mt-0">
                            Pemerintah {{ ucfirst($village?->type ?? 'Desa') }} {{ $village?->name ?? 'Desa' }}<br>
                            <span class="text-xs font-normal text-stone-500">
                                Kec. {{ $village?->district?->name ?? '-' }}, {{ $village?->district?->regency?->name ?? '-' }}
                            </span>
                        </dd>
                    </div>

                    <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4">
                        <dt class="font-medium text-stone-500">Nama Pemohon / Subjek</dt>
                        <dd class="mt-1 font-bold text-stone-800 sm:col-span-2 sm:mt-0">
                            {{ $subject }}
                            @if($subjectIdentifier)
                                <span class="block text-xs font-mono font-normal text-stone-500">NIK: {{ \App\Support\SensitiveData::maskIdentifier($subjectIdentifier) }}</span>
                            @endif
                        </dd>
                    </div>

                    <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4">
                        <dt class="font-medium text-stone-500">Tanggal Terbit</dt>
                        <dd class="mt-1 font-semibold text-stone-800 sm:col-span-2 sm:mt-0">
                            {{ $date ? \App\Support\LocalTime::display($date)->translatedFormat('d F Y') : '-' }}
                        </dd>
                    </div>

                    <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4">
                        <dt class="font-medium text-stone-500">Penandatangan</dt>
                        <dd class="mt-1 font-bold text-stone-800 sm:col-span-2 sm:mt-0">
                            {{ $signerName }}<br>
                            <span class="text-xs font-normal text-stone-500">{{ $signerPosition }}</span>
                        </dd>
                    </div>

                    @if($isSigned && $signedAt)
                        <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4">
                            <dt class="font-medium text-stone-500">Waktu Pengesahan TTE</dt>
                            <dd class="mt-1 font-mono text-xs font-semibold text-emerald-700 sm:col-span-2 sm:mt-0">
                                {{ \App\Support\LocalTime::display($signedAt)->translatedFormat('d F Y, H:i:s') }} WITA
                            </dd>
                        </div>
                    @endif

                    <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4">
                        <dt class="font-medium text-stone-500">ID Verifikasi</dt>
                        <dd class="mt-1 font-mono text-xs text-stone-600 sm:col-span-2 sm:mt-0">{{ $uid }}</dd>
                    </div>
                </dl>
            </div>

            <!-- Footer Assurance -->
            <div class="border-t border-stone-100 bg-stone-50/70 p-6 sm:p-8 text-center text-xs leading-5 text-stone-500">
                <div class="mx-auto flex h-8 w-8 items-center justify-center rounded-full bg-emerald-50 text-emerald-600 mb-2">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="18" height="18" x="3" y="3" rx="2"/><path d="m9 12 2 2 4-4"/></svg>
                </div>
                <p class="font-bold text-stone-700">Tanda Tangan Elektronik & Verifikasi Resmi</p>
                <p class="mt-0.5">Dokumen ini diterbitkan secara sah dan tersimpan pada arsip persuratan digital aplikasi Smart Village.</p>
            </div>
        </div>

        <p class="mt-6 text-center text-xs text-stone-400">
            &copy; {{ date('Y') }} Smart Village · Layanan Administrasi Pemerintahan Desa
        </p>
    </div>
</body>
</html>
