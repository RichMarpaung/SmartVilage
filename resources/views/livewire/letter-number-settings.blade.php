<div class="space-y-6">
    <x-toast :notice="$notice" />
    @if(auth()->user()->scope_type !== 'village')
        <section class="rounded-[1.7rem] border border-stone-100 bg-white p-5">
            <x-searchable-select label="Desa yang diatur" search-model="villageSearch" select-action="selectVillage" :options="$villageOptions" :search-value="$villageSearch" :selected-value="$villageId" placeholder="Cari desa dalam wilayah Anda..." />
        </section>
    @endif
    <section class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/90 shadow-lg shadow-emerald-950/5">
        <header class="flex flex-wrap items-start justify-between gap-4 p-5 sm:p-6">
            <div>
                <span class="text-xs font-bold uppercase tracking-wide text-emerald-700">Pelayanan Publik</span>
                <h2 class="mt-2 text-2xl font-bold text-stone-900">Pengaturan Nomor Surat</h2>
                <p class="mt-1 text-sm text-stone-500">{{ $village?->name ?? 'Pilih desa terlebih dahulu' }} · Kode klasifikasi dan format dapat disesuaikan untuk setiap jenis surat.</p>
                @if($village)<p class="mt-2 text-sm text-stone-600">Nomor urut berikutnya tahun {{ $year }}: <strong>{{ $nextNumber }}</strong>. Urutan digunakan bersama oleh keempat layanan dan Surat Keluar.</p>@endif
            </div>
            @if($village)<x-button variant="secondary" wire:click="openSequence"><x-icon name="settings" class="h-4 w-4" /> Atur Nomor Urut</x-button>@endif
        </header>
        <x-filter.bar><x-filter.summary :total="count($rows)" :from="count($rows) ? 1 : 0" :to="count($rows)" noun="jenis surat" /></x-filter.bar>
        <x-filter.bar><x-filter.select wire:model.live="typeFilter" label="Jenis surat"><option value="">Semua jenis surat</option>@foreach($types as $type => $label)<option value="{{ $type }}">{{ $label }}</option>@endforeach</x-filter.select></x-filter.bar>
        <div class="overflow-x-auto border-t border-stone-100">
            <table class="w-full text-left text-sm">
                <thead class="bg-stone-50/70 text-xs uppercase tracking-wide text-stone-500"><tr><th class="px-5 py-3">Jenis Surat</th><th class="px-5 py-3">Kode Klasifikasi</th><th class="px-5 py-3">Contoh Nomor Berikutnya</th><th class="px-5 py-3 text-right">Aksi</th></tr></thead>
                <tbody>@forelse($rows as $row)<tr wire:key="number-{{ $villageId }}-{{ $row['type'] }}" class="border-t border-stone-100 odd:bg-stone-50/30 hover:bg-emerald-50/40"><td class="px-5 py-4 font-bold text-stone-800">{{ $row['label'] }}</td><td class="px-5 py-4">{{ $row['classification_code'] }}</td><td class="px-5 py-4 break-all font-mono text-xs">{{ $row['example'] }}</td><td class="px-5 py-4 text-right"><x-button variant="secondary" size="sm" wire:click="edit('{{ $row['type'] }}')">Atur Nomor</x-button></td></tr>
                @empty<tr><td colspan="4" class="px-5 py-16"><div class="mx-auto flex max-w-sm flex-col items-center text-center"><span class="grid h-16 w-16 place-items-center rounded-3xl bg-emerald-50 text-emerald-500"><x-icon name="settings" class="h-7 w-7" /></span><p class="mt-4 font-bold text-stone-800">Pilih desa untuk mengatur nomor surat</p><p class="mt-1 text-sm text-stone-500">Cari dan pilih desa pada kolom di atas untuk menampilkan pengaturan layanannya.</p></div></td></tr>@endforelse</tbody>
            </table>
        </div>
        <footer class="flex flex-wrap items-center justify-between gap-3 border-t border-stone-100 px-5 py-4"><p class="text-sm text-stone-500">Halaman 1 dari 1</p><div class="flex gap-2"><x-button variant="secondary" disabled>Sebelumnya</x-button><x-button variant="secondary" disabled>Berikutnya</x-button></div></footer>
    </section>
    @if($formOpen)
        <x-modal><form wire:submit="save">
            <header class="border-b border-stone-100 p-5"><h3 class="text-xl font-bold text-stone-900">Nomor {{ $types[$editingType] }}</h3></header>
            <div class="max-h-[65vh] space-y-4 overflow-y-auto p-5">
                <label class="block"><span class="mb-2 block text-sm font-bold">Kode klasifikasi</span><x-input wire:model.live.debounce.300ms="form.classification_code" maxlength="30" /><span class="text-xs text-stone-500">Sesuaikan dengan klasifikasi yang digunakan desa Anda.</span></label>
                <label class="block"><span class="mb-2 block text-sm font-bold">Format nomor surat</span><x-input wire:model.live.debounce.300ms="form.number_format" maxlength="180" /></label>
                <p class="text-xs leading-6 text-stone-500">Isian otomatis: @foreach(\App\Support\LetterNumberFormat::TOKENS as $token)<code class="mr-1 inline-block rounded bg-stone-100 px-1">{{ $token }}</code>@endforeach. Format wajib memuat nomor dan tahun. Teks lain, seperti singkatan wilayah, bisa disesuaikan.</p>
                <label class="block"><span class="mb-2 block text-sm font-bold">Jumlah digit nomor urut</span><x-select wire:model.live="form.sequence_digits">@foreach(range(1,6) as $digits)<option value="{{ $digits }}">{{ $digits }} digit</option>@endforeach</x-select></label>
                <div class="rounded-2xl bg-emerald-50 p-4"><p class="text-xs font-bold text-emerald-800">Pratinjau nomor berikutnya</p><p class="mt-2 break-all font-mono text-sm text-emerald-900">{{ $preview }}</p></div>
                <p class="text-sm text-stone-500">Nomor ditetapkan saat surat diterbitkan. Perubahan berlaku untuk penerbitan berikutnya; surat yang sudah bernomor tidak diubah.</p>
                @if($errors->any())<p role="alert" class="text-sm text-rose-600">{{ $errors->first() }}</p>@endif
            </div>
            <footer class="flex justify-end gap-2 border-t border-stone-100 p-5"><x-button type="button" variant="secondary" wire:click="$set('formOpen', false)">Batal</x-button><x-button type="submit" wire:loading.attr="disabled">Simpan</x-button></footer>
        </form></x-modal>
    @endif
    @if($sequenceOpen)
        <x-modal><form wire:submit="saveSequence">
            <header class="border-b border-stone-100 p-5"><h3 class="text-xl font-bold">Atur Nomor Urut</h3></header>
            <div class="max-h-[65vh] space-y-4 overflow-y-auto p-5">
                <label class="block"><span class="mb-2 block text-sm font-bold">Tahun</span><x-input type="number" min="2000" max="2100" wire:model.live.debounce.300ms="sequenceForm.year" /></label>
                <label class="block"><span class="mb-2 block text-sm font-bold">Nomor urut berikutnya</span><x-input type="number" min="1" max="999999999" wire:model="sequenceForm.next_number" /></label>
                <p class="text-sm text-stone-500">Gunakan untuk melanjutkan buku surat desa, misalnya mulai dari 45. Nomor harus lebih besar dari nomor terakhir. Urutan ini dipakai bersama oleh keempat layanan dan Surat Keluar, lalu mulai dari 1 pada tahun baru jika belum diatur.</p>
                @if($errors->any())<p role="alert" class="text-sm text-rose-600">{{ $errors->first() }}</p>@endif
            </div>
            <footer class="flex justify-end gap-2 border-t border-stone-100 p-5"><x-button type="button" variant="secondary" wire:click="$set('sequenceOpen', false)">Batal</x-button><x-button type="submit" wire:loading.attr="disabled">Simpan Nomor Urut</x-button></footer>
        </form></x-modal>
    @endif
</div>
