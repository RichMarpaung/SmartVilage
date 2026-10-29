<div>
    @if ($notice)
        <p role="status" class="mb-4 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ $notice }}</p>
    @endif
    <section wire:poll.30s.visible class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/90 shadow-lg shadow-emerald-950/5 backdrop-blur">
        <div class="p-5 sm:p-6">
            <h2 class="text-2xl font-bold tracking-tight text-stone-900">Registrasi Masyarakat</h2>
            <p class="mt-1 text-sm text-stone-500">Periksa foto KTP dan data penduduk sebelum mengaktifkan akun.</p>
        </div>
        <x-filter.bar>
            <x-filter.summary :total="$total" :from="$total ? ($page - 1) * 10 + 1 : 0" :to="min($page * 10, $total)" noun="pendaftaran" />
        </x-filter.bar>
        <x-filter.bar>
            <x-filter.search wire:model.live.debounce.300ms="search" placeholder="Cari nama atau NIK..." label="Cari pendaftaran" loading-target="search" />
            <x-filter.select wire:model.live="statusFilter" label="Filter status">
                <option value="">Semua status</option>
                <option value="PENDING">Terkirim</option>
                <option value="REVIEWING">Sedang diperiksa</option>
                <option value="CORRECTION">Perlu perbaikan</option>
                <option value="APPROVED">Disetujui</option>
                <option value="REJECTED">Ditolak</option>
            </x-filter.select>
        </x-filter.bar>
        <div class="overflow-x-auto border-t border-stone-100">
            <table class="w-full min-w-[42rem]">
                <thead><tr class="bg-stone-50/70 text-left text-xs font-bold uppercase tracking-[0.12em] text-stone-500">
                    <th class="px-5 py-3">Penduduk</th><th class="px-5 py-3">Desa</th><th class="px-5 py-3">Tanggal</th><th class="px-5 py-3">Status</th><th class="px-5 py-3 text-right">Aksi</th>
                </tr></thead>
                <tbody>
                    @forelse ($rows as $row)
                        <tr class="border-t border-stone-100 transition hover:bg-emerald-50/50 even:bg-stone-50/40">
                            <td class="px-5 py-4"><p class="font-semibold text-stone-800">{{ $row->resident?->full_name }}</p><p class="text-xs text-stone-500">NIK {{ $row->resident?->nik }}</p></td>
                            <td class="px-5 py-4 text-sm text-stone-600">{{ $row->village?->name }}</td>
                            <td class="px-5 py-4 text-sm text-stone-600">{{ $row->created_at->format('d/m/Y H:i') }}</td>
                            <td class="px-5 py-4 text-sm text-stone-600">{{ ['PENDING' => 'Terkirim', 'REVIEWING' => 'Sedang diperiksa', 'CORRECTION' => 'Perlu perbaikan', 'APPROVED' => 'Disetujui', 'REJECTED' => 'Ditolak'][$row->status] ?? $row->status }}</td>
                            <td class="px-5 py-4 text-right"><x-button variant="secondary" size="sm" wire:click="openDetail('{{ $row->uid }}')">Lihat detail</x-button></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-16 text-center"><span class="mx-auto grid h-16 w-16 place-items-center rounded-3xl bg-emerald-50 text-emerald-600"><x-icon name="users" class="h-7 w-7" /></span><p class="mt-4 font-bold text-stone-800">Belum ada pendaftaran</p><p class="mt-1 text-sm text-stone-500">Pendaftaran masyarakat akan muncul di sini.</p></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="flex items-center justify-between border-t border-stone-100 px-5 py-4">
            <p class="text-sm text-stone-500">Halaman {{ $page }} dari {{ $lastPage }}</p>
            <div class="flex gap-2"><x-button variant="secondary" size="sm" wire:click="previousPage" :disabled="$page <= 1">Sebelumnya</x-button><x-button variant="secondary" size="sm" wire:click="nextPage" :disabled="$page >= $lastPage">Berikutnya</x-button></div>
        </div>
    </section>

    @if ($selected)
        <x-modal maxWidth="max-w-xl" class="flex max-h-[90vh] flex-col overflow-hidden" aria-labelledby="registration-review-title">
            <div class="flex items-start justify-between border-b border-stone-100 px-6 py-5">
                <div><h3 id="registration-review-title" class="text-xl font-bold text-stone-800">Detail Pendaftaran</h3><p class="mt-1 text-sm text-stone-500">{{ $selected->resident?->full_name }} · {{ $selected->village?->name }}</p></div>
                <x-button variant="ghost" size="sm" wire:click="closeDetail" aria-label="Tutup"><x-icon name="close" class="h-5 w-5" /></x-button>
            </div>
            <div class="min-h-0 space-y-4 overflow-y-auto px-6 py-5 text-sm">
                <div class="grid gap-3 sm:grid-cols-2">
                    <p><span class="block text-stone-500">NIK penduduk</span><span class="font-semibold">{{ $selected->resident?->nik }}</span></p>
                    <p><span class="block text-stone-500">Nomor KK</span><span class="font-semibold">{{ $selected->resident?->family_card_number }}</span></p>
                    <p><span class="block text-stone-500">Email akun</span><span class="font-semibold">{{ $selected->user?->email }}</span></p>
                    <p><span class="block text-stone-500">NIK terbaca dari foto</span><span class="font-semibold">{{ $selected->ocr_nik ?: 'Tidak terbaca, periksa manual' }}</span></p>
                </div>
                <a href="{{ route('citizen-registration.ktp', $selected->uid) }}" target="_blank" rel="noopener noreferrer" class="inline-flex text-sm font-semibold text-emerald-700 underline">Buka foto KTP</a>
                <p class="rounded-xl bg-emerald-50 p-3 text-emerald-900">Status pendaftaran akun: <strong>{{ ['PENDING' => 'Terkirim', 'REVIEWING' => 'Sedang diperiksa', 'CORRECTION' => 'Perlu perbaikan', 'APPROVED' => 'Disetujui', 'REJECTED' => 'Ditolak'][$selected->status] ?? $selected->status }}</strong>.</p>
                @if ($selected->status === 'CORRECTION')
                    <p class="text-stone-600">Persetujuan data penduduk tidak otomatis menyetujui akun. Jika perbaikan sudah selesai, klik Periksa ulang perbaikan, periksa foto KTP dan data penduduk, lalu setujui pendaftaran akun.</p>
                    @error('decision')<p role="alert" class="text-rose-600">{{ $message }}</p>@enderror
                @endif
                @if ($selected->review_note)<p class="rounded-xl bg-stone-50 p-3 text-stone-600">Catatan sebelumnya: {{ $selected->review_note }}</p>@endif
                @if (in_array($selected->status, ['PENDING', 'REVIEWING'], true))
                    <label class="block"><span class="mb-2 block font-semibold text-stone-700">Catatan untuk warga</span><x-textarea wire:model="reviewNote" rows="3" placeholder="Wajib jika meminta perbaikan atau menolak" />@error('reviewNote')<span role="alert" class="mt-2 block text-rose-600">{{ $message }}</span>@enderror</label>
                    @error('decision')<p role="alert" class="text-rose-600">{{ $message }}</p>@enderror
                @endif
            </div>
            <div class="flex flex-wrap justify-end gap-2 border-t border-stone-100 bg-stone-50 px-6 py-4">
                @if (in_array($selected->status, ['PENDING', 'REVIEWING'], true))
                    @if ($selected->status === 'PENDING')<x-button variant="secondary" size="sm" wire:click="decide('REVIEWING')">Mulai periksa</x-button>@endif
                    <x-button variant="warning" size="sm" wire:click="decide('CORRECTION')">Minta perbaikan</x-button>
                    <x-button variant="danger" size="sm" wire:click="decide('REJECTED')">Tolak</x-button>
                    <x-button size="sm" wire:click="decide('APPROVED')">Setujui</x-button>
                @elseif ($selected->status === 'CORRECTION')
                    <x-button variant="secondary" wire:click="closeDetail">Tutup</x-button>
                    <x-button wire:click="decide('REVIEWING')">Periksa ulang perbaikan</x-button>
                @else
                    <x-button variant="secondary" wire:click="closeDetail">Tutup</x-button>
                @endif
            </div>
        </x-modal>
    @endif
</div>
