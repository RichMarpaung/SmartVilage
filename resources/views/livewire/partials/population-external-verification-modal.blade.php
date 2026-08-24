@if($externalVerificationOpen && $detailResident)
    <div class="fixed inset-0 z-50 grid place-items-center bg-emerald-950/45 p-4 backdrop-blur-sm">
        <form wire:submit="saveExternalVerification" class="w-full max-w-xl overflow-hidden rounded-[1.6rem] bg-white shadow-2xl shadow-emerald-950/20">
            <div class="flex items-start justify-between gap-4 border-b border-stone-100 p-5 sm:p-6">
                <div><p class="text-xs font-bold uppercase tracking-[0.15em] text-emerald-700">Verifikasi Eksternal Manual</p><h3 class="mt-1 text-xl font-bold text-stone-900">Catat hasil Dukcapil</h3><p class="mt-1 text-sm text-stone-500">{{ $detailResident->full_name }} · status ini terpisah dari verifikasi desa.</p></div>
                <button type="button" wire:click="closeExternalVerification" class="grid h-9 w-9 cursor-pointer place-items-center rounded-xl text-stone-400 hover:bg-stone-100"><x-icon name="close" /></button>
            </div>
            <div class="space-y-4 p-5 sm:p-6">
                <label><span class="mb-2 block text-sm font-bold text-stone-700">Hasil Pemeriksaan</span><x-select wire:model="externalVerificationStatus"><option value="MATCHED">Data sesuai</option><option value="NOT_MATCHED">Data tidak sesuai</option><option value="PENDING">Menunggu hasil</option></x-select>@error('externalVerificationStatus')<span class="mt-1 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                <label><span class="mb-2 block text-sm font-bold text-stone-700">Nomor Referensi Dukcapil</span><x-input wire:model="externalVerificationReference" placeholder="Isi nomor tiket/dokumen bila tersedia" />@error('externalVerificationReference')<span class="mt-1 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                <label><span class="mb-2 block text-sm font-bold text-stone-700">Bukti Resmi</span><input type="file" wire:model="externalVerificationEvidence" accept="application/pdf,image/jpeg,image/png,image/webp" class="block w-full rounded-2xl border border-stone-200 bg-white p-3 text-sm text-stone-600"><p class="mt-1 text-xs text-stone-500">PDF atau gambar, maksimal 5 MB. Nomor referensi atau bukti wajib tersedia.</p>@error('externalVerificationEvidence')<span class="mt-1 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                <label><span class="mb-2 block text-sm font-bold text-stone-700">Catatan</span><x-textarea rows="3" wire:model="externalVerificationNotes" placeholder="Ringkasan hasil pemeriksaan" />@error('externalVerificationNotes')<span class="mt-1 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
            </div>
            <div class="flex justify-end gap-3 border-t border-stone-100 p-5"><x-button variant="secondary" wire:click="closeExternalVerification">Batal</x-button><x-button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="saveExternalVerification,externalVerificationEvidence">Simpan Hasil</x-button></div>
        </form>
    </div>
@endif
