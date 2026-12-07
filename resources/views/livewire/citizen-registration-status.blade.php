<main class="min-h-screen bg-[#f6f3ea] px-4 py-10 text-stone-800">
    <div class="mx-auto max-w-2xl">
        <a href="{{ route('home') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-emerald-700">← Kembali ke halaman masuk</a>
        <section class="mt-6 overflow-hidden rounded-[1.7rem] border border-white/80 bg-white shadow-lg shadow-emerald-950/5">
            <div class="border-b border-stone-100 px-6 py-6">
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-emerald-700">Mata KUAAT</p>
                <h1 class="mt-2 text-2xl font-bold">Progres Pendaftaran Masyarakat</h1>
                <p class="mt-1 text-sm text-stone-500">Simpan tautan halaman ini untuk memantau pemeriksaan akun Anda.</p>
            </div>
            <div class="space-y-5 px-6 py-6">
                @if ($notice)<p role="status" class="rounded-xl bg-emerald-50 p-3 text-sm text-emerald-800">{{ $notice }}</p>@endif
                <div class="rounded-2xl border border-emerald-100 bg-emerald-50 px-5 py-4">
                    <p class="text-xs font-semibold uppercase tracking-widest text-emerald-700">Status saat ini</p>
                    <p class="mt-1 text-xl font-bold text-emerald-900">{{ ['PENDING' => 'Terkirim', 'REVIEWING' => 'Sedang diperiksa', 'CORRECTION' => 'Perlu perbaikan', 'APPROVED' => 'Disetujui', 'REJECTED' => 'Ditolak'][$registration->status] ?? $registration->status }}</p>
                    <p class="mt-1 text-sm text-emerald-800">Terakhir diperbarui {{ $registration->updated_at->format('d/m/Y H:i') }}</p>
                </div>
                <div class="grid gap-3 sm:grid-cols-4">
                    @foreach (['PENDING' => 'Terkirim', 'REVIEWING' => 'Diperiksa', 'CORRECTION' => 'Perbaikan', 'APPROVED' => 'Selesai'] as $status => $label)
                        <div class="rounded-xl border px-3 py-2 text-center text-xs font-semibold {{ $registration->status === $status ? 'border-emerald-300 bg-emerald-50 text-emerald-800' : 'border-stone-200 text-stone-500' }}">{{ $label }}</div>
                    @endforeach
                </div>
                <p class="text-sm text-stone-600">Desa: <span class="font-semibold">{{ $registration->village?->name }}</span></p>
                @if ($registration->review_note)
                    <p class="rounded-xl bg-amber-50 p-4 text-sm text-amber-900">Catatan operator: {{ $registration->review_note }}</p>
                @endif
                @if ($registration->status === 'PENDING' || $registration->status === 'REVIEWING')
                    <p class="text-sm text-stone-600">Operator desa akan memeriksa data dan foto KTP Anda. Periksa kembali halaman ini untuk melihat hasilnya.</p>
                @elseif ($registration->status === 'APPROVED')
                    <p class="text-sm text-stone-600">Akun Anda sudah aktif. Silakan masuk menggunakan email dan password yang didaftarkan.</p>
                    <x-button :href="route('home')">Masuk ke Mata KUAAT</x-button>
                @elseif ($registration->status === 'REJECTED')
                    <p class="text-sm text-stone-600">Jika membutuhkan bantuan, datang ke kantor desa/kelurahan dengan membawa KTP dan KK.</p>
                @elseif ($registration->status === 'CORRECTION')
                    <form wire:submit="resubmit" class="space-y-3 border-t border-stone-100 pt-5">
                        <x-ktp-upload-card wire:model="ktpPhoto" :photo="$ktpPhoto" label="Unggah ulang foto KTP" required />
                        <x-button type="submit" wire:loading.attr="disabled" wire:target="resubmit,ktpPhoto">Kirim perbaikan</x-button>
                    </form>
                @endif
            </div>
        </section>
    </div>
</main>
