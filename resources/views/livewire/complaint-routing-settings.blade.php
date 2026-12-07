<div>
    <x-toast :notice="$notice" />
    <section class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/90 shadow-lg shadow-emerald-950/5">
        <div class="flex flex-wrap items-start justify-between gap-4 p-5 sm:p-6">
            <div><h2 class="text-2xl font-bold text-stone-900">Pengaturan Tujuan & SLA</h2><p class="mt-1.5 text-sm text-stone-500">Atur kategori, tipe, dan penerima sesuai tupoksi untuk setiap desa. Satu kategori dapat diteruskan ke beberapa penerima.</p></div>
            @if($villageId)<x-button wire:click="openCreate">Tambah Pengaturan</x-button>@endif
        </div>
        <x-filter.bar><x-filter.summary :total="$rules->total()" :from="$rules->firstItem()" :to="$rules->lastItem()" noun="pengaturan" /></x-filter.bar>
        <x-filter.bar layout="population">
            <x-filter.search wire:model.live.debounce.300ms="search" placeholder="Cari kategori..." label="Cari kategori" />
            <x-filter.select wire:model.live="urgencyFilter" label="Tipe pengaduan"><option value="">Semua tipe</option><option value="NORMAL">Normal</option><option value="EMERGENCY">Darurat</option></x-filter.select>
            <x-searchable-select compact label="Desa" search-model="villageSearch" select-action="selectVillage" :options="$villageOptions" :search-value="$villageSearch" :selected-value="$villageId" placeholder="Cari desa..." />
        </x-filter.bar>
        <div class="overflow-x-auto"><table class="w-full text-left text-sm">
            <thead class="bg-stone-50/70 text-xs uppercase tracking-wide text-stone-500"><tr><th class="px-5 py-3">Kategori / Tipe</th><th class="px-5 py-3">Penerima</th><th class="px-5 py-3">SLA</th><th class="px-5 py-3">Status</th><th class="px-5 py-3 text-right">Aksi</th></tr></thead>
            <tbody>@forelse($rules as $rule)
                <tr wire:key="route-{{ $rule->uid }}" class="border-t border-stone-100 odd:bg-stone-50/30 hover:bg-emerald-50/50">
                    <td class="px-5 py-3.5"><p class="font-bold text-stone-800">{{ $rule->category->name }}</p><x-badge :tone="$rule->urgency === 'EMERGENCY' ? 'rose' : 'emerald'">{{ $rule->urgency === 'EMERGENCY' ? 'Darurat' : 'Normal' }}</x-badge></td>
                    <td class="px-5 py-3.5">@foreach($rule->recipients as $recipient)<p>{{ $recipient->institution?->name ?? 'Pimpinan / Perangkat' }} · {{ $recipient->user?->name }}</p>@endforeach</td>
                    <td class="px-5 py-3.5"><p>Respons: {{ number_format($rule->response_sla_minutes, 0, ',', '.') }} menit</p><p>Penyelesaian: {{ number_format($rule->resolution_sla_minutes, 0, ',', '.') }} menit</p></td>
                    <td class="px-5 py-3.5">{{ $rule->is_active ? 'Aktif' : 'Tidak aktif' }}</td>
                    <td class="px-5 py-3.5 text-right"><x-button size="sm" variant="soft" wire:click="openEdit('{{ $rule->uid }}')">Edit</x-button></td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-5 py-16 text-center"><x-icon name="bell" class="mx-auto h-10 w-10 text-stone-300" /><h3 class="mt-3 font-bold text-stone-800">{{ $villageId ? 'Belum ada pengaturan tujuan' : 'Pilih desa terlebih dahulu' }}</h3><p class="mt-1 text-sm text-stone-500">Tentukan penerima dan SLA kategori sebelum pengaduan darurat diajukan.</p>@if($villageId)<x-button class="mt-4" wire:click="openCreate">Tambah Pengaturan</x-button>@endif</td></tr>
            @endforelse</tbody>
        </table></div>
        <footer class="flex items-center justify-between gap-3 border-t border-stone-100 px-5 py-4"><p class="text-sm text-stone-500">Halaman {{ $rules->currentPage() }} dari {{ $rules->lastPage() }}</p><div class="flex gap-2"><x-button size="sm" variant="secondary" wire:click="previousPage" :disabled="$rules->onFirstPage()">Sebelumnya</x-button><x-button size="sm" variant="secondary" wire:click="nextPage" :disabled="!$rules->hasMorePages()">Berikutnya</x-button></div></footer>
    </section>
    @if($formOpen)
        <x-modal maxWidth="max-w-4xl" class="flex max-h-[calc(100vh-2rem)] flex-col overflow-hidden">
            <header class="flex items-start justify-between gap-4 border-b border-stone-100 p-5"><div><h3 class="text-xl font-bold text-stone-900">Atur Tujuan Pengaduan</h3><p class="mt-1 text-sm text-stone-500">Darurat langsung diteruskan saat diajukan. Normal diteruskan setelah verifikasi.</p></div><x-button variant="ghost" wire:click="$set('formOpen', false)">Tutup</x-button></header>
            <form wire:submit="save" class="flex min-h-0 flex-1 flex-col">
                <div class="min-h-0 flex-1 space-y-5 overflow-y-auto p-5">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <label><span class="mb-2 block text-sm font-bold text-stone-700">Kategori</span><x-select wire:model="form.complaint_category_id" :disabled="$editingUid !== null"><option value="">Pilih kategori</option>@foreach($categories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach</x-select></label>
                        <label><span class="mb-2 block text-sm font-bold text-stone-700">Tipe pengaduan</span><x-select wire:model.live="form.urgency" :disabled="$editingUid !== null"><option value="NORMAL">Normal</option><option value="EMERGENCY">Darurat</option></x-select></label>
                        <label><span class="mb-2 block text-sm font-bold text-stone-700">Batas respons (menit)</span><x-input type="number" min="1" wire:model="form.response_sla_minutes" /></label>
                        <label><span class="mb-2 block text-sm font-bold text-stone-700">Batas penyelesaian (menit)</span><x-input type="number" min="1" wire:model="form.resolution_sla_minutes" /></label>
                        <label><span class="mb-2 block text-sm font-bold text-stone-700">Status pengaturan</span><x-select wire:model="form.is_active"><option value="1">Aktif</option><option value="0">Tidak aktif</option></x-select></label>
                    </div>
                    <section class="space-y-4 rounded-2xl border border-stone-200 p-4">
                        <h4 class="font-bold text-stone-800">Penerima sesuai tupoksi</h4><p class="text-sm text-stone-500">Pilih instansi lalu akun petugas dari instansi tersebut. Untuk petugas desa, instansi boleh dikosongkan. Ulangi untuk menambahkan penerima lain; akun harus memiliki izin tindak lanjut dan mencakup desa ini.</p>
                        <x-searchable-select label="Instansi / Dinas" search-model="institutionSearch" select-action="selectInstitution" :options="$institutionOptions" :search-value="$institutionSearch" :selected-value="$institutionId" placeholder="Cari instansi dari referensi..." />
                        <x-searchable-select label="Tambah Petugas / Operator Dinas Penerima" search-model="userSearch" select-action="selectRecipient" :options="$userOptions" :search-value="$userSearch" selected-value="" :minimum-characters="$institutionId ? 0 : 2" placeholder="Cari nama akun penerima..." />
                        @forelse($form['recipients'] ?? [] as $index => $recipient)
                            <div wire:key="recipient-{{ $recipient['user_id'] }}" class="flex items-center justify-between gap-3 rounded-xl bg-stone-50 p-3"><div><p class="text-sm font-bold text-stone-800">{{ $selectedUsers->get($recipient['user_id'])?->name }}</p><p class="text-xs text-stone-500">{{ $selectedInstitutions->get($recipient['institution_id'] ?? null)?->name ?? 'Pimpinan / Perangkat' }}</p></div><x-button type="button" variant="ghost" size="sm" wire:click="removeRecipient({{ $index }})">Hapus</x-button></div>
                        @empty<p class="text-sm text-stone-500">Belum ada penerima dipilih.</p>@endforelse
                    </section>
                    <p class="text-sm text-stone-500">SLA dihitung sejak pengaduan diajukan. Perubahan pengaturan digunakan untuk penerusan berikutnya; tugas yang sudah diteruskan tetap memakai batas waktunya.</p>
                    @foreach($errors->all() as $message)<p class="text-sm font-semibold text-rose-600">{{ $message }}</p>@endforeach
                </div>
                <footer class="flex justify-end gap-2 border-t border-stone-100 p-5"><x-button type="button" variant="secondary" wire:click="$set('formOpen', false)">Batal</x-button><x-button type="submit">Simpan Pengaturan</x-button></footer>
            </form>
        </x-modal>
    @endif
</div>
