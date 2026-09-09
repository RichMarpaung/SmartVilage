<div class="space-y-6">
    <section class="rounded-[1.7rem] border border-white/80 bg-white/90 p-5 shadow-lg shadow-emerald-950/5 sm:p-6">
        <p class="text-xs font-bold uppercase tracking-[.18em] text-emerald-600">Administrasi Desa</p>
        <h2 class="mt-1 text-2xl font-bold">Audit Trail</h2>
        <p class="mt-1 text-sm text-stone-500">Jejak aktivitas read-only berdasarkan aktor, objek, aksi, waktu, role aktif, dan wilayah.</p>

        <div class="mt-5 grid gap-3 md:grid-cols-5">
            <x-filter.search wire:model.live.debounce.300ms="search" placeholder="Cari aksi atau deskripsi..." label="Cari audit trail" loading-target="search" />
            <x-filter.select wire:model.live="action" label="Filter aksi">
                <option value="">Semua aksi</option>
                @foreach($actions as $value)<option value="{{ $value }}">{{ str($value)->replace('_',' ')->headline() }}</option>@endforeach
            </x-filter.select>
            <x-filter.select wire:model.live="actorId" label="Filter aktor">
                <option value="">Semua aktor</option>
                @foreach($actors as $actor)<option value="{{ $actor->id }}">{{ $actor->name }}</option>@endforeach
            </x-filter.select>
            <x-input type="date" wire:model.live="start" aria-label="Tanggal mulai" />
            <x-input type="date" wire:model.live="end" aria-label="Tanggal selesai" />
        </div>
    </section>

    <section class="space-y-3">
        @forelse($logs as $log)
            <article class="rounded-2xl border border-white/80 bg-white/90 p-4 shadow-sm">
                <div class="flex flex-wrap justify-between gap-2">
                    <div><p class="font-bold text-stone-900">{{ str($log->action)->replace('_',' ')->headline() }}</p><p class="mt-1 text-sm text-stone-500">{{ $log->description }}</p></div>
                    <time class="text-xs text-stone-400">{{ $log->occurred_at->translatedFormat('d M Y H:i:s') }}</time>
                </div>
                <div class="mt-3 flex flex-wrap gap-2 text-[.68rem] font-bold">
                    <span class="rounded-lg bg-emerald-50 px-2 py-1 text-emerald-700">{{ $log->actor?->name ?: 'Sistem' }}</span>
                    <span class="rounded-lg bg-sky-50 px-2 py-1 text-sky-700">{{ str($log->active_role_code)->replace('_',' ')->headline() }}</span>
                    <span class="rounded-lg bg-stone-100 px-2 py-1 text-stone-600">{{ $log->village?->name ?: ($log->district ? 'Kecamatan '.$log->district->name : ($log->regency ? ($log->regency->type ?: 'Kabupaten').' '.$log->regency->name : 'Lintas wilayah')) }}</span>
                    @if($log->subject_type)<span class="rounded-lg bg-violet-50 px-2 py-1 text-violet-700">{{ class_basename($log->subject_type) }} #{{ $log->subject_id }}</span>@endif
                </div>
                @if($log->before_payload || $log->after_payload)
                    <details class="mt-3 text-xs"><summary class="cursor-pointer font-bold text-stone-500">Lihat perubahan data</summary><div class="mt-2 grid gap-2 md:grid-cols-2"><pre class="overflow-auto rounded-xl bg-stone-950 p-3 text-stone-100">{{ json_encode($log->before_payload, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE) }}</pre><pre class="overflow-auto rounded-xl bg-stone-950 p-3 text-stone-100">{{ json_encode($log->after_payload, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE) }}</pre></div></details>
                @endif
            </article>
        @empty
            <div class="rounded-2xl bg-white p-10 text-center text-stone-400">Belum ada aktivitas pada filter ini.</div>
        @endforelse
        <div>{{ $logs->links() }}</div>
    </section>
</div>
