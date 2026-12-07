<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Profil Lengkap Keluarga - {{ $card->number }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 12mm 15mm 15mm 15mm;
        }
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 8.5pt;
            line-height: 1.35;
            color: #1e293b;
            margin: 0;
            padding: 0;
        }
        .header {
            text-align: center;
            border-bottom: 2.5px solid #0f172a;
            padding-bottom: 6px;
            margin-bottom: 12px;
        }
        .header h3 {
            margin: 0;
            font-size: 11pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .header h2 {
            margin: 2px 0;
            font-size: 13pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #1e3a8a;
        }
        .header p {
            margin: 1px 0;
            font-size: 7.5pt;
            color: #475569;
        }
        .doc-title {
            text-align: center;
            margin: 8px 0 12px 0;
        }
        .doc-title h4 {
            margin: 0;
            font-size: 11pt;
            font-weight: bold;
            text-decoration: underline;
            text-transform: uppercase;
        }
        .doc-title span {
            font-size: 8pt;
            color: #475569;
        }
        .section-box {
            margin-bottom: 10px;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            overflow: hidden;
        }
        .section-header {
            background-color: #f1f5f9;
            padding: 4px 8px;
            font-weight: bold;
            font-size: 8.5pt;
            color: #0f172a;
            border-bottom: 1px solid #cbd5e1;
            text-transform: uppercase;
        }
        .grid-table {
            width: 100%;
            border-collapse: collapse;
        }
        .grid-table td {
            padding: 3px 6px;
            vertical-align: top;
            font-size: 8pt;
        }
        .grid-table td.label {
            width: 20%;
            color: #475569;
            font-weight: 500;
        }
        .grid-table td.colon {
            width: 2%;
            text-align: center;
        }
        .grid-table td.value {
            width: 28%;
            font-weight: 600;
            color: #0f172a;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 4px;
        }
        .data-table th, .data-table td {
            border: 1px solid #cbd5e1;
            padding: 4px 5px;
            font-size: 7.5pt;
        }
        .data-table th {
            background-color: #e2e8f0;
            font-weight: bold;
            text-align: center;
            color: #1e293b;
        }
        .data-table td.center {
            text-align: center;
        }
        .signatures {
            margin-top: 15px;
            width: 100%;
            border-collapse: collapse;
        }
        .signatures td {
            text-align: center;
            vertical-align: top;
            font-size: 8pt;
            width: 33.33%;
            padding: 4px;
        }
        .sig-space {
            height: 50px;
        }
        .badge {
            display: inline-block;
            padding: 1px 4px;
            font-size: 7pt;
            font-weight: bold;
            border-radius: 3px;
            background-color: #e0e7ff;
            color: #3730a3;
        }
        .page-break {
            page-break-after: always;
        }
    </style>
</head>
<body>

    <div class="header">
        <h3>PEMERINTAH KABUPATEN {{ mb_strtoupper($card->village?->district?->regency?->name ?? 'MAMUJU TENGAH') }}</h3>
        <h3>KECAMATAN {{ mb_strtoupper($card->village?->district?->name ?? '-') }}</h3>
        <h2>DESA {{ mb_strtoupper($card->village?->name ?? '-') }}</h2>
        <p>Alamat Kantor: Kantor Desa {{ $card->village?->name ?? '-' }}, Kec. {{ $card->village?->district?->name ?? '-' }}, Kab. {{ $card->village?->district?->regency?->name ?? '-' }}</p>
    </div>

    <div class="doc-title">
        <h4>PROFIL LENGKAP KELUARGA (DATA DASAR KELUARGA)</h4>
        <span>Nomor Kartu Keluarga: <strong>{{ $card->number }}</strong> · Tanggal Cetak: {{ now()->translatedFormat('d F Y') }}</span>
    </div>

    <!-- SEKSI 1: IDENTITAS KELUARGA -->
    <div class="section-box">
        <div class="section-header">I. IDENTITAS KARTU KELUARGA & LOKASI</div>
        <table class="grid-table">
            <tr>
                <td class="label">Nomor Kartu Keluarga</td>
                <td class="colon">:</td>
                <td class="value">{{ $card->number }}</td>
                <td class="label">Nama Kepala Keluarga</td>
                <td class="colon">:</td>
                <td class="value">{{ $card->head?->full_name ?? '-' }}</td>
            </tr>
            <tr>
                <td class="label">Alamat Rumah</td>
                <td class="colon">:</td>
                <td class="value">{{ $card->address }}</td>
                <td class="label">Dusun / Lingkungan</td>
                <td class="colon">:</td>
                <td class="value">{{ $card->hamlet?->name ?? '-' }}</td>
            </tr>
            <tr>
                <td class="label">RT / RW</td>
                <td class="colon">:</td>
                <td class="value">RT {{ $card->neighborhoodUnit?->rt ?? '-' }} / RW {{ $card->neighborhoodUnit?->rw ?? '-' }}</td>
                <td class="label">Kode Pos</td>
                <td class="colon">:</td>
                <td class="value">{{ $card->postal_code ?? '-' }}</td>
            </tr>
            <tr>
                <td class="label">Desa / Kelurahan</td>
                <td class="colon">:</td>
                <td class="value">{{ $card->village?->name ?? '-' }}</td>
                <td class="label">Kecamatan</td>
                <td class="colon">:</td>
                <td class="value">{{ $card->village?->district?->name ?? '-' }}</td>
            </tr>
            <tr>
                <td class="label">Koordinat Rumah (GPS)</td>
                <td class="colon">:</td>
                <td class="value">
                    @if($card->locations->first())
                        {{ number_format($card->locations->first()->latitude, 5) }}, {{ number_format($card->locations->first()->longitude, 5) }}
                    @else
                        <em>Belum dipetakan</em>
                    @endif
                </td>
                <td class="label">Status Verifikasi DDK</td>
                <td class="colon">:</td>
                <td class="value">
                    <span class="badge">{{ $card->verification_status ?? 'VERIFIED' }}</span>
                </td>
            </tr>
            <tr>
                <td class="label">Petugas Pendata (Surveyor)</td>
                <td class="colon">:</td>
                <td class="value">{{ $card->surveyor_name ?? '-' }}</td>
                <td class="label">Tanggal Pendataan</td>
                <td class="colon">:</td>
                <td class="value">{{ $card->registered_at ? $card->registered_at->translatedFormat('d F Y') : '-' }}</td>
            </tr>
        </table>
    </div>

    <!-- SEKSI 2: ANGGOTA KELUARGA -->
    <div class="section-box">
        <div class="section-header">II. SUSUNAN ANGGOTA KELUARGA ({{ $card->members->count() }} Orang)</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 20px;">No</th>
                    <th>Nama Lengkap</th>
                    <th>NIK</th>
                    <th>Hubungan</th>
                    <th>JK</th>
                    <th>Tempat, Tgl Lahir</th>
                    <th>Pendidikan</th>
                    <th>Pekerjaan</th>
                    <th>Status Kawin</th>
                    <th>BPJS Kesehatan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($card->members as $idx => $member)
                    <tr>
                        <td class="center">{{ $idx + 1 }}</td>
                        <td><strong>{{ $member->full_name }}</strong></td>
                        <td class="center">{{ $member->nik }}</td>
                        <td class="center">{{ $member->family_relationship }}</td>
                        <td class="center">{{ $member->gender }}</td>
                        <td>{{ $member->birth_place }}, {{ $member->birth_date?->format('d-m-Y') }}</td>
                        <td>{{ $member->education }}</td>
                        <td>{{ $member->occupation }}</td>
                        <td class="center">{{ $member->marital_status }}</td>
                        <td class="center">
                            @if($member->bpjs_number)
                                {{ $member->bpjs_number }} ({{ $member->bpjs_status ?? 'ACTIVE' }})
                            @else
                                <span style="color: #94a3b8;">-</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" class="center">Tidak ada anggota keluarga terdaftar.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @php
        $profile = $card->latestSocioeconomicProfile;
        $kb = $card->latestPlanningRecord;
        $resilience = $card->latestResilienceRecord;
        $decile = $card->decileRecords->first();
    @endphp

    <!-- SEKSI 3: RUMAH TINGGAL & LINGKUNGAN -->
    <div class="section-box">
        <div class="section-header">III. KONDISI FISIK RUMAH TINGGAL & SANITASI</div>
        <table class="grid-table">
            <tr>
                <td class="label">Status Kepemilikan Rumah</td>
                <td class="colon">:</td>
                <td class="value">{{ $profile?->dwelling_status ?? '-' }}</td>
                <td class="label">Jenis Fisik Bangunan</td>
                <td class="colon">:</td>
                <td class="value">{{ $profile?->house_type ?? 'RUMAH_TAPAK' }}</td>
            </tr>
            <tr>
                <td class="label">Luas Bangunan / Tanah</td>
                <td class="colon">:</td>
                <td class="value">{{ $profile?->building_area_sqm ? $profile->building_area_sqm.' m²' : '-' }} / {{ $profile?->land_area_sqm ? $profile->land_area_sqm.' m²' : '-' }}</td>
                <td class="label">Jumlah Kamar / Penghuni</td>
                <td class="colon">:</td>
                <td class="value">{{ $profile?->room_count ?? '-' }} Kamar / {{ $profile?->occupant_count ?? $card->members->count() }} Orang</td>
            </tr>
            <tr>
                <td class="label">Bahan Lantai / Dinding / Atap</td>
                <td class="colon">:</td>
                <td class="value">{{ $profile?->floor_material ?? '-' }} / {{ $profile?->wall_material ?? '-' }} / {{ $profile?->roof_material ?? '-' }}</td>
                <td class="label">Sumber Air Bersih</td>
                <td class="colon">:</td>
                <td class="value">{{ $profile?->drinking_water_source ?? '-' }}</td>
            </tr>
            <tr>
                <td class="label">Sanitasi & Jamban Keluarga</td>
                <td class="colon">:</td>
                <td class="value">{{ $profile?->latrine_type ?? $profile?->sanitation ?? '-' }}</td>
                <td class="label">Sumber & Daya Listrik</td>
                <td class="colon">:</td>
                <td class="value">{{ $profile?->electricity_source ?? 'PLN' }} ({{ $profile?->electricity_power_va ?? '-' }})</td>
            </tr>
            <tr>
                <td class="label">Akses Internet Rumah</td>
                <td class="colon">:</td>
                <td class="value">{{ $profile?->has_internet ? 'Ada (Tersedia)' : 'Tidak Ada' }}</td>
                <td class="label">Bahan Bakar Masak & Sampah</td>
                <td class="colon">:</td>
                <td class="value">{{ $profile?->cooking_fuel ?? '-' }} / {{ $profile?->waste_disposal_type ?? '-' }}</td>
            </tr>
            <tr>
                <td class="label">Potensi Risiko Bencana</td>
                <td class="colon">:</td>
                <td class="value">Banjir: {{ $profile?->flood_risk ?? 'TIDAK_RAWAN' }} · Longsor: {{ $profile?->landslide_risk ?? 'TIDAK_RAWAN' }}</td>
                <td class="label">Kondisi Drainase Lingkungan</td>
                <td class="colon">:</td>
                <td class="value">{{ $profile?->drainage_condition ?? '-' }}</td>
            </tr>
        </table>
    </div>

    <!-- SEKSI 4: SOSIAL EKONOMI & KETAHANAN KELUARGA -->
    <div class="section-box">
        <div class="section-header">IV. KONDISI SOSIAL EKONOMI, KB & KETAHANAN KELUARGA</div>
        <table class="grid-table">
            <tr>
                <td class="label">Kategori Kesejahteraan BKKBN</td>
                <td class="colon">:</td>
                <td class="value"><strong>{{ $resilience?->welfare_category ?? $profile?->welfare_category ?? 'SEJAHTERA_I' }}</strong></td>
                <td class="label">Desil Kesejahteraan (P3KE)</td>
                <td class="colon">:</td>
                <td class="value">
                    @if($decile)
                        Desil {{ $decile->decile }} ({{ $decile->source }})
                    @else
                        <em>Belum terdaftar</em>
                    @endif
                </td>
            </tr>
            <tr>
                <td class="label">Penghasilan / Pengeluaran</td>
                <td class="colon">:</td>
                <td class="value">
                    Rp {{ number_format($profile?->monthly_income ?? 0, 0, ',', '.') }} / 
                    Rp {{ number_format($profile?->monthly_expense ?? 0, 0, ',', '.') }}
                </td>
                <td class="label">Kepemilikan Aset Keluarga</td>
                <td class="colon">:</td>
                <td class="value">
                    Rumah: {{ $profile?->has_house_asset ? 'Ya' : 'Tdk' }} ·
                    Tanah: {{ $profile?->has_land_asset ? 'Ya' : 'Tdk' }} ·
                    Kendaraan: {{ $profile?->has_vehicle_asset ? 'Ya' : 'Tdk' }} ·
                    Usaha: {{ $profile?->has_business_asset ? 'Ya ('.$profile->business_count.')' : 'Tdk' }}
                </td>
            </tr>
            <tr>
                <td class="label">Status Pasangan Usia Subur (PUS)</td>
                <td class="colon">:</td>
                <td class="value">{{ $kb?->is_pus ? 'Ya (PUS)' : 'Bukan PUS' }}</td>
                <td class="label">Peserta KB Aktif & Metode</td>
                <td class="colon">:</td>
                <td class="value">
                    {{ $kb?->is_acceptor ? 'Ya · '.$kb->contraceptive_type : 'Bukan Peserta KB' }}
                    @if($kb?->service_place) (Faskes: {{ $kb->service_place }}) @endif
                </td>
            </tr>
            <tr>
                <td class="label">Jumlah Anak (Hidup / Meninggal)</td>
                <td class="colon">:</td>
                <td class="value">{{ $kb?->living_children_count ?? 0 }} Hidup / {{ $kb?->deceased_children_count ?? 0 }} Meninggal</td>
                <td class="label">Usia Kawin Pertama</td>
                <td class="colon">:</td>
                <td class="value">{{ $kb?->first_marriage_age ? $kb->first_marriage_age.' Tahun' : '-' }}</td>
            </tr>
            <tr>
                <td class="label">Keikutsertaan Poktan Desa</td>
                <td class="colon">:</td>
                <td class="value" colspan="4">
                    BKB (Balita): <strong>{{ $resilience?->joins_bkb ? 'IKUT' : 'TIDAK' }}</strong> · 
                    BKR (Remaja): <strong>{{ $resilience?->joins_bkr ? 'IKUT' : 'TIDAK' }}</strong> · 
                    BKL (Lansia): <strong>{{ $resilience?->joins_bkl ? 'IKUT' : 'TIDAK' }}</strong> · 
                    UPPKA (Ekonomi): <strong>{{ $resilience?->joins_uppka ? 'IKUT' : 'TIDAK' }}</strong> · 
                    PIK-R: <strong>{{ $resilience?->joins_pik_r ? 'IKUT' : 'TIDAK' }}</strong>
                </td>
            </tr>
            <tr>
                <td class="label">Ketahanan Keluarga Terpadu</td>
                <td class="colon">:</td>
                <td class="value" colspan="4">
                    Ekonomi: {{ $resilience?->economic_resilience_status ?? 'BAIK' }} · 
                    Sosial: {{ $resilience?->social_resilience_status ?? 'BAIK' }} · 
                    Psikologi: {{ $resilience?->psychological_resilience_status ?? 'BAIK' }} · 
                    Lingkungan: {{ $resilience?->environmental_resilience_status ?? 'BAIK' }}
                </td>
            </tr>
        </table>
    </div>

    <!-- TANDA TANGAN -->
    <table class="signatures">
        <tr>
            <td>
                Petugas Pendata / Surveyor DDK<br>
                <div class="sig-space"></div>
                <strong>{{ $card->surveyor_name ?? '........................................' }}</strong>
            </td>
            <td>
                Kepala Keluarga<br>
                <div class="sig-space"></div>
                <strong>{{ $card->head?->full_name ?? '........................................' }}</strong>
            </td>
            <td>
                {{ $card->village?->name ?? 'Desa' }}, {{ now()->translatedFormat('d F Y') }}<br>
                Kepala Desa {{ $card->village?->name ?? '' }}<br>
                <div class="sig-space"></div>
                <strong>{{ $card->village?->head_name ?? '........................................' }}</strong>
            </td>
        </tr>
    </table>

</body>
</html>
