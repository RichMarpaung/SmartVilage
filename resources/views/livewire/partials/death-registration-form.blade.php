<form wire:submit="save">
    <div class="flex items-center justify-between border-b border-stone-100 {{ ($fullPage ?? false) ? 'bg-gradient-to-r from-emerald-50/70 via-white to-white p-6 sm:px-8' : 'p-5 sm:p-6' }}">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.15em] text-emerald-700">{{ $editingUid ? 'Perbaiki Pengajuan' : 'Pengajuan Baru' }}</p>
            <h3 class="mt-1 {{ ($fullPage ?? false) ? 'text-2xl' : 'text-xl' }} font-bold text-stone-900">Surat Keterangan Kematian</h3>
            @if ($fullPage ?? false)
                <p class="mt-1 text-sm text-stone-500">Lengkapi data penduduk dan keterangan peristiwa kematian untuk diajukan ke Pemerintah Desa.</p>
            @endif
        </div>
        @unless ($fullPage ?? false)
            <button type="button" wire:click="closeForm" class="text-stone-400"><x-icon name="close" /></button>
        @endunless
    </div>
    <div class="{{ ($fullPage ?? false) ? 'space-y-6 p-6 sm:p-8' : 'max-h-[68vh] space-y-5 overflow-y-auto p-5 sm:p-6' }}">
        @if($errors->any())<div class="rounded-2xl border border-rose-100 bg-rose-50 p-4 text-sm text-rose-700"><p class="font-bold">Pengajuan belum dapat dikirim</p><ul class="mt-2 list-disc space-y-1 pl-5">@foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul></div>@endif

        <section class="rounded-3xl border border-stone-100 bg-stone-50/70 p-4 sm:p-5">
            <div class="mb-4"><h4 class="font-bold text-stone-800">1. Data Penduduk</h4><p class="text-xs text-stone-400">Cari penduduk terverifikasi berdasarkan nama, NIK, atau nomor KK.</p></div>
            <x-searchable-select label="Penduduk yang Meninggal" search-model="residentSearch" select-action="selectResident" :options="$residentOptions" :search-value="$residentSearch" :selected-value="$deathForm['resident_id']" placeholder="Ketik nama, NIK, atau nomor KK..." empty-text="Penduduk tidak ditemukan atau sudah memiliki pengajuan kematian." />
            @error('deathForm.resident_id')<span class="mt-2 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror
        </section>

        <section class="rounded-3xl border border-stone-100 p-4 sm:p-5">
            <div class="mb-4"><h4 class="font-bold text-stone-800">2. Peristiwa Kematian</h4><p class="text-xs text-stone-400">Isi berdasarkan keterangan keluarga atau tenaga kesehatan.</p></div>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <label><span class="mb-2 block text-sm font-bold text-stone-700">Tanggal Meninggal</span><x-input type="date" wire:model="deathForm.death_date" />@error('deathForm.death_date')<span class="mt-1 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                <label><span class="mb-2 block text-sm font-bold text-stone-700">Waktu Meninggal</span><x-input type="time" wire:model="deathForm.death_time" /></label>
                <label><span class="mb-2 block text-sm font-bold text-stone-700">Tempat Meninggal</span><x-input wire:model="deathForm.death_place" />@error('deathForm.death_place')<span class="mt-1 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                <label><span class="mb-2 block text-sm font-bold text-stone-700">Kategori Penyebab</span><x-select wire:model="deathForm.cause_category">@foreach($causeOptions as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</x-select></label>
                <label class="sm:col-span-2"><span class="mb-2 block text-sm font-bold text-stone-700">Penyebab Kematian</span><x-textarea rows="2" wire:model="deathForm.death_cause" />@error('deathForm.death_cause')<span class="mt-1 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                <label><span class="mb-2 block text-sm font-bold text-stone-700">Nama Pemeriksa/Penerang</span><x-input wire:model="deathForm.certifier_name" /></label>
                <label><span class="mb-2 block text-sm font-bold text-stone-700">Nomor Surat Medis</span><x-input wire:model="deathForm.medical_certificate_number" /></label>
            </div>
        </section>

        <section class="rounded-3xl border border-stone-100 p-4 sm:p-5">
            <div class="mb-4">
                <h4 class="font-bold text-stone-800">3. {{ $isCitizen ? 'Data Pelapor' : 'Pelapor & Data Dukcapil' }}</h4>
                <p class="text-xs text-stone-400">{{ $isCitizen ? 'Identitas pelapor mengikuti akun masyarakat yang sedang digunakan.' : 'Pilih pelapor dari Data Penduduk terdaftar atau gunakan mode manual jika dari luar wilayah desa.' }}</p>
            </div>

            @if ($isCitizen)
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="rounded-2xl border border-stone-100 bg-stone-50/70 p-3.5">
                        <p class="text-xs text-stone-400">Nama Pelapor</p>
                        <p class="mt-1 font-bold text-stone-800">{{ $deathForm['reporter_name'] ?: auth()->user()->name }}</p>
                        @if($deathForm['reporter_nik'])<p class="text-xs tabular-nums text-stone-500">NIK {{ $deathForm['reporter_nik'] }}</p>@endif
                    </div>
                    <label><span class="mb-2 block text-sm font-bold text-stone-700">Hubungan Pelapor</span><x-select wire:model="deathForm.reporter_relationship"><option value="SPOUSE">Suami/Istri</option><option value="CHILD">Anak</option><option value="PARENT">Orang Tua</option><option value="FAMILY">Keluarga</option><option value="OTHER">Lainnya</option></x-select></label>
                </div>
            @else
                <div class="space-y-4">
                    @unless ($reporterManual)
                        <div>
                            <x-searchable-select label="Penduduk Sebagai Pelapor" search-model="reporterSearch" select-action="selectReporter" :options="$reporterOptions" :search-value="$reporterSearch" :selected-value="$deathForm['reporter_resident_id']" placeholder="Ketik nama atau NIK penduduk pelapor..." empty-text="Penduduk pelapor tidak ditemukan dalam data desa." />
                            @error('deathForm.reporter_resident_id')<span class="mt-1 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror

                            @if (! empty($familySuggestions))
                                <div class="mt-3 flex flex-wrap items-center gap-2">
                                    <span class="text-xs font-semibold text-stone-500">Cepat (Keluarga Almarhum):</span>
                                    @foreach ($familySuggestions as $fam)
                                        <button type="button" wire:click="selectReporter({{ $fam['id'] }})" class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-emerald-200 transition hover:bg-emerald-100">
                                            <x-icon name="plus" class="h-3 w-3" /> {{ $fam['name'] }} ({{ $fam['relationship'] }})
                                        </button>
                                    @endforeach
                                </div>
                            @endif

                            @if (! empty($deathForm['reporter_resident_id']))
                                <div class="mt-3 flex items-center justify-between rounded-2xl border border-emerald-100 bg-emerald-50/60 p-3.5 text-xs">
                                    <div>
                                        <p class="font-bold text-emerald-950">{{ $deathForm['reporter_name'] }}</p>
                                        <p class="text-emerald-700">NIK: {{ $deathForm['reporter_nik'] }} · Data Penduduk Terdaftar</p>
                                    </div>
                                    <span class="rounded-full bg-emerald-100 px-2.5 py-1 font-bold text-emerald-800 ring-1 ring-emerald-200">Terpilih</span>
                                </div>
                            @endif

                            <div class="mt-3">
                                <label class="inline-flex items-center gap-2 text-xs font-medium text-stone-600 cursor-pointer">
                                    <input type="checkbox" wire:model.live="reporterManual" class="rounded border-stone-300 text-emerald-600 focus:ring-emerald-500">
                                    <span>Pelapor berasal dari luar desa / bukan warga terdaftar (Entri Manual)</span>
                                </label>
                            </div>
                        </div>
                    @else
                        <div class="space-y-3 rounded-2xl border border-amber-200 bg-amber-50/70 p-4">
                            <div class="flex items-center justify-between text-xs text-amber-900">
                                <span class="font-bold">Mode Pelapor Manual (Luar Desa)</span>
                                <button type="button" wire:click="$set('reporterManual', false)" class="font-semibold text-emerald-700 hover:underline">← Ambil dari Data Penduduk</button>
                            </div>
                            <div class="grid gap-3 sm:grid-cols-2">
                                <label><span class="mb-1 block text-xs font-bold text-stone-700">Nama Pelapor Manual</span><x-input wire:model="deathForm.reporter_name" placeholder="Nama lengkap pelapor..." />@error('deathForm.reporter_name')<span class="mt-1 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                                <label><span class="mb-1 block text-xs font-bold text-stone-700">NIK Pelapor Manual</span><x-input wire:model="deathForm.reporter_nik" inputmode="numeric" maxlength="16" placeholder="NIK 16 digit..." />@error('deathForm.reporter_nik')<span class="mt-1 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                                <label class="sm:col-span-2"><span class="mb-1 block text-xs font-bold text-stone-700">Alasan Pelapor Non-Warga</span><x-input wire:model="deathForm.reporter_manual_reason" placeholder="Contoh: Keluarga berdomisili di luar desa / kerabat luar daerah" />@error('deathForm.reporter_manual_reason')<span class="mt-1 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                            </div>
                        </div>
                    @endunless

                    <div class="grid gap-4 sm:grid-cols-3">
                        <label><span class="mb-2 block text-sm font-bold text-stone-700">Hubungan Pelapor</span><x-select wire:model="deathForm.reporter_relationship"><option value="SPOUSE">Suami/Istri</option><option value="CHILD">Anak</option><option value="PARENT">Orang Tua</option><option value="FAMILY">Keluarga</option><option value="OTHER">Lainnya</option></x-select></label>
                        <label><span class="mb-2 block text-sm font-bold text-stone-700">Nomor Akta Kematian <span class="font-normal text-stone-400">(opsional)</span></span><x-input wire:model="deathForm.death_certificate_number" placeholder="Jika sudah ada dari Dukcapil" /></label>
                        <label><span class="mb-2 block text-sm font-bold text-stone-700">Tanggal Akta <span class="font-normal text-stone-400">(opsional)</span></span><x-input type="date" wire:model="deathForm.death_certificate_date" /></label>
                    </div>
                </div>
            @endif
        </section>
    </div>
    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-stone-100 {{ ($fullPage ?? false) ? 'bg-stone-50/70 p-5 sm:px-8' : 'p-5' }}">
        <div>@if($errors->any())<p class="max-w-md text-sm font-semibold text-rose-600">{{ $errors->first() }} Periksa kolom bertanda merah.</p>@else<p class="text-xs text-stone-400">Persetujuan menerbitkan surat desa, bukan Akta Kematian Dukcapil.</p>@endif</div>
        <div class="flex gap-3">
            <x-button variant="secondary" wire:click="closeForm">Batal</x-button>
            <x-button type="submit" wire:loading.attr="disabled" wire:target="save"><span wire:loading.remove wire:target="save">{{ $editingUid ? 'Ajukan Kembali' : 'Ajukan Surat' }}</span><span wire:loading wire:target="save">Mengirim...</span></x-button>
        </div>
    </div>
</form>
