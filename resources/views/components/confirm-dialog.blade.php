@props([
    'action',
    'title' => 'Konfirmasi tindakan',
    'message' => 'Apakah Anda yakin ingin melanjutkan tindakan ini?',
    'confirmLabel' => 'Konfirmasi',
    'cancelLabel' => 'Batal',
    'variant' => 'danger',
    'icon' => null,
    'loadingTarget' => null,
])

@php
    $dialogIcon = $icon ?? match ($variant) {
        'primary' => 'check',
        'warning' => 'alert',
        default => 'alert',
    };
    $iconClasses = match ($variant) {
        'primary' => 'bg-emerald-50 text-emerald-600 ring-emerald-100',
        'warning' => 'bg-amber-50 text-amber-600 ring-amber-100',
        default => 'bg-rose-50 text-rose-600 ring-rose-100',
    };
    $target = $loadingTarget ?: str($action)->before('(')->toString();
@endphp

<span
    class="contents"
    x-data="{ isOpen: false }"
    x-on:keydown.escape.window="isOpen = false"
>
    <span class="contents" x-on:click.prevent.stop="isOpen = true; $nextTick(() => $refs.cancelButton.focus())">
        {{ $trigger }}
    </span>

    <template x-teleport="body">
        <div
            x-cloak
            x-show="isOpen"
            x-transition.opacity.duration.150ms
            x-trap.noscroll="isOpen"
            x-on:click.self="isOpen = false"
            class="fixed inset-0 z-[100] grid place-items-center bg-emerald-950/50 p-4 backdrop-blur-sm"
            role="dialog"
            aria-modal="true"
            aria-label="{{ $title }}"
        >
            <div
                x-show="isOpen"
                x-transition:enter="transition duration-200 ease-out"
                x-transition:enter-start="translate-y-3 scale-95 opacity-0"
                x-transition:enter-end="translate-y-0 scale-100 opacity-100"
                x-transition:leave="transition duration-150 ease-in"
                x-transition:leave-start="translate-y-0 scale-100 opacity-100"
                x-transition:leave-end="translate-y-2 scale-95 opacity-0"
                class="w-full max-w-md overflow-hidden rounded-[1.6rem] bg-white shadow-2xl shadow-emerald-950/25"
            >
                <div class="p-5 sm:p-6">
                    <div class="flex items-start gap-4">
                        <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl ring-1 ring-inset {{ $iconClasses }}">
                            <x-icon :name="$dialogIcon" class="h-5 w-5" />
                        </span>
                        <div class="min-w-0 pt-0.5">
                            <h3 class="text-lg font-bold text-stone-900">{{ $title }}</h3>
                            <p class="mt-2 text-sm leading-6 text-stone-500">{{ $message }}</p>
                        </div>
                    </div>
                </div>
                <div class="flex flex-wrap justify-end gap-3 border-t border-stone-100 bg-stone-50/60 px-5 py-4 sm:px-6">
                    <x-button x-ref="cancelButton" variant="secondary" x-on:click="isOpen = false">{{ $cancelLabel }}</x-button>
                    <x-button
                        :variant="$variant"
                        wire:click="{{ $action }}"
                        wire:loading.attr="disabled"
                        wire:target="{{ $target }}"
                        x-on:click="isOpen = false"
                    >
                        <span wire:loading.remove wire:target="{{ $target }}">{{ $confirmLabel }}</span>
                        <span wire:loading wire:target="{{ $target }}">Memproses...</span>
                    </x-button>
                </div>
            </div>
        </div>
    </template>
</span>
