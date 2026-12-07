<form wire:submit="save">
    <div class="flex items-center justify-between border-b border-stone-100 {{ ($fullPage ?? false) ? 'bg-gradient-to-r from-emerald-50/70 via-white to-white p-6 sm:px-8' : 'p-5 sm:p-6' }}">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.15em] {{ $movementForm['movement_type']==='ARRIVAL'?'text-sky-700':'text-violet-700' }}">{{ $movementForm['movement_type']==='ARRIVAL'?'Pindah Datang':'Pindah Keluar' }}</p>
            <h3 class="mt-1 {{ ($fullPage ?? false) ? 'text-2xl' : 'text-xl' }} font-bold text-stone-900">Pengajuan Surat Keterangan Pindah</h3>
            @if ($fullPage ?? false)
                <p class="mt-1 text-sm text-stone-500">Lengkapi data pemohon, desa tujuan, dan rencana perpindahan domisili.</p>
            @endif
        </div>
        @unless ($fullPage ?? false)
            <button type="button" wire:click="closeForm" class="text-stone-400"><x-icon name="close" /></button>
        @endunless
    </div>
    <div class="{{ ($fullPage ?? false) ? 'space-y-6 p-6 sm:p-8' : 'max-h-[68vh] space-y-5 overflow-y-auto p-5 sm:p-6' }}">
        @if($errors->any())<div class="rounded-2xl border border-rose-100 bg-rose-50 p-4 text-sm text-rose-700"><p class="font-bold">Pengajuan belum dapat dikirim</p><ul class="mt-2 list-disc space-y-1 pl-5">@foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul></div>@endif
        <section class="rounded-3xl border border-stone-100 bg-stone-50/70 p-4 sm:p-5"><div class="mb-4"><h4 class="font-bold text-stone-800">1. Identitas Pemohon</h4><p class="text-xs text-stone-400">{{ $movementForm['movement_type']==='DEPARTURE'?'Pilih penduduk lokal terverifikasi.':'Isi identitas warga yang akan datang.' }}</p></div>
            @if($movementForm['movement_type']==='DEPARTURE')<x-searchable-select label="Penduduk yang Pindah" search-model="residentSearch" select-action="selectResident" :options="$residentOptions" :search-value="$residentSearch" :selected-value="$movementForm['resident_id']" placeholder="Cari nama, NIK, atau nomor KK..." empty-text="Penduduk tidak ditemukan." />@error('movementForm.resident_id')<span class="mt-2 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror
                @if($movementForm['resident_id'])<div class="mt-4 grid gap-2 rounded-2xl bg-white p-4 text-sm sm:grid-cols-2"><p><span class="font-bold">Nama:</span> {{ $movementForm['full_name'] }}</p><p><span class="font-bold">NIK:</span> {{ $movementForm['nik'] }}</p><p><span class="font-bold">No. KK:</span> {{ $movementForm['family_card_number'] }}</p><p><span class="font-bold">Alamat:</span> {{ $movementForm['origin_address'] }}</p></div>@endif
            @else<div class="grid gap-4 sm:grid-cols-2"><label><span class="mb-2 block text-sm font-bold text-stone-700">NIK</span><x-input wire:model="movementForm.nik" inputmode="numeric" maxlength="16" /></label><label><span class="mb-2 block text-sm font-bold text-stone-700">Nomor KK <span class="font-normal text-stone-400">(opsional)</span></span><x-input wire:model="movementForm.family_card_number" inputmode="numeric" maxlength="16" /></label><label><span class="mb-2 block text-sm font-bold text-stone-700">Nama Lengkap</span><x-input wire:model="movementForm.full_name" /></label><label><span class="mb-2 block text-sm font-bold text-stone-700">Nama Panggilan <span class="font-normal text-stone-400">(opsional)</span></span><x-input wire:model="movementForm.nickname" /></label><label><span class="mb-2 block text-sm font-bold text-stone-700">Jenis Kelamin</span><x-select wire:model="movementForm.gender"><option value="">Pilih</option><option value="MALE">Laki-laki</option><option value="FEMALE">Perempuan</option></x-select></label><label><span class="mb-2 block text-sm font-bold text-stone-700">Kewarganegaraan</span><x-select wire:model="movementForm.citizenship"><option value="INDONESIAN_CITIZEN">WNI</option><option value="FOREIGN_CITIZEN">WNA</option></x-select></label><label><span class="mb-2 block text-sm font-bold text-stone-700">Hubungan dalam Keluarga</span><x-select wire:model="movementForm.family_relationship"><option value="HEAD">Kepala Keluarga</option><option value="HUSBAND">Suami</option><option value="WIFE">Istri</option><option value="CHILD">Anak</option><option value="ADOPTED_CHILD">Anak Angkat</option><option value="DOMESTIC_HELPER">Pembantu</option><option value="CHILD_IN_LAW">Menantu</option><option value="GRANDCHILD">Cucu</option><option value="PARENT">Orang Tua</option><option value="PARENT_IN_LAW">Mertua</option><option value="RELATIVE">Famili Lain</option><option value="OTHER">Lainnya</option></x-select></label><label><span class="mb-2 block text-sm font-bold text-stone-700">Tempat Lahir</span><x-input wire:model="movementForm.birth_place" /></label><label><span class="mb-2 block text-sm font-bold text-stone-700">Tanggal Lahir</span><x-input type="date" wire:model="movementForm.birth_date" /></label></div>@endif
        </section>
        <section class="rounded-3xl border border-stone-100 p-4 sm:p-5"><div class="mb-4"><h4 class="font-bold text-stone-800">2. Asal dan Tujuan</h4><p class="text-xs text-stone-400">Pencarian wilayah memuat maksimal 20 hasil secara lazy.</p></div><div class="grid gap-4 sm:grid-cols-2">
            <div>@if($movementForm['movement_type']==='ARRIVAL')<x-searchable-select label="Desa/Kelurahan Asal" search-model="originVillageSearch" select-action="selectOriginVillage" :options="$originVillageOptions" :search-value="$originVillageSearch" :selected-value="$movementForm['origin_village_id']" placeholder="Cari desa asal..." />@else<label><span class="mb-2 block text-sm font-bold text-stone-700">Desa/Kelurahan Asal</span><x-input :value="$originVillageSearch" disabled /></label>@endif @error('movementForm.origin_village_id')<span class="mt-1 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</div>
            <div><x-searchable-select label="Desa/Kelurahan Tujuan" search-model="destinationVillageSearch" select-action="selectDestinationVillage" :options="$destinationVillageOptions" :search-value="$destinationVillageSearch" :selected-value="$movementForm['destination_village_id']" placeholder="Cari desa tujuan..." />@error('movementForm.destination_village_id')<span class="mt-1 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</div>
            <label><span class="mb-2 block text-sm font-bold text-stone-700">Alamat Asal</span><x-textarea rows="2" wire:model="movementForm.origin_address" /></label><label><span class="mb-2 block text-sm font-bold text-stone-700">Alamat Tujuan</span><x-textarea rows="2" wire:model="movementForm.destination_address" /></label><label><span class="mb-2 block text-sm font-bold text-stone-700">Dusun Setempat</span><x-select wire:model.live="movementForm.local_hamlet_id"><option value="">Pilih dusun</option>@foreach($localHamlets as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</x-select>@error('movementForm.local_hamlet_id')<span class="mt-1 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label><label><span class="mb-2 block text-sm font-bold text-stone-700">RT/RW Setempat</span><x-select wire:model="movementForm.local_neighborhood_unit_id"><option value="">Belum ditentukan</option>@foreach($localNeighborhoods as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</x-select></label>
        </div></section>
        <section class="rounded-3xl border border-stone-100 p-4 sm:p-5">
            <div class="mb-4">
                <h4 class="font-bold text-stone-800">3. Rencana Perpindahan & Pelapor</h4>
                <p class="text-xs text-stone-400">{{ $isCitizen ? 'Pelapor mengikuti akun masyarakat yang sedang digunakan.' : 'Pilih pelapor dari Data Penduduk terdaftar (misalnya pemohon sendiri atau keluarga) atau entri manual jika non-warga.' }}</p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4 mb-4">
                <label><span class="mb-2 block text-sm font-bold text-stone-700">Tanggal Pindah</span><x-input type="date" wire:model="movementForm.movement_date" /></label>
                <label><span class="mb-2 block text-sm font-bold text-stone-700">Alasan Pindah</span><x-input wire:model="movementForm.movement_reason" /></label>
                <label><span class="mb-2 block text-sm font-bold text-stone-700">Klasifikasi</span><x-select wire:model="movementForm.movement_classification"><option value="INDIVIDUAL">Perorangan</option><option value="FAMILY">Satu Keluarga</option></x-select></label>
                <label><span class="mb-2 block text-sm font-bold text-stone-700">Jumlah Anggota</span><x-input type="number" min="1" max="99" wire:model="movementForm.family_members_count" /></label>
            </div>

            @if ($isCitizen)
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="rounded-2xl border border-stone-100 bg-stone-50/70 p-3.5">
                        <p class="text-xs text-stone-400">Nama Pelapor</p>
                        <p class="mt-1 font-bold text-stone-800">{{ $movementForm['reporter_name'] ?: auth()->user()->name }}</p>
                        @if($movementForm['reporter_nik'])<p class="text-xs tabular-nums text-stone-500">NIK {{ $movementForm['reporter_nik'] }}</p>@endif
                    </div>
                    <label><span class="mb-2 block text-sm font-bold text-stone-700">Hubungan Pelapor</span><x-select wire:model="movementForm.reporter_relationship"><option value="SELF">Diri Sendiri</option><option value="SPOUSE">Suami/Istri</option><option value="CHILD">Anak</option><option value="PARENT">Orang Tua</option><option value="FAMILY">Keluarga</option><option value="OTHER">Lainnya</option></x-select></label>
                </div>
            @else
                <div class="space-y-4 border-t border-stone-100 pt-4">
                    @unless ($reporterManual)
                        <div>
                            <x-searchable-select label="Penduduk Sebagai Pelapor" search-model="reporterSearch" select-action="selectReporter" :options="$reporterOptions" :search-value="$reporterSearch" :selected-value="$movementForm['reporter_resident_id']" placeholder="Ketik nama atau NIK penduduk pelapor..." empty-text="Penduduk pelapor tidak ditemukan dalam data desa." />
                            @error('movementForm.reporter_resident_id')<span class="mt-1 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror

                            @if ($movementForm['movement_type'] === 'DEPARTURE' && ! empty($movementForm['resident_id']))
                                <div class="mt-3 flex flex-wrap items-center gap-2">
                                    <span class="text-xs font-semibold text-stone-500">Pilihan Cepat:</span>
                                    <button type="button" wire:click="selectApplicantAsReporter" class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-emerald-200 transition hover:bg-emerald-100">
                                        <x-icon name="plus" class="h-3 w-3" /> Pemohon Sendiri Sebagai Pelapor ({{ $movementForm['full_name'] }})
                                    </button>
                                </div>
                            @endif

                            @if (! empty($movementForm['reporter_resident_id']))
                                <div class="mt-3 flex items-center justify-between rounded-2xl border border-emerald-100 bg-emerald-50/60 p-3.5 text-xs">
                                    <div>
                                        <p class="font-bold text-emerald-950">{{ $movementForm['reporter_name'] }}</p>
                                        <p class="text-emerald-700">NIK: {{ $movementForm['reporter_nik'] }} · Data Penduduk Terdaftar</p>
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
                                <label><span class="mb-1 block text-xs font-bold text-stone-700">Nama Pelapor Manual</span><x-input wire:model="movementForm.reporter_name" placeholder="Nama lengkap pelapor..." />@error('movementForm.reporter_name')<span class="mt-1 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                                <label><span class="mb-1 block text-xs font-bold text-stone-700">NIK Pelapor Manual</span><x-input wire:model="movementForm.reporter_nik" inputmode="numeric" maxlength="16" placeholder="NIK 16 digit..." />@error('movementForm.reporter_nik')<span class="mt-1 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                                <label class="sm:col-span-2"><span class="mb-1 block text-xs font-bold text-stone-700">Alasan Pelapor Non-Warga</span><x-input wire:model="movementForm.reporter_manual_reason" placeholder="Contoh: Keluarga pemohon di wilayah luar desa / pendamping dinas" />@error('movementForm.reporter_manual_reason')<span class="mt-1 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                            </div>
                        </div>
                    @endunless

                    <div class="grid gap-4 sm:grid-cols-2">
                        <label><span class="mb-2 block text-sm font-bold text-stone-700">Hubungan Pelapor</span><x-select wire:model="movementForm.reporter_relationship"><option value="SELF">Diri Sendiri</option><option value="SPOUSE">Suami/Istri</option><option value="CHILD">Anak</option><option value="PARENT">Orang Tua</option><option value="FAMILY">Keluarga</option><option value="OTHER">Lainnya</option></x-select></label>
                    </div>
                </div>
            @endif
        </section>
    </div>
    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-stone-100 {{ ($fullPage ?? false) ? 'bg-stone-50/70 p-5 sm:px-8' : 'p-5' }}">
        <div>@if($errors->any())<p class="max-w-md text-sm font-semibold text-rose-600">{{ $errors->first() }} Periksa kolom bertanda merah.</p>@else<p class="text-xs text-stone-400">Persetujuan surat tidak langsung memutasi Data Penduduk.</p>@endif</div>
        <div class="flex gap-3">
            <x-button variant="secondary" wire:click="closeForm">Batal</x-button>
            <x-button type="submit" wire:loading.attr="disabled" wire:target="save"><span wire:loading.remove wire:target="save">Ajukan Surat</span><span wire:loading wire:target="save">Mengirim...</span></x-button>
        </div>
    </div>
</form>
