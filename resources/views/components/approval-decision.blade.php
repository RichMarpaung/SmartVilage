@props(['review', 'canVerify' => false, 'canApprove' => false])

@if($review->status === 'PENDING' && $canVerify)
    <div class="border-t border-stone-100 bg-sky-50/60 p-5">
        <div class="mb-3"><p class="font-bold text-sky-900">Apakah diperlukan persetujuan Kepala Desa?</p><p class="mt-1 text-xs leading-5 text-sky-700">Terbitkan langsung jika kewenangan telah didelegasikan kepada Kasi, atau teruskan kepada Kepala Desa untuk persetujuan akhir.</p></div>
        <label><span class="mb-2 block text-sm font-bold text-stone-700">Alasan diteruskan <span class="font-normal text-stone-400">(wajib jika diajukan ke Kepala Desa)</span></span><x-textarea rows="2" wire:model="approvalReason" placeholder="Contoh: Dokumen memerlukan tanda tangan Kepala Desa" />@error('approvalReason')<span class="mt-1 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
    </div>
    <div class="flex flex-wrap justify-end gap-3 border-t border-stone-100 p-5"><x-button variant="secondary" wire:click="closeReview">Batal</x-button><x-button variant="danger" wire:click="reject">Tolak</x-button><x-button variant="soft" wire:click="verifyAndIssue"><x-icon name="check" class="h-4 w-4" /> Verifikasi & Terbitkan</x-button><x-button wire:click="verifyAndForward"><x-icon name="arrow-right" class="h-4 w-4" /> Ajukan ke Kepala Desa</x-button></div>
@elseif($review->status === 'VERIFIED' && $canApprove)
    <div class="border-t border-stone-100 bg-amber-50/70 p-5"><p class="text-xs font-bold uppercase tracking-wide text-amber-700">Alasan memerlukan persetujuan Kepala Desa</p><p class="mt-2 text-sm leading-6 text-amber-900">{{ $review->approval_reason }}</p><p class="mt-2 text-xs text-amber-700/75">Diverifikasi oleh {{ $review->verifier?->name ?? 'Kasi Pemerintahan' }}{{ $review->verified_at ? ' · '.$review->verified_at->translatedFormat('d F Y, H:i') : '' }}</p></div>
    <div class="flex flex-wrap justify-end gap-3 border-t border-stone-100 p-5"><x-button variant="secondary" wire:click="closeReview">Batal</x-button><x-button variant="danger" wire:click="reject">Tolak</x-button><x-button wire:click="approve"><x-icon name="check" class="h-4 w-4" /> Setujui & Terbitkan Surat</x-button></div>
@endif
