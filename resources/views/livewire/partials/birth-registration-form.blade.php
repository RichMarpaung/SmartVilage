<form wire:submit="save">
    <div class="flex items-center justify-between border-b border-stone-100 {{ ($fullPage ?? false) ? 'bg-gradient-to-r from-emerald-50/70 via-white to-white p-6 sm:px-8' : 'p-5 sm:p-6' }}">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.15em] text-emerald-700">{{ $editingUid ? 'Perbaiki Pengajuan' : 'Pengajuan Baru' }}</p>
            <h3 class="mt-1 {{ ($fullPage ?? false) ? 'text-2xl' : 'text-xl' }} font-bold text-stone-900">Surat Keterangan Kelahiran</h3>
            @if ($fullPage ?? false)
                <p class="mt-1 text-sm text-stone-500">Lengkapi data bayi, orang tua, dan kelahiran untuk mengajukan Surat Keterangan Kelahiran ke Pemerintah Desa.</p>
            @endif
        </div>
        @unless ($fullPage ?? false)
            <button type="button" wire:click="closeForm" class="text-stone-400"><x-icon name="close" /></button>
        @endunless
    </div>
    <div class="{{ ($fullPage ?? false) ? 'space-y-6 p-6 sm:p-8' : 'max-h-[68vh] space-y-5 overflow-y-auto p-5 sm:p-6' }}">
        @if ($errors->any())<div class="rounded-2xl border border-rose-100 bg-rose-50 p-4 text-sm text-rose-700"><p class="font-bold">Pengajuan belum dapat dikirim</p><ul class="mt-2 list-disc space-y-1 pl-5">@foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul></div>@endif
        <section class="rounded-3xl border border-stone-100 bg-stone-50/70 p-4 sm:p-5"><div class="mb-4 flex items-center gap-3"><span class="grid h-9 w-9 place-items-center rounded-xl bg-emerald-100 text-emerald-700">1</span><div><h4 class="font-bold text-stone-800">Kartu Keluarga & Orang Tua</h4><p class="text-xs text-stone-400">Cari KK berdasarkan nomor atau kepala keluarga.</p></div></div><div class="grid gap-4 sm:grid-cols-2"><div class="sm:col-span-2"><x-searchable-select label="Kartu Keluarga" search-model="familyCardSearch" select-action="selectFamilyCard" :options="$familyCardOptions" :search-value="$familyCardSearch" :selected-value="$birthForm['family_card_id']" placeholder="Ketik nomor KK atau nama kepala keluarga..." empty-text="Kartu keluarga tidak ditemukan dalam cakupan Anda." />@error('birthForm.family_card_id')<span class="mt-1 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</div>
            <label><span class="mb-2 block text-sm font-bold text-stone-700">Ambil Data Ibu dari KK <span class="font-normal text-stone-400">(opsional)</span></span><x-select wire:model.live="birthForm.mother_resident_id"><option value="">Isi identitas ibu secara manual</option>@foreach($parentOptions['mothers'] as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</x-select></label>
            <label><span class="mb-2 block text-sm font-bold text-stone-700">Ambil Data Ayah dari KK <span class="font-normal text-stone-400">(opsional)</span></span><x-select wire:model.live="birthForm.father_resident_id"><option value="">Isi identitas ayah secara manual</option>@foreach($parentOptions['fathers'] as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</x-select></label>
            <label><span class="mb-2 block text-sm font-bold text-stone-700">Nama Ibu Kandung</span><x-input wire:model="birthForm.mother_name" />@error('birthForm.mother_name')<span class="mt-1 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
            <label><span class="mb-2 block text-sm font-bold text-stone-700">NIK Ibu <span class="font-normal text-stone-400">(opsional)</span></span><x-input wire:model="birthForm.mother_nik" inputmode="numeric" maxlength="16" />@error('birthForm.mother_nik')<span class="mt-1 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
            <label><span class="mb-2 block text-sm font-bold text-stone-700">Nama Ayah Kandung <span class="font-normal text-stone-400">(opsional)</span></span><x-input wire:model="birthForm.father_name" /></label>
            <label><span class="mb-2 block text-sm font-bold text-stone-700">NIK Ayah <span class="font-normal text-stone-400">(opsional)</span></span><x-input wire:model="birthForm.father_nik" inputmode="numeric" maxlength="16" />@error('birthForm.father_nik')<span class="mt-1 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label></div></section>

        <section class="rounded-3xl border border-stone-100 p-4 sm:p-5"><div class="mb-4 flex items-center gap-3"><span class="grid h-9 w-9 place-items-center rounded-xl bg-sky-100 font-bold text-sky-700">2</span><div><h4 class="font-bold text-stone-800">Identitas Bayi</h4><p class="text-xs text-stone-400">NIK tidak wajib karena umumnya belum terbit saat surat diajukan.</p></div></div><div class="grid gap-4 sm:grid-cols-2">
            <label><span class="mb-2 block text-sm font-bold text-stone-700">NIK Bayi <span class="font-normal text-stone-400">(jika sudah terbit)</span></span><x-input wire:model="birthForm.child_nik" inputmode="numeric" maxlength="16" />@error('birthForm.child_nik')<span class="mt-1 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label><label><span class="mb-2 block text-sm font-bold text-stone-700">Nama Lengkap</span><x-input wire:model="birthForm.child_name" />@error('birthForm.child_name')<span class="mt-1 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
            <label><span class="mb-2 block text-sm font-bold text-stone-700">Jenis Kelamin</span><x-select wire:model="birthForm.gender"><option value="">Pilih jenis kelamin</option>@foreach($genderOptions as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</x-select>@error('birthForm.gender')<span class="mt-1 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label><label><span class="mb-2 block text-sm font-bold text-stone-700">Kewarganegaraan</span><x-select wire:model="birthForm.citizenship">@foreach($citizenshipOptions as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</x-select></label><label><span class="mb-2 block text-sm font-bold text-stone-700">Agama/Kepercayaan</span><x-select wire:model="birthForm.religion">@foreach($religionOptions as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</x-select></label>
        </div></section>

        <section class="rounded-3xl border border-stone-100 p-4 sm:p-5"><div class="mb-4 flex items-center gap-3"><span class="grid h-9 w-9 place-items-center rounded-xl bg-amber-100 font-bold text-amber-700">3</span><div><h4 class="font-bold text-stone-800">Detail Kelahiran</h4><p class="text-xs text-stone-400">Isi sesuai surat keterangan fasilitas atau penolong kelahiran.</p></div></div><div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <label><span class="mb-2 block text-sm font-bold text-stone-700">Tempat Lahir</span><x-input wire:model="birthForm.birth_place" />@error('birthForm.birth_place')<span class="mt-1 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label><label><span class="mb-2 block text-sm font-bold text-stone-700">Tanggal Lahir</span><x-input type="date" wire:model="birthForm.birth_date" />@error('birthForm.birth_date')<span class="mt-1 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label><label><span class="mb-2 block text-sm font-bold text-stone-700">Waktu Lahir</span><x-input type="time" wire:model="birthForm.birth_time" /></label>
            <label><span class="mb-2 block text-sm font-bold text-stone-700">Kelahiran Ke</span><x-input type="number" min="1" max="20" wire:model="birthForm.birth_order" /></label><label><span class="mb-2 block text-sm font-bold text-stone-700">Jenis Kelahiran</span><x-select wire:model="birthForm.birth_type">@foreach($birthTypeOptions as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</x-select></label><label><span class="mb-2 block text-sm font-bold text-stone-700">Berat (gram)</span><x-input type="number" wire:model="birthForm.weight_grams" /></label>
            <label><span class="mb-2 block text-sm font-bold text-stone-700">Panjang (cm)</span><x-input type="number" step="0.1" wire:model="birthForm.length_cm" /></label><label><span class="mb-2 block text-sm font-bold text-stone-700">Penolong Kelahiran</span><x-input wire:model="birthForm.birth_attendant" placeholder="Dokter/Bidan/Dukun" /></label><label><span class="mb-2 block text-sm font-bold text-stone-700">Fasilitas Kelahiran</span><x-input wire:model="birthForm.birth_facility" placeholder="RS/Puskesmas/Rumah" /></label>
        </div></section>

        <section class="rounded-3xl border border-stone-100 p-4 sm:p-5">
            <div class="mb-4 flex items-center gap-3">
                <span class="grid h-9 w-9 place-items-center rounded-xl bg-violet-100 font-bold text-violet-700">4</span>
                <div>
                    <h4 class="font-bold text-stone-800">{{ $isCitizen ? 'Data Pelapor' : 'Pelapor & Data Dukcapil' }}</h4>
                    <p class="text-xs text-stone-400">{{ $isCitizen ? 'Nama pelapor mengikuti akun masyarakat yang sedang digunakan.' : 'Pilih pelapor dari Data Penduduk terdaftar (misalnya ayah atau ibu bayi) atau gunakan mode manual jika non-warga.' }}</p>
                </div>
            </div>

            @if ($isCitizen)
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="rounded-2xl border border-stone-100 bg-stone-50/70 p-3.5">
                        <p class="text-xs text-stone-400">Nama Pelapor</p>
                        <p class="mt-1 font-bold text-stone-800">{{ $birthForm['reporter_name'] ?: auth()->user()->name }}</p>
                        @if($birthForm['reporter_nik'])<p class="text-xs tabular-nums text-stone-500">NIK {{ $birthForm['reporter_nik'] }}</p>@endif
                    </div>
                    <label><span class="mb-2 block text-sm font-bold text-stone-700">Hubungan Pelapor</span><x-select wire:model="birthForm.reporter_relationship"><option value="FATHER">Ayah</option><option value="MOTHER">Ibu</option><option value="FAMILY">Keluarga</option><option value="OTHER">Lainnya</option></x-select></label>
                </div>
            @else
                <div class="space-y-4">
                    @unless ($reporterManual)
                        <div>
                            <x-searchable-select label="Penduduk Sebagai Pelapor" search-model="reporterSearch" select-action="selectReporter" :options="$reporterOptions" :search-value="$reporterSearch" :selected-value="$birthForm['reporter_resident_id']" placeholder="Ketik nama atau NIK penduduk pelapor..." empty-text="Penduduk pelapor tidak ditemukan dalam data desa." />
                            @error('birthForm.reporter_resident_id')<span class="mt-1 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror

                            <div class="mt-3 flex flex-wrap items-center gap-2">
                                <span class="text-xs font-semibold text-stone-500">Pilihan Cepat Orang Tua:</span>
                                @if (! empty($birthForm['father_resident_id']))
                                    <button type="button" wire:click="selectFatherAsReporter" class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-emerald-200 transition hover:bg-emerald-100">
                                        <x-icon name="plus" class="h-3 w-3" /> Ayah Bayi ({{ $birthForm['father_name'] }})
                                    </button>
                                @endif
                                @if (! empty($birthForm['mother_resident_id']))
                                    <button type="button" wire:click="selectMotherAsReporter" class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-emerald-200 transition hover:bg-emerald-100">
                                        <x-icon name="plus" class="h-3 w-3" /> Ibu Bayi ({{ $birthForm['mother_name'] }})
                                    </button>
                                @endif
                            </div>

                            @if (! empty($birthForm['reporter_resident_id']))
                                <div class="mt-3 flex items-center justify-between rounded-2xl border border-emerald-100 bg-emerald-50/60 p-3.5 text-xs">
                                    <div>
                                        <p class="font-bold text-emerald-950">{{ $birthForm['reporter_name'] }}</p>
                                        <p class="text-emerald-700">NIK: {{ $birthForm['reporter_nik'] }} · Data Penduduk Terdaftar</p>
                                    </div>
                                    <span class="rounded-full bg-emerald-100 px-2.5 py-1 font-bold text-emerald-800 ring-1 ring-emerald-200">Terpilih</span>
                                </div>
                            @endif

                            <div class="mt-3">
                                <label class="inline-flex items-center gap-2 text-xs font-medium text-stone-600 cursor-pointer">
                                    <input type="checkbox" wire:model.live="reporterManual" class="rounded border-stone-300 text-emerald-600 focus:ring-emerald-500">
                                    <span>Pelapor berasal dari luar wilayah desa / bukan warga terdaftar (Entri Manual)</span>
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
                                <label><span class="mb-1 block text-xs font-bold text-stone-700">Nama Pelapor Manual</span><x-input wire:model="birthForm.reporter_name" placeholder="Nama lengkap pelapor..." />@error('birthForm.reporter_name')<span class="mt-1 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                                <label><span class="mb-1 block text-xs font-bold text-stone-700">NIK Pelapor Manual</span><x-input wire:model="birthForm.reporter_nik" inputmode="numeric" maxlength="16" placeholder="NIK 16 digit..." />@error('birthForm.reporter_nik')<span class="mt-1 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                                <label class="sm:col-span-2"><span class="mb-1 block text-xs font-bold text-stone-700">Alasan Pelapor Non-Warga</span><x-input wire:model="birthForm.reporter_manual_reason" placeholder="Contoh: Keluarga berdomisili di luar desa / kerabat luar daerah" />@error('birthForm.reporter_manual_reason')<span class="mt-1 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                            </div>
                        </div>
                    @endunless

                    <div class="grid gap-4 sm:grid-cols-3">
                        <label><span class="mb-2 block text-sm font-bold text-stone-700">Hubungan Pelapor</span><x-select wire:model="birthForm.reporter_relationship"><option value="FATHER">Ayah</option><option value="MOTHER">Ibu</option><option value="FAMILY">Keluarga</option><option value="OTHER">Lainnya</option></x-select></label>
                        <label><span class="mb-2 block text-sm font-bold text-stone-700">Nomor Akta Kelahiran <span class="font-normal text-stone-400">(opsional)</span></span><x-input wire:model="birthForm.birth_certificate_number" placeholder="Jika sudah ada dari Dukcapil" /></label>
                        <label><span class="mb-2 block text-sm font-bold text-stone-700">Tanggal Akta <span class="font-normal text-stone-400">(opsional)</span></span><x-input type="date" wire:model="birthForm.birth_certificate_date" /></label>
                    </div>
                </div>
            @endif
        </section>
    </div>
    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-stone-100 {{ ($fullPage ?? false) ? 'bg-stone-50/70 p-5 sm:px-8' : 'p-5' }}">
        <div>@if($errors->any())<p class="max-w-md text-sm font-semibold text-rose-600">{{ $errors->first() }} Periksa kolom bertanda merah.</p>@else<p class="text-xs text-stone-400">Persetujuan menerbitkan surat desa, bukan Akta Kelahiran atau Data Penduduk.</p>@endif</div>
        <div class="flex gap-3">
            <x-button variant="secondary" wire:click="closeForm">Batal</x-button>
            <x-button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="save"><span wire:loading.remove wire:target="save">{{ $editingUid ? 'Ajukan Kembali' : 'Ajukan Surat' }}</span><span wire:loading wire:target="save">Mengirim...</span></x-button>
        </div>
    </div>
</form>
