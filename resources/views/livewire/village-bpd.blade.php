<div class="space-y-5">
    <section class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/90 shadow-lg shadow-emerald-950/5">
        <div class="p-5 sm:p-6">
            <span class="inline-flex rounded-full bg-emerald-50 px-3 py-1 text-[.62rem] font-bold uppercase tracking-[.14em] text-emerald-700">Administrasi Desa</span>
            <h2 class="mt-2 text-2xl font-bold">Badan Permusyawaratan Desa (BPD)</h2>
            <p class="mt-1 text-sm text-stone-500">Struktur organisasi dan registrasi keanggotaan BPD beserta SK pengangkatan.</p>
        </div>
        <div class="flex gap-1 overflow-x-auto border-t border-stone-100 px-4 pt-3 sm:px-6">
            @foreach(['structure' => 'Struktur BPD', 'register' => 'Registrasi Anggota BPD'] as $key => $label)
                <button type="button" wire:click="setTab('{{ $key }}')" class="shrink-0 rounded-t-xl px-4 py-2.5 text-sm font-bold {{ $tab === $key ? 'bg-emerald-600 text-white' : 'text-stone-500 hover:bg-stone-50' }}">{{ $label }}</button>
            @endforeach
        </div>
    </section>

    @if ($tab === 'structure')
        <livewire:village-officials mode="bpd_structure" scope-tab="bpd" :key="'bpd-structure'" />
    @else
        <livewire:village-officials mode="register" scope-tab="bpd" :key="'bpd-register'" />
    @endif
</div>
