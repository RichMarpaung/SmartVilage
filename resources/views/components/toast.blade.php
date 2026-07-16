@props([
    'notice' => null,
    'error' => null,
    'seq' => 0,
    'successTitle' => 'Berhasil',
    'errorTitle' => 'Gagal',
    'width' => 'w-[min(26rem,calc(100vw-2rem))]',
    'timeout' => 4500,
])

@if ($notice || $error)
    {{-- wire:key ikut $seq: tiap notifikasi baru (termasuk pesan identik berulang) membuat
         elemen baru sehingga x-init & timer auto-dismiss dijalankan ulang. --}}
    <div wire:key="toast-{{ $seq }}"
         x-data="{ show: true }"
         x-init="setTimeout(() => show = false, {{ (int) $timeout }})"
         x-show="show"
         x-cloak
         x-transition:enter="transition duration-300 ease-out"
         x-transition:enter-start="translate-x-4 opacity-0"
         x-transition:enter-end="translate-x-0 opacity-100"
         x-transition:leave="transition duration-200 ease-in"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed right-4 top-24 z-50 {{ $width }} rounded-2xl border bg-white p-4 shadow-2xl shadow-emerald-950/10 {{ $error ? 'border-rose-100' : 'border-emerald-100' }}">
        <div class="flex gap-3">
            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl {{ $error ? 'bg-rose-50 text-rose-600' : 'bg-emerald-50 text-emerald-700' }}">
                <x-icon :name="$error ? 'alert' : 'check'" class="h-5 w-5" />
            </span>
            <div class="min-w-0 flex-1">
                <p class="text-sm font-bold {{ $error ? 'text-rose-700' : 'text-emerald-800' }}">{{ $error ? $errorTitle : $successTitle }}</p>
                <p class="mt-1 text-sm font-medium text-stone-600">{{ $error ?: $notice }}</p>
                {{ $slot }}
            </div>
            <button type="button" @click="show = false" class="grid h-7 w-7 shrink-0 cursor-pointer place-items-center rounded-lg text-stone-400 transition hover:bg-stone-100 hover:text-stone-600" aria-label="Tutup notifikasi">
                <x-icon name="close" class="h-4 w-4" />
            </button>
        </div>
    </div>
@endif
