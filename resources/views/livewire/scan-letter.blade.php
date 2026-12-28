<div class="space-y-6"
     x-data="{
        scanning: false,
        cameraError: null,
        imageError: null,
        imageScanning: false,
        imagePreview: null,
        isDragging: false,
        stream: null,
        detector: null,
        rafId: null,
        decodeCanvas: null,
        getDetector() {
            if (!('BarcodeDetector' in window)) {
                return null;
            }
            if (!this.detector) {
                this.detector = new BarcodeDetector({ formats: ['qr_code', 'code_128', 'code_39', 'ean_13'] });
            }
            return this.detector;
        },
        decodeWithJsQR(source, width, height) {
            if (typeof window.jsQR !== 'function' || !width || !height) {
                return null;
            }
            if (!this.decodeCanvas) {
                this.decodeCanvas = document.createElement('canvas');
            }
            const maxDim = 1600;
            const scale = Math.min(1, maxDim / Math.max(width, height));
            const w = Math.max(1, Math.round(width * scale));
            const h = Math.max(1, Math.round(height * scale));
            this.decodeCanvas.width = w;
            this.decodeCanvas.height = h;
            const ctx = this.decodeCanvas.getContext('2d', { willReadFrequently: true });
            if (!ctx) return null;
            ctx.drawImage(source, 0, 0, w, h);
            const imageData = ctx.getImageData(0, 0, w, h);
            const result = window.jsQR(imageData.data, w, h, { inversionAttempts: 'attemptBoth' });
            return result?.data || null;
        },
        async startCamera() {
            this.cameraError = null;
            if (!navigator.mediaDevices?.getUserMedia) {
                this.cameraError = 'Browser ini tidak mendukung akses kamera. Gunakan upload screenshot, scanner barcode USB, atau masukkan nomor/ID surat secara manual.';
                return;
            }
            if (typeof window.jsQR !== 'function' && !this.getDetector()) {
                this.cameraError = 'Pembaca QR belum siap. Muat ulang halaman atau gunakan input manual.';
                return;
            }
            try {
                this.stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
                this.$refs.video.srcObject = this.stream;
                await this.$refs.video.play();
                this.scanning = true;
                this.scanLoop();
            } catch (e) {
                this.cameraError = 'Kamera tidak dapat diakses. Pastikan izin kamera diaktifkan atau gunakan upload screenshot / input manual.';
                this.stopCamera();
            }
        },
        async scanLoop() {
            if (!this.scanning || !this.$refs.video) return;
            try {
                const video = this.$refs.video;
                let raw = this.decodeWithJsQR(video, video.videoWidth, video.videoHeight);
                if (!raw) {
                    const detector = this.getDetector();
                    if (detector) {
                        const barcodes = await detector.detect(video);
                        raw = barcodes?.[0]?.rawValue || null;
                    }
                }
                if (raw) {
                    this.stopCamera();
                    $wire.verifyInput(raw);
                    return;
                }
            } catch (_) {}
            this.rafId = requestAnimationFrame(() => this.scanLoop());
        },
        stopCamera() {
            this.scanning = false;
            if (this.rafId) {
                cancelAnimationFrame(this.rafId);
                this.rafId = null;
            }
            if (this.stream) {
                this.stream.getTracks().forEach(t => t.stop());
                this.stream = null;
            }
        },
        async scanImageFile(file) {
            if (!file || !file.type.startsWith('image/')) {
                this.imageError = 'File harus berupa gambar (PNG, JPG, WebP) hasil screenshot atau foto QR.';
                return;
            }
            this.imageError = null;
            this.imageScanning = true;
            if (this.imagePreview) {
                URL.revokeObjectURL(this.imagePreview);
            }
            this.imagePreview = URL.createObjectURL(file);

            try {
                const bitmap = await createImageBitmap(file);
                let raw = this.decodeWithJsQR(bitmap, bitmap.width, bitmap.height);
                if (!raw) {
                    const detector = this.getDetector();
                    if (detector) {
                        const barcodes = await detector.detect(bitmap);
                        raw = barcodes?.[0]?.rawValue || null;
                    }
                }
                bitmap.close?.();
                this.imageScanning = false;

                if (raw) {
                    $wire.verifyInput(raw);
                } else {
                    this.imageError = 'QR/barcode tidak terdeteksi pada gambar ini. Pastikan QR terlihat jelas dan tidak terpotong (catatan: surat lama yang dicetak sebelum pembaruan QR perlu dicetak ulang).';
                }
            } catch (_) {
                this.imageScanning = false;
                this.imageError = 'Gagal membaca gambar. Coba unggah ulang gambar yang lebih jelas.';
            }
        },
        handleFileChange(event) {
            const file = event.target.files?.[0];
            if (file) {
                this.scanImageFile(file);
            }
            event.target.value = '';
        },
        handleDrop(event) {
            this.isDragging = false;
            const file = event.dataTransfer?.files?.[0];
            if (file) {
                this.scanImageFile(file);
            }
        },
        handlePaste(event) {
            const items = event.clipboardData?.items || [];
            for (const item of items) {
                if (item.type && item.type.startsWith('image/')) {
                    const file = item.getAsFile();
                    if (file) {
                        this.scanImageFile(file);
                        break;
                    }
                }
            }
        }
     }"
     @paste.window="handlePaste($event)"
     x-on:livewire:navigating.window="stopCamera()">

    {{-- Header --}}
    <section class="rounded-[1.7rem] border border-white/80 bg-white/90 p-5 shadow-lg shadow-emerald-950/5 sm:p-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <span class="inline-flex rounded-full bg-emerald-50 px-3 py-1 text-[0.62rem] font-bold uppercase tracking-[0.14em] text-emerald-700 ring-1 ring-emerald-100">Verifikasi Surat</span>
                <h2 class="mt-2 text-2xl font-bold text-stone-900">Scan &amp; Verifikasi Surat</h2>
                <p class="mt-1 max-w-2xl text-sm leading-6 text-stone-500">
                    Pindai barcode/QR pada surat keluar untuk memastikan keaslian surat dari <strong>Smart Village</strong> dan melihat detail surat.
                </p>
            </div>
            <x-button variant="secondary" :href="route('dashboard', ['page' => 'public_service_dashboard'])">
                <x-icon name="arrow-left" class="h-4 w-4" /> Kembali ke Pelayanan Publik
            </x-button>
        </div>
    </section>

    {{-- Card Scanner & Input Manual --}}
    <section class="grid gap-6 lg:grid-cols-2">
        {{-- Panel 1: Input Scanner / Nomor Surat --}}
        <div class="rounded-[1.7rem] border border-white/80 bg-white/90 p-5 shadow-lg shadow-emerald-950/5 sm:p-6">
            <h3 class="text-lg font-bold text-stone-900">Input Barcode / Nomor Surat</h3>
            <p class="mt-1 text-sm text-stone-500">
                Arahkan alat scanner barcode USB, tempel tautan verifikasi, atau ketik nomor surat / ID verifikasi.
            </p>

            <form wire:submit="verifyInput" class="mt-5 space-y-4">
                <div>
                    <label for="scan-letter-input" class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-500">
                        Kode QR / Tautan / Nomor Surat
                    </label>
                    <x-input
                        id="scan-letter-input"
                        type="text"
                        wire:model="query"
                        autofocus
                        placeholder="Contoh: 400.12/001/Kec.Tobadak/XII/2026 atau URL verifikasi..."
                    />
                </div>

                @if($error)
                    <div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-700">
                        {{ $error }}
                    </div>
                @endif

                <div class="flex items-center gap-3">
                    <x-button type="submit" variant="primary" wire:loading.attr="disabled">
                        <x-icon name="search" class="h-4 w-4" />
                        <span>Periksa Keaslian Surat</span>
                    </x-button>
                </div>
            </form>
        </div>

        {{-- Panel 2: Scan Screenshot / Gambar & Kamera --}}
        <div class="space-y-6">
            {{-- Upload / Paste Screenshot --}}
            <div class="rounded-[1.7rem] border border-white/80 bg-white/90 p-5 shadow-lg shadow-emerald-950/5 sm:p-6">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 class="text-lg font-bold text-stone-900">Scan dari Screenshot / Gambar</h3>
                        <p class="mt-1 text-sm text-stone-500">Unggah gambar, seret ke kotak di bawah, atau langsung tekan <kbd class="rounded bg-stone-100 px-1.5 py-0.5 font-mono text-xs font-bold text-stone-700 ring-1 ring-stone-200">Ctrl+V</kbd> untuk menempel screenshot.</p>
                    </div>
                </div>

                <label
                    @dragover.prevent="isDragging = true"
                    @dragleave.prevent="isDragging = false"
                    @drop.prevent="handleDrop($event)"
                    :class="isDragging ? 'border-emerald-500 bg-emerald-50/70' : 'border-stone-200 bg-stone-50/70 hover:border-emerald-400 hover:bg-emerald-50/30'"
                    class="mt-4 flex cursor-pointer flex-col items-center justify-center rounded-2xl border-2 border-dashed p-6 text-center transition">
                    <input type="file" accept="image/*" class="sr-only" @change="handleFileChange($event)">
                    <template x-if="imagePreview">
                        <img :src="imagePreview" alt="Pratinjau screenshot QR" class="mb-3 max-h-36 rounded-xl border border-stone-200 object-contain shadow-sm">
                    </template>
                    <template x-if="!imagePreview">
                        <x-icon name="qr-code" class="h-10 w-10 text-stone-300" />
                    </template>
                    <p class="mt-1 text-sm font-bold text-stone-700" x-text="imageScanning ? 'Memindai QR dari gambar...' : 'Pilih Screenshot / Foto QR Surat'"></p>
                    <p class="mt-0.5 text-xs text-stone-400">PNG, JPG, WebP · atau tempel langsung dengan Ctrl+V</p>
                </label>

                <template x-if="imageError">
                    <div class="mt-3 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-medium text-rose-700" x-text="imageError"></div>
                </template>
            </div>

            {{-- Scan Kamera --}}
            <div class="rounded-[1.7rem] border border-white/80 bg-white/90 p-5 shadow-lg shadow-emerald-950/5 sm:p-6">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 class="text-lg font-bold text-stone-900">Scan via Kamera</h3>
                        <p class="mt-1 text-sm text-stone-500">Gunakan kamera perangkat untuk memindai QR code pada dokumen cetak.</p>
                    </div>
                    <button type="button"
                            x-show="!scanning"
                            @click="startCamera()"
                            class="inline-flex cursor-pointer items-center gap-2 rounded-2xl bg-emerald-600 px-4 py-2 text-xs font-bold text-white shadow-sm transition hover:bg-emerald-700">
                        <x-icon name="qr-code" class="h-4 w-4" /> Buka Kamera
                    </button>
                    <button type="button"
                            x-show="scanning"
                            x-cloak
                            @click="stopCamera()"
                            class="inline-flex cursor-pointer items-center gap-2 rounded-2xl bg-rose-600 px-4 py-2 text-xs font-bold text-white shadow-sm transition hover:bg-rose-700">
                        <x-icon name="close" class="h-4 w-4" /> Hentikan
                    </button>
                </div>

                <div class="mt-4 overflow-hidden rounded-2xl border border-stone-200 bg-stone-50">
                    <video x-ref="video" x-show="scanning" x-cloak class="aspect-video w-full object-cover" playsinline muted></video>
                    <div x-show="!scanning" class="flex aspect-video flex-col items-center justify-center p-6 text-center text-stone-400">
                        <x-icon name="qr-code" class="h-10 w-10 text-stone-300" />
                        <p class="mt-2 text-sm font-semibold text-stone-600">Kamera belum aktif</p>
                        <p class="mt-0.5 text-xs text-stone-400">Klik tombol <strong>Buka Kamera</strong> untuk memindai QR code surat.</p>
                    </div>
                </div>

                <template x-if="cameraError">
                    <div class="mt-3 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs font-medium text-amber-800" x-text="cameraError"></div>
                </template>
            </div>
        </div>
    </section>
</div>
