@props([
    'photo' => null,
    'label' => 'Foto KTP',
    'errorKey' => 'ktpPhoto',
])

<label
    class="block"
    x-data="{
        uploading: false,
        compressing: false,
        uploadError: false,
        async handleFileChange(event) {
            const input = event.target;
            const file = input.files?.[0];
            if (!file || !['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
                return;
            }
            if (file.size <= 400 * 1024 || typeof createImageBitmap !== 'function') {
                return;
            }
            if (input.dataset.compressed === '1') {
                input.dataset.compressed = '';
                return;
            }
            event.stopImmediatePropagation();
            this.compressing = true;
            this.uploadError = false;
            try {
                const bitmap = await createImageBitmap(file);
                const maxDim = 1400;
                const scale = Math.min(1, maxDim / Math.max(bitmap.width, bitmap.height));
                const width = Math.max(1, Math.round(bitmap.width * scale));
                const height = Math.max(1, Math.round(bitmap.height * scale));
                const canvas = document.createElement('canvas');
                canvas.width = width;
                canvas.height = height;
                const ctx = canvas.getContext('2d');
                ctx.fillStyle = '#ffffff';
                ctx.fillRect(0, 0, width, height);
                ctx.drawImage(bitmap, 0, 0, width, height);
                bitmap.close?.();
                const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.82));
                if (blob && blob.size < file.size) {
                    const name = file.name.replace(/\.[^.]+$/, '') + '.jpg';
                    const compressed = new File([blob], name, { type: 'image/jpeg', lastModified: Date.now() });
                    const dt = new DataTransfer();
                    dt.items.add(compressed);
                    input.files = dt.files;
                }
            } catch (_) {
                // Jika kompresi browser gagal, kirim file asli.
            } finally {
                this.compressing = false;
                input.dataset.compressed = '1';
                input.dispatchEvent(new Event('change', { bubbles: true }));
            }
        },
    }"
    x-on:livewire-upload-start="uploading = true; uploadError = false"
    x-on:livewire-upload-finish="uploading = false"
    x-on:livewire-upload-cancel="uploading = false"
    x-on:livewire-upload-error="uploading = false; uploadError = true"
>
    <span class="mb-2 block text-sm font-semibold text-stone-700">{{ $label }}</span>
    <span class="group relative mx-auto block aspect-[1.65] w-full max-w-md overflow-hidden rounded-[1.5rem] border-2 border-dashed border-emerald-200 bg-gradient-to-br from-emerald-50 via-white to-teal-50 shadow-sm transition hover:border-emerald-400 hover:shadow-md focus-within:border-emerald-500 focus-within:ring-4 focus-within:ring-emerald-100">
        <x-file-input
            {{ $attributes->class('absolute inset-0 z-20 h-full w-full cursor-pointer opacity-0') }}
            x-on:change.capture="handleFileChange($event)"
            accept="image/jpeg,image/png,image/webp"
        />

        <span x-show="compressing || uploading" x-cloak class="pointer-events-none absolute inset-0 z-10 grid place-items-center bg-white/85 backdrop-blur-xs">
            <span class="flex items-center gap-2 rounded-full bg-emerald-50 px-4 py-2 text-xs font-semibold text-emerald-800 ring-1 ring-emerald-200">
                <svg class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle><path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v3a5 5 0 0 0-5 5H4z"></path></svg>
                <span x-text="compressing ? 'Mengompres foto KTP…' : 'Mengunggah foto KTP…'">Mengunggah foto KTP…</span>
            </span>
        </span>

        @if ($photo && ! $errors->has($errorKey))
            <img src="{{ $photo->temporaryUrl() }}" alt="Pratinjau foto KTP yang dipilih" class="absolute inset-0 h-full w-full bg-stone-100 object-contain" />
            <span class="absolute inset-x-0 bottom-0 bg-emerald-950/80 px-4 py-2 text-center text-xs font-semibold text-white">Klik untuk mengganti foto KTP</span>
        @else
            <span class="pointer-events-none absolute inset-4 flex flex-col rounded-xl border border-emerald-100 bg-white/70 p-4 text-emerald-900 shadow-sm sm:inset-5 sm:p-5">
                <span class="flex items-center justify-between gap-2 text-[0.65rem] font-bold uppercase tracking-[0.14em] text-emerald-800 sm:text-xs">
                    <span>Kartu Tanda Penduduk</span>
                    <x-icon name="file" class="h-4 w-4 shrink-0 text-emerald-500" />
                </span>
                <span class="mt-3 flex min-h-0 flex-1 items-center gap-4 sm:gap-6">
                    <span class="grid aspect-[3/4] h-full max-h-24 shrink-0 place-items-center rounded-lg bg-emerald-100/80 text-emerald-500 sm:max-h-28"><x-icon name="user" class="h-9 w-9 sm:h-11 sm:w-11" /></span>
                    <span class="min-w-0 flex-1">
                        <span class="block text-sm font-bold sm:text-base">Unggah foto KTP</span>
                        <span class="mt-1 block text-xs leading-5 text-emerald-700">Klik kartu ini untuk memilih foto</span>
                        <span class="mt-3 block h-1.5 w-4/5 rounded-full bg-emerald-100"></span>
                        <span class="mt-2 block h-1.5 w-3/5 rounded-full bg-emerald-100"></span>
                    </span>
                </span>
            </span>
        @endif
    </span>
    @if ($photo && ! $errors->has($errorKey))
        <span class="mt-2 block truncate text-xs font-medium text-emerald-700">Terpilih: {{ $photo->getClientOriginalName() }}</span>
    @endif
    <span class="mt-2 block text-xs leading-5 text-stone-500">JPG, PNG, atau WebP maksimal 4 MB. Pastikan NIK terlihat jelas.</span>
    <span x-show="uploadError" x-cloak role="alert" class="mt-2 block text-sm text-rose-600">Gagal mengunggah foto KTP. Pastikan format JPG, PNG, atau WebP dengan ukuran maksimal 4 MB dan koneksi aktif.</span>
    @error($errorKey)<span role="alert" class="mt-2 block text-sm text-rose-600">{{ $message }}</span>@enderror
</label>
