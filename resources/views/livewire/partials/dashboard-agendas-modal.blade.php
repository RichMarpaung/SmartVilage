@if($dashboardAgendasOpen)
    <x-modal maxWidth="max-w-3xl" class="flex max-h-[calc(100vh-2rem)] flex-col overflow-hidden" aria-labelledby="dashboard-agenda-title">
        <header class="flex items-start justify-between gap-4 border-b border-stone-100 p-5">
            <div><p class="text-xs font-bold uppercase tracking-wider text-emerald-700">Agenda Desa</p><h3 id="dashboard-agenda-title" class="mt-1 text-xl font-bold text-stone-900">{{ $dashboardAgendaDetail?->title ?? 'Agenda Mendatang' }}</h3></div>
            <x-button variant="ghost" size="sm" wire:click="closeDashboardAgendas" aria-label="Tutup agenda"><x-icon name="close" class="h-5 w-5" /></x-button>
        </header>
        <div class="min-h-0 space-y-4 overflow-y-auto p-5">
            @if($dashboardAgendaDetail)
                <dl class="grid gap-4 text-sm sm:grid-cols-2">
                    @foreach([
                        'Jenis agenda' => $dashboardAgendaDetail->typeLabel(),
                        'Asal agenda' => $dashboardAgendaDetail->ownerLabel(),
                        'Mulai' => $dashboardAgendaDetail->starts_at->translatedFormat('d F Y · H:i'),
                        'Selesai' => $dashboardAgendaDetail->ends_at?->translatedFormat('d F Y · H:i') ?? 'Belum ditentukan',
                        'Lokasi' => $dashboardAgendaDetail->location ?: 'Belum ditentukan',
                        'Penanggung jawab' => $dashboardAgendaDetail->responsibleUser?->name ?? 'Belum ditentukan',
                    ] as $label => $value)
                        <div class="rounded-2xl bg-stone-50 p-4"><dt class="text-xs font-bold uppercase text-stone-500">{{ $label }}</dt><dd class="mt-1 font-semibold text-stone-800">{{ $value }}</dd></div>
                    @endforeach
                </dl>
                <section class="rounded-2xl border border-stone-100 p-4"><h4 class="font-bold text-stone-800">Keterangan</h4><p class="mt-2 whitespace-pre-line text-sm text-stone-600">{{ $dashboardAgendaDetail->description ?: 'Belum ada keterangan tambahan.' }}</p></section>
                @if($dashboardAgendaDetail->outcome)<section class="rounded-2xl bg-emerald-50 p-4"><h4 class="font-bold text-emerald-800">Hasil kegiatan</h4><p class="mt-2 whitespace-pre-line text-sm text-emerald-900">{{ $dashboardAgendaDetail->outcome }}</p></section>@endif
            @else
                @forelse($dashboardAgendaList as $agenda)
                    <button type="button" wire:click="showDashboardAgenda('{{ $agenda->uid }}')" class="w-full rounded-2xl border border-stone-100 bg-stone-50 p-4 text-left transition hover:bg-emerald-50">
                        <span class="block font-bold text-stone-900">{{ $agenda->title }}</span>
                        <span class="mt-1 block text-sm text-stone-600">{{ $agenda->starts_at->translatedFormat('d M Y · H:i') }} · {{ $agenda->location ?: 'Lokasi belum ditentukan' }}</span>
                        <span class="mt-1 block text-xs font-semibold text-emerald-700">{{ $agenda->ownerLabel() }} · Lihat detail</span>
                    </button>
                @empty
                    <div class="py-8 text-center"><x-icon name="calendar" class="mx-auto h-10 w-10 text-stone-300" /><p class="mt-3 font-bold text-stone-800">Belum ada agenda mendatang</p><p class="mt-1 text-sm text-stone-500">Agenda yang sudah dijadwalkan untuk wilayah Anda akan tampil di sini.</p></div>
                @endforelse
            @endif
        </div>
        <footer class="flex flex-wrap items-center justify-between gap-3 border-t border-stone-100 p-5">
            @if($dashboardAgendaDetail)
                <x-button variant="secondary" wire:click="showUpcomingAgendas">Semua agenda mendatang</x-button>
            @else
                <p class="text-sm text-stone-500">Halaman {{ $dashboardAgendaList->currentPage() }} dari {{ $dashboardAgendaList->lastPage() }}</p>
                <div class="flex gap-2"><x-button variant="secondary" size="sm" wire:click="$set('dashboardAgendaPage', {{ max(1, $dashboardAgendaPage - 1) }})" :disabled="$dashboardAgendaPage <= 1">Sebelumnya</x-button><x-button variant="secondary" size="sm" wire:click="$set('dashboardAgendaPage', {{ $dashboardAgendaPage + 1 }})" :disabled="!$dashboardAgendaList->hasMorePages()">Berikutnya</x-button></div>
            @endif
            <x-button wire:click="closeDashboardAgendas">Tutup</x-button>
        </footer>
    </x-modal>
@endif
