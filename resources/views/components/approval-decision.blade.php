@props(['review', 'canVerify' => false, 'canApprove' => false])
@php($workflow = app(\App\Support\LetterWorkflow::class))
<div class="border-t border-stone-100 bg-sky-50/60 p-5">
    <x-letter-workflow-progress :source="$review" />
    @error('workflow')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>@enderror
    @if($review->status === 'PENDING')<p class="mt-3 text-sm text-sky-900">Verifikasi memeriksa kebenaran data dan kelengkapan berkas. Surat belum terbit sampai penandatangan menyelesaikan tugasnya.</p>@else<p class="mt-3 text-sm text-sky-900">Pastikan isi surat benar. Tindakan ini mencatat tanda tangan Anda dan menerbitkan surat dengan QR yang terhubung ke akun Anda, jika tersedia.</p>@endif
</div>
<div class="flex flex-wrap justify-end gap-3 border-t border-stone-100 p-5">
    <x-button variant="secondary" wire:click="closeReview">Batal</x-button>
    @if($workflow->canAct(auth()->user(), $review, $review->status === 'PENDING' ? 'verify' : 'sign'))
        <x-button variant="danger" wire:click="reject">Kembalikan untuk Perbaikan</x-button>
        @if($review->status === 'PENDING')<x-button wire:click="verifyAndForward">Verifikasi & Lanjutkan</x-button>
        @else<x-button wire:click="approve" wire:confirm="Setujui isi surat, catat tanda tangan Anda, dan terbitkan surat ini?">Setujui & Tanda Tangani</x-button>@endif
    @endif
</div>
