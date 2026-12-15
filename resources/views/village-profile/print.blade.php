<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Profil {{ ucfirst($village->type) }} {{ $village->name }} - Tahun {{ $report['year'] }}</title>
    <style>
        @page { size: A4 portrait; margin: 14mm; }
        * { box-sizing: border-box; }
        body {
            font-family: Arial, Helvetica, sans-serif;
            color: #1c1917;
            font-size: 11px;
            line-height: 1.45;
            margin: 0;
            padding: 16px;
            background: #f5f5f4;
        }
        .sheet {
            max-width: 210mm;
            margin: 0 auto;
            background: #fff;
            padding: 16mm 14mm;
            box-shadow: 0 4px 24px rgba(0,0,0,.08);
        }
        .toolbar {
            max-width: 210mm;
            margin: 0 auto 12px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
        }
        .btn-print {
            background: #059669;
            color: #fff;
            border: 0;
            border-radius: 8px;
            padding: 9px 16px;
            font-weight: 700;
            cursor: pointer;
            font-size: 12px;
        }
        .kop {
            display: table;
            width: 100%;
            border-bottom: 3px double #1c1917;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }
        .kop-logo { display: table-cell; width: 72px; vertical-align: middle; text-align: center; }
        .kop-logo img { width: 58px; height: auto; max-height: 62px; }
        .kop-text { display: table-cell; vertical-align: middle; text-align: center; padding-right: 72px; }
        .kop-text .l1 { font-size: 12px; font-weight: 700; }
        .kop-text .l2 { font-size: 11.5px; font-weight: 700; }
        .kop-text .l3 { font-size: 14.5px; font-weight: 700; margin-top: 2px; }
        .kop-text .l4 { font-size: 9.5px; color: #44403c; margin-top: 2px; }

        .doc-header { text-align: center; margin: 12px 0 18px; }
        .doc-header h1 { font-size: 16px; margin: 0 0 4px; letter-spacing: .4px; text-transform: uppercase; }
        .doc-header p { margin: 0; font-size: 11px; color: #57534e; }

        h2.chapter {
            font-size: 12.5px;
            background: #ecfdf5;
            border-left: 4px solid #059669;
            padding: 6px 10px;
            margin: 18px 0 8px;
            text-transform: uppercase;
            page-break-after: avoid;
        }
        h3.subchapter {
            font-size: 11px;
            margin: 12px 0 6px;
            color: #065f46;
            page-break-after: avoid;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            page-break-inside: auto;
        }
        tr { page-break-inside: avoid; }
        th, td {
            border: 1px solid #d6d3d1;
            padding: 4px 6px;
            vertical-align: top;
            font-size: 9.5px;
        }
        th {
            background: #f5f5f4;
            text-align: left;
            font-weight: 700;
            font-size: 9px;
        }
        .num { text-align: right; font-variant-numeric: tabular-nums; }
        .center { text-align: center; }
        .kv td:first-child { width: 40%; font-weight: 600; background: #fafaf9; }
        .signs { margin-top: 24px; border: 0; }
        .signs td { border: 0; width: 50%; text-align: center; padding-top: 8px; font-size: 10.5px; }
        .space { height: 52px; }
        .muted { color: #78716c; }
        .page-break { page-break-before: always; }

        @media print {
            body { background: #fff; padding: 0; }
            .sheet { box-shadow: none; padding: 0; max-width: none; }
            .toolbar { display: none; }
        }
    </style>
</head>
<body>
    @php($p = $village->currentProfile)
    @php($regencyName = mb_strtoupper(($village->district?->regency?->type ?: 'Kabupaten').' '.($village->district?->regency?->name ?? 'MAMUJU TENGAH')))

    <div class="toolbar">
        <div class="muted">Dokumen Lengkap Profil {{ ucfirst($village->type) }} (Format Prodeskel) &middot; Dicetak {{ $report['generated_at']->translatedFormat('d F Y H:i') }}</div>
        <button type="button" class="btn-print" onclick="window.print()">Cetak / Simpan PDF</button>
    </div>

    <div class="sheet">
        <div class="kop">
            <div class="kop-logo">
                @if($report['logo_data_uri'])
                    <img src="{{ $report['logo_data_uri'] }}" alt="Logo">
                @endif
            </div>
            <div class="kop-text">
                <div class="l1">PEMERINTAH {{ $regencyName }}</div>
                <div class="l2">KECAMATAN {{ mb_strtoupper($village->district?->name ?? '—') }}</div>
                <div class="l3">PEMERINTAH {{ mb_strtoupper($village->type ?: 'DESA') }} {{ mb_strtoupper($village->name) }}</div>
                <div class="l4">
                    Alamat: {{ $p?->office_address ?: 'Kantor Desa '.$village->name }}
                    @php($contacts = collect([$p?->phone, $p?->email])->filter()->implode(' / '))
                    @if($contacts !== '')
                        &bull; Kontak: {{ $contacts }}
                    @endif
                </div>
            </div>
        </div>

        <div class="doc-header">
            <h1>LAPORAN PROFIL {{ mb_strtoupper($village->type ?: 'DESA') }} DAN KELURAHAN</h1>
            <p>{{ ucfirst($village->type) }} {{ $village->name }} &bull; Tahun {{ $report['year'] }}</p>
        </div>

        {{-- DAFTAR ISIAN IDENTITAS DESA --}}
        <h2 class="chapter">Daftar Isian Identitas {{ ucfirst($village->type) }}</h2>
        <table class="kv">
            <tr><td>Desa / Kelurahan</td><td>{{ $village->name }} ({{ ucfirst($village->type) }})</td></tr>
            <tr><td>Kode Kemendagri / Kode Lokal</td><td>{{ $village->code }} / {{ $p?->local_code ?: '—' }}</td></tr>
            <tr><td>Kecamatan</td><td>{{ $village->district?->name ?? '—' }}</td></tr>
            <tr><td>Kabupaten / Kota</td><td>{{ $village->district?->regency?->name ?? '—' }}</td></tr>
            <tr><td>Provinsi</td><td>{{ $village->district?->regency?->province?->name ?? '—' }}</td></tr>
            <tr><td>Kepala {{ ucfirst($village->type) }}</td><td>{{ $report['head']?->name ?? '—' }}</td></tr>
            <tr><td>Sekretaris {{ ucfirst($village->type) }}</td><td>{{ $report['secretary']?->name ?? '—' }}</td></tr>
            <tr><td>Alamat Kantor</td><td>{{ $p?->office_address ?: '—' }}</td></tr>
            <tr><td>Telepon / Email / Website</td><td>{{ collect([$p?->phone, $p?->email, $p?->website])->filter()->implode(' · ') ?: '—' }}</td></tr>
            <tr><td>Hari Jadi</td><td>{{ $p?->anniversary_date?->translatedFormat('d F Y') ?? '—' }}</td></tr>
            <tr><td>Luas Wilayah &amp; Koordinat Kantor</td><td>{{ $p?->area_size ? $p->area_size.' '.$p->area_unit : '—' }} &bull; {{ $p?->office_latitude ? $p->office_latitude.', '.$p->office_longitude : '—' }}</td></tr>
            <tr><td>Visi</td><td>{{ $p?->vision ?: '—' }}</td></tr>
            <tr>
                <td>Misi</td>
                <td>
                    @if(!empty($p?->missions))
                        <ol style="margin:0; padding-left:16px;">
                            @foreach($p->missions as $m)<li>{{ $m }}</li>@endforeach
                        </ol>
                    @else
                        —
                    @endif
                </td>
            </tr>
            <tr><td>Moto</td><td>{{ $p?->motto ?: '—' }}</td></tr>
        </table>

        {{-- BAB I. POTENSI SUMBER DAYA ALAM, WILAYAH & PERTANAHAN --}}
        <h2 class="chapter">I. Potensi Sumber Daya Alam, Wilayah &amp; Pertanahan</h2>

        <h3 class="subchapter">A. Hierarki Wilayah Administrasi ({{ $report['territory']['hamlet_count'] }} Dusun, {{ $report['territory']['rw_count'] }} RW, {{ $report['territory']['rt_count'] }} RT)</h3>
        <table>
            <thead>
                <tr><th>No</th><th>Nama Dusun / Lingkungan</th><th class="num">Jumlah RW</th><th class="num">Jumlah RT</th></tr>
            </thead>
            <tbody>
                @forelse($report['territory']['hamlet_rows'] as $i => $h)
                    <tr>
                        <td class="center">{{ $i + 1 }}</td>
                        <td>{{ $h['name'] }}</td>
                        <td class="num">{{ number_format($h['rw_count']) }}</td>
                        <td class="num">{{ number_format($h['rt_count']) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="center muted">Belum ada data dusun.</td></tr>
                @endforelse
            </tbody>
        </table>

        <h3 class="subchapter">B. Pertanahan Desa &amp; Tanah Kas Desa</h3>
        <table>
            <thead>
                <tr><th>Klasifikasi Kepemilikan / Status Persil</th><th class="num">Jumlah Bidang</th><th class="num">Luas (Ha)</th></tr>
            </thead>
            <tbody>
                <tr><td><strong>Total Seluruh Persil Terdata</strong></td><td class="num"><strong>{{ number_format($report['land']['total_parcels']) }}</strong></td><td class="num"><strong>{{ number_format($report['land']['total_area_ha'], 4, ',', '.') }}</strong></td></tr>
                @foreach($report['land']['by_owner'] as $ownerType => $row)
                    <tr><td>&nbsp;&nbsp;- Kepemilikan: {{ $ownerType }}</td><td class="num">{{ number_format($row['count']) }}</td><td class="num">{{ number_format($row['area_ha'], 4, ',', '.') }}</td></tr>
                @endforeach
                @foreach($report['land']['by_certification'] as $certStatus => $row)
                    <tr><td>&nbsp;&nbsp;- Sertifikasi: {{ $certStatus }}</td><td class="num">{{ number_format($row['count']) }}</td><td class="num">{{ number_format($row['area_ha'], 4, ',', '.') }}</td></tr>
                @endforeach
                <tr><td>Sengketa Tanah (Total / Aktif)</td><td class="num">{{ number_format($report['land']['disputes_total']) }} / {{ number_format($report['land']['disputes_open']) }}</td><td class="num">—</td></tr>
            </tbody>
        </table>

        @if(!empty($report['land']['cash_land_rows']))
            <table>
                <thead><tr><th>Tanah Kas Desa (Asal Perolehan)</th><th>Dokumen</th><th>Peruntukan</th><th class="num">Luas (Ha)</th></tr></thead>
                <tbody>
                    @foreach($report['land']['cash_land_rows'] as $cl)
                        <tr><td>{{ $cl['origin'] }}</td><td>{{ $cl['document'] }}</td><td>{{ $cl['land_use'] }}</td><td class="num">{{ number_format($cl['area_ha'], 4, ',', '.') }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        <h3 class="subchapter">C. Potensi Sektor Pertanian &amp; Perikanan</h3>
        <table>
            <thead><tr><th>Sektor</th><th>Indikator</th><th class="num">Capaian</th></tr></thead>
            <tbody>
                <tr><td>Pertanian</td><td>Jumlah Petani Aktif</td><td class="num">{{ number_format($report['agriculture']['farmers_count']) }} orang</td></tr>
                <tr><td>Pertanian</td><td>Jumlah &amp; Luas Lahan Pertanian</td><td class="num">{{ number_format($report['agriculture']['lands_count']) }} bidang ({{ number_format($report['agriculture']['land_area_ha'], 2, ',', '.') }} Ha)</td></tr>
                @foreach($report['agriculture']['by_irrigation'] as $irr => $row)
                    <tr><td>Pertanian</td><td>&nbsp;&nbsp;- Jenis Irigasi: {{ $irr }}</td><td class="num">{{ number_format($row['count']) }} bidang ({{ number_format($row['area_ha'], 2, ',', '.') }} Ha)</td></tr>
                @endforeach
                <tr><td>Pertanian</td><td>Total Siklus Budidaya Tercatat</td><td class="num">{{ number_format($report['agriculture']['cultivations_count']) }} budidaya</td></tr>
                <tr><td>Perikanan</td><td>Pelaku Usaha / Nelayan / Pembudidaya</td><td class="num">{{ number_format($report['fishery']['actors_count']) }} orang</td></tr>
                <tr><td>Perikanan</td><td>Armada Kapal &amp; Fasilitas Perikanan</td><td class="num">{{ number_format($report['fishery']['vessels_count']) }} kapal / {{ number_format($report['fishery']['facilities_count']) }} unit</td></tr>
                <tr><td>Perikanan</td><td>Total Produksi Tangkap &amp; Budidaya</td><td class="num">{{ number_format($report['fishery']['capture_kg'], 2, ',', '.') }} kg tangkap &bull; {{ number_format($report['fishery']['culture_kg'], 2, ',', '.') }} kg budidaya</td></tr>
            </tbody>
        </table>

        @if(!empty($report['agriculture']['harvests']))
            <table>
                <thead><tr><th>Komoditas Panen Pertanian</th><th class="num">Total Produksi</th><th>Satuan</th></tr></thead>
                <tbody>
                    @foreach($report['agriculture']['harvests'] as $h)
                        <tr><td>{{ $h['commodity'] }}</td><td class="num">{{ number_format($h['quantity'], 2, ',', '.') }}</td><td>{{ $h['unit'] }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        {{-- BAB II. POTENSI SUMBER DAYA MANUSIA --}}
        <h2 class="chapter page-break">II. Potensi Sumber Daya Manusia (Kependudukan)</h2>

        <h3 class="subchapter">A. Jumlah Penduduk, Kepala Keluarga &amp; Kepadatan</h3>
        <table class="kv">
            <tr><td>Jumlah Penduduk Laki-laki</td><td>{{ number_format($report['demographics']['male']) }} jiwa</td></tr>
            <tr><td>Jumlah Penduduk Perempuan</td><td>{{ number_format($report['demographics']['female']) }} jiwa</td></tr>
            <tr><td>Jumlah Total Penduduk</td><td><strong>{{ number_format($report['demographics']['total']) }} jiwa</strong></td></tr>
            <tr><td>Jumlah Kepala Keluarga (KK)</td><td>{{ number_format($report['demographics']['kk_count']) }} KK</td></tr>
            <tr><td>Kepadatan Penduduk</td><td>{{ $report['demographics']['density_per_km2'] !== null ? number_format($report['demographics']['density_per_km2'], 2, ',', '.').' jiwa/km²' : '—' }}</td></tr>
            <tr><td>Penyandang Disabilitas / Catatan Khusus</td><td>{{ number_format($report['demographics']['disability_count']) }} disabilitas &bull; {{ number_format($report['demographics']['special_population_count']) }} catatan khusus</td></tr>
        </table>

        <h3 class="subchapter">B. Komposisi Penduduk Menurut Kelompok Usia (5 Tahunan)</h3>
        <table>
            <thead><tr><th>Kelompok Usia</th><th class="num">Laki-laki</th><th class="num">Perempuan</th><th class="num">Total</th></tr></thead>
            <tbody>
                @foreach($report['demographics']['age_brackets'] as $label => $counts)
                    <tr>
                        <td>{{ $label }}</td>
                        <td class="num">{{ number_format($counts['L']) }}</td>
                        <td class="num">{{ number_format($counts['P']) }}</td>
                        <td class="num">{{ number_format($counts['L'] + $counts['P']) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <h3 class="subchapter">C. Tingkat Pendidikan Penduduk</h3>
        <table>
            <thead><tr><th>Tingkat Pendidikan</th><th class="num">Laki-laki</th><th class="num">Perempuan</th><th class="num">Jumlah</th></tr></thead>
            <tbody>
                @forelse($report['demographics']['by_education'] as $row)
                    <tr><td>{{ $row['label'] }}</td><td class="num">{{ number_format($row['L']) }}</td><td class="num">{{ number_format($row['P']) }}</td><td class="num">{{ number_format($row['total']) }}</td></tr>
                @empty
                    <tr><td colspan="4" class="center muted">Belum ada data penduduk.</td></tr>
                @endforelse
            </tbody>
        </table>

        <h3 class="subchapter">D. Mata Pencaharian Pokok / Pekerjaan</h3>
        <table>
            <thead><tr><th>Jenis Pekerjaan</th><th class="num">Laki-laki</th><th class="num">Perempuan</th><th class="num">Jumlah</th></tr></thead>
            <tbody>
                @forelse($report['demographics']['by_occupation'] as $row)
                    <tr><td>{{ $row['label'] }}</td><td class="num">{{ number_format($row['L']) }}</td><td class="num">{{ number_format($row['P']) }}</td><td class="num">{{ number_format($row['total']) }}</td></tr>
                @empty
                    <tr><td colspan="4" class="center muted">Belum ada data pekerjaan penduduk.</td></tr>
                @endforelse
            </tbody>
        </table>

        <h3 class="subchapter">E. Agama, Kewarganegaraan, Perkawinan, Golongan Darah &amp; Jaminan Kesehatan</h3>
        <table>
            <thead><tr><th>Kategori</th><th>Rincian</th><th class="num">L</th><th class="num">P</th><th class="num">Total</th></tr></thead>
            <tbody>
                @foreach($report['demographics']['by_religion'] as $row)
                    <tr><td>Agama</td><td>{{ $row['label'] }}</td><td class="num">{{ number_format($row['L']) }}</td><td class="num">{{ number_format($row['P']) }}</td><td class="num">{{ number_format($row['total']) }}</td></tr>
                @endforeach
                @foreach($report['demographics']['by_citizenship'] as $row)
                    <tr><td>Kewarganegaraan</td><td>{{ $row['label'] }}</td><td class="num">{{ number_format($row['L']) }}</td><td class="num">{{ number_format($row['P']) }}</td><td class="num">{{ number_format($row['total']) }}</td></tr>
                @endforeach
                @foreach($report['demographics']['by_marital_status'] as $row)
                    <tr><td>Status Perkawinan</td><td>{{ $row['label'] }}</td><td class="num">{{ number_format($row['L']) }}</td><td class="num">{{ number_format($row['P']) }}</td><td class="num">{{ number_format($row['total']) }}</td></tr>
                @endforeach
                @foreach($report['demographics']['by_blood_type'] as $row)
                    <tr><td>Golongan Darah</td><td>{{ $row['label'] }}</td><td class="num">{{ number_format($row['L']) }}</td><td class="num">{{ number_format($row['P']) }}</td><td class="num">{{ number_format($row['total']) }}</td></tr>
                @endforeach
                @foreach($report['demographics']['by_bpjs_status'] as $row)
                    <tr><td>Kepesertaan BPJS</td><td>{{ $row['label'] }}</td><td class="num">{{ number_format($row['L']) }}</td><td class="num">{{ number_format($row['P']) }}</td><td class="num">{{ number_format($row['total']) }}</td></tr>
                @endforeach
            </tbody>
        </table>

        {{-- BAB III. POTENSI KELEMBAGAAN & EKONOMI --}}
        <h2 class="chapter page-break">III. Potensi Kelembagaan &amp; Ekonomi Desa</h2>

        <h3 class="subchapter">A. Aparatur Pemerintah Desa ({{ number_format($report['governance']['pemdes_count']) }} Orang Aktif)</h3>
        <table>
            <thead><tr><th>No</th><th>Nama Pejabat</th><th>Jabatan</th><th>NIAP / NIP</th><th>Pendidikan</th><th>Penugasan</th></tr></thead>
            <tbody>
                @forelse($report['governance']['pemdes'] as $i => $o)
                    <tr><td class="center">{{ $i + 1 }}</td><td>{{ $o['name'] }}</td><td>{{ $o['position'] }}</td><td>{{ $o['identifier'] }}</td><td>{{ $o['education'] }}</td><td>{{ $o['appointment_type'] }}</td></tr>
                @empty
                    <tr><td colspan="6" class="center muted">Belum ada data aparat aktif.</td></tr>
                @endforelse
            </tbody>
        </table>

        <h3 class="subchapter">B. Badan Permusyawaratan Desa / BPD ({{ number_format($report['governance']['bpd_count']) }} Orang Aktif)</h3>
        <table>
            <thead><tr><th>No</th><th>Nama Pengurus / Anggota</th><th>Jabatan BPD</th><th>Pendidikan</th></tr></thead>
            <tbody>
                @forelse($report['governance']['bpd'] as $i => $o)
                    <tr><td class="center">{{ $i + 1 }}</td><td>{{ $o['name'] }}</td><td>{{ $o['position'] }}</td><td>{{ $o['education'] }}</td></tr>
                @empty
                    <tr><td colspan="4" class="center muted">Belum ada data pengurus BPD aktif.</td></tr>
                @endforelse
            </tbody>
        </table>

        <h3 class="subchapter">C. Lembaga Kemasyarakatan &amp; Unit Desa ({{ number_format($report['governance']['organizations_count']) }} Lembaga Aktif)</h3>
        <table>
            <thead><tr><th>No</th><th>Nama Lembaga / Unit</th><th>Jenis</th><th>Dasar Hukum / SK</th></tr></thead>
            <tbody>
                @forelse($report['governance']['organizations'] as $i => $org)
                    <tr><td class="center">{{ $i + 1 }}</td><td>{{ $org['name'] }}</td><td>{{ $org['type'] }}</td><td>{{ $org['legal_basis'] }}</td></tr>
                @empty
                    <tr><td colspan="4" class="center muted">Belum ada data lembaga kemasyarakatan aktif.</td></tr>
                @endforelse
            </tbody>
        </table>

        <h3 class="subchapter">D. Lembaga Ekonomi Desa (BUMDes &amp; UMKM)</h3>
        <table class="kv">
            <tr><td>Jumlah BUMDes Terdaftar</td><td>{{ number_format($report['economy']['bumdes_count']) }} lembaga</td></tr>
            @foreach($report['economy']['bumdes_list'] as $b)
                <tr><td>&nbsp;&nbsp;- {{ $b['name'] }}</td><td>{{ $b['units_count'] }} unit usaha ({{ $b['units_names'] }}) &bull; Dasar Hukum: {{ $b['legal_basis'] }}</td></tr>
            @endforeach
            <tr><td>Total Pelaku UMKM Terdata</td><td>{{ number_format($report['economy']['umkm_total']) }} usaha</td></tr>
            @foreach($report['economy']['umkm_by_scale'] as $scale => $cnt)
                <tr><td>&nbsp;&nbsp;- Skala {{ ucfirst(strtolower((string) $scale)) }}</td><td>{{ number_format($cnt) }} usaha</td></tr>
            @endforeach
            @foreach($report['economy']['umkm_by_category'] as $cat => $cnt)
                <tr><td>&nbsp;&nbsp;- Kategori: {{ $cat }}</td><td>{{ number_format($cnt) }} usaha</td></tr>
            @endforeach
        </table>

        {{-- BAB IV. PRASARANA, SARANA, KESEHATAN, PENDIDIKAN & PARIWISATA --}}
        <h2 class="chapter page-break">IV. Prasarana, Sarana, Kesehatan &amp; Pariwisata</h2>

        <h3 class="subchapter">A. Fasilitas Kesehatan ({{ number_format($report['infrastructure']['health_facilities_count']) }} Unit Aktif)</h3>
        <table>
            <thead><tr><th>Nama Fasilitas</th><th>Jenis</th><th class="num">Dokter</th><th class="num">Bidan</th><th class="num">Perawat</th><th class="num">Tempat Tidur</th></tr></thead>
            <tbody>
                @forelse($report['infrastructure']['health_facilities'] as $hf)
                    <tr><td>{{ $hf['name'] }}</td><td>{{ $hf['type'] }}</td><td class="num">{{ $hf['doctors'] }}</td><td class="num">{{ $hf['midwives'] }}</td><td class="num">{{ $hf['nurses'] }}</td><td class="num">{{ $hf['beds'] }}</td></tr>
                @empty
                    <tr><td colspan="6" class="center muted">Belum ada data fasilitas kesehatan.</td></tr>
                @endforelse
            </tbody>
        </table>

        <table class="kv">
            <tr><td>Program Kesehatan &amp; Pemantauan Stunting</td><td>{{ number_format($report['infrastructure']['health_programs_count']) }} program &bull; {{ number_format($report['infrastructure']['stunting_records_count']) }} catatan stunting</td></tr>
            <tr><td>Pasangan Usia Subur (PUS) &amp; Akseptor KB</td><td>{{ number_format($report['infrastructure']['kb_pus_count']) }} PUS &bull; {{ number_format($report['infrastructure']['kb_acceptor_count']) }} akseptor KB</td></tr>
            <tr><td>Anak Tidak Sekolah / Putus Sekolah</td><td>{{ number_format($report['infrastructure']['out_of_school_count']) }} anak terdata</td></tr>
            <tr><td>Destinasi &amp; Daya Tarik Wisata</td><td>{{ number_format($report['infrastructure']['tourism_count']) }} destinasi &bull; {{ number_format($report['infrastructure']['tourism_attractions_count']) }} atraksi</td></tr>
            <tr><td>Aset Pemerintah Desa</td><td>{{ number_format($report['infrastructure']['assets_count']) }} item (Nilai Perolehan Rp {{ number_format($report['infrastructure']['assets_value'], 0, ',', '.') }})</td></tr>
            <tr><td>Inventaris Barang Desa (Baik / Rusak)</td><td>{{ number_format($report['infrastructure']['inventories_good_qty']) }} baik / {{ number_format($report['infrastructure']['inventories_damaged_qty']) }} rusak</td></tr>
        </table>

        @if(!empty($report['infrastructure']['tourism_list']))
            <h3 class="subchapter">B. Daftar Destinasi Wisata Desa</h3>
            <table>
                <thead><tr><th>No</th><th>Nama Destinasi</th><th>Lokasi / Alamat</th><th>Status</th></tr></thead>
                <tbody>
                    @foreach($report['infrastructure']['tourism_list'] as $i => $t)
                        <tr><td class="center">{{ $i + 1 }}</td><td>{{ $t['name'] }}</td><td>{{ $t['address'] }}</td><td>{{ $t['status'] }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        <h3 class="subchapter">C. Prasarana &amp; Sarana Desa ({{ number_format($report['infrastructure']['infrastructures_count']) }} Item Terdata)</h3>
        <table>
            <thead><tr><th>Sub Kategori</th><th>Nama Sarana / Prasarana</th><th class="num">Baik</th><th class="num">Rusak</th><th>Satuan</th><th>Kondisi</th><th>Pengelola</th></tr></thead>
            <tbody>
                @forelse($report['infrastructure']['infrastructures'] as $inf)
                    <tr>
                        <td>{{ $inf['sub_category'] }}</td>
                        <td>{{ $inf['name'] }}</td>
                        <td class="num">{{ rtrim(rtrim(number_format($inf['good_qty'], 2, ',', '.'), '0'), ',') }}</td>
                        <td class="num">{{ rtrim(rtrim(number_format($inf['damaged_qty'], 2, ',', '.'), '0'), ',') }}</td>
                        <td>{{ $inf['unit'] }}</td>
                        <td>{{ $inf['condition'] }}</td>
                        <td>{{ $inf['ownership'] }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="center muted">Belum ada data prasarana dan sarana terdata.</td></tr>
                @endforelse
            </tbody>
        </table>

        <h3 class="subchapter">D. Sarana &amp; Lembaga Pendidikan ({{ number_format($report['infrastructure']['educations_count']) }} Lembaga &bull; {{ number_format($report['infrastructure']['education_teachers_total']) }} Guru &bull; {{ number_format($report['infrastructure']['education_students_total']) }} Siswa)</h3>
        <table>
            <thead><tr><th>Kategori</th><th>Jenjang</th><th>Nama Lembaga</th><th>Akreditasi</th><th>Kepemilikan</th><th class="num">Guru</th><th class="num">Siswa</th></tr></thead>
            <tbody>
                @forelse($report['infrastructure']['educations'] as $edu)
                    <tr>
                        <td>{{ $edu['category'] }}</td>
                        <td>{{ $edu['level'] }}</td>
                        <td>{{ $edu['name'] }}</td>
                        <td>{{ $edu['accreditation'] }}</td>
                        <td>{{ $edu['ownership'] }}</td>
                        <td class="num">{{ number_format($edu['teachers']) }}</td>
                        <td class="num">{{ number_format($edu['students']) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="center muted">Belum ada data lembaga pendidikan terdata.</td></tr>
                @endforelse
            </tbody>
        </table>

        {{-- BAB V. KEUANGAN, PAJAK & ADMINISTRASI PEMERINTAHAN --}}
        <h2 class="chapter page-break">V. Keuangan Desa, Pajak &amp; Kelengkapan Administrasi</h2>

        <h3 class="subchapter">A. Ringkasan &amp; Rincian APBDes Tahun {{ $report['year'] }} ({{ $report['finance']['budget_status'] }})</h3>
        <table class="kv">
            <tr><td>Anggaran Pendapatan (APBDes {{ $report['year'] }})</td><td>Rp {{ number_format($report['finance']['budget_revenue'], 0, ',', '.') }}</td></tr>
            <tr><td>Anggaran Belanja (APBDes {{ $report['year'] }})</td><td>Rp {{ number_format($report['finance']['budget_expenditure'], 0, ',', '.') }}</td></tr>
            <tr><td>Rekening Kas Desa Aktif / Transaksi Keuangan</td><td>{{ number_format($report['finance']['cash_accounts_count']) }} rekening &bull; {{ number_format($report['finance']['transactions_count']) }} transaksi</td></tr>
            <tr><td>Objek Pajak &amp; Retribusi Desa</td><td>{{ number_format($report['finance']['tax_objects_count']) }} objek pajak</td></tr>
            <tr><td>Tagihan / Realisasi Pajak Tahun {{ $report['year'] }}</td><td>Tagihan Rp {{ number_format($report['finance']['tax_bills_amount'], 0, ',', '.') }} &bull; Terbayar Rp {{ number_format($report['finance']['tax_payments_amount'], 0, ',', '.') }}</td></tr>
            <tr><td>Produk Hukum &amp; Persuratan</td><td>{{ number_format($report['administration']['regulations_count']) }} Perdes &bull; {{ number_format($report['administration']['decisions_count']) }} SK Kades &bull; {{ number_format($report['administration']['incoming_letters_count']) }} surat masuk &bull; {{ number_format($report['administration']['outgoing_letters_count']) }} surat keluar</td></tr>
            <tr><td>Pelayanan Publik &amp; Pengaduan</td><td>{{ number_format($report['administration']['document_applications_count']) }} permohonan layanan &bull; {{ number_format($report['administration']['complaints_count']) }} pengaduan</td></tr>
        </table>

        @if(!empty($report['finance']['budget_lines']))
            <table>
                <thead><tr><th>Kode Rekening</th><th>Uraian Anggaran</th><th>Jenis</th><th class="num">Jumlah (Rp)</th></tr></thead>
                <tbody>
                    @foreach($report['finance']['budget_lines'] as $bl)
                        <tr><td>{{ $bl['code'] }}</td><td>{{ $bl['name'] }}</td><td>{{ $bl['type'] }}</td><td class="num">{{ number_format($bl['amount'], 0, ',', '.') }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        <h3 class="subchapter">B. Kelengkapan Buku Administrasi &amp; Register Desa ({{ $report['administration']['register_books_filled'] }} Buku Terisi, {{ $report['administration']['register_entries_total'] }} Entri)</h3>
        <table>
            <thead><tr><th>Kelompok Buku</th><th>Kode</th><th>Nama Buku Administrasi</th><th>Status</th><th class="num">Jumlah Entri</th></tr></thead>
            <tbody>
                @foreach($report['administration']['books_checklist'] as $bk)
                    <tr>
                        <td>{{ $bk['group'] }}</td>
                        <td>{{ $bk['code'] }}</td>
                        <td>{{ $bk['label'] }}</td>
                        <td>{{ $bk['filled'] ? 'Ada / Terisi' : 'Belum Diisi' }}</td>
                        <td class="num">{{ number_format($bk['count']) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        {{-- BAB VI. KESEJAHTERAAN SOSIAL & KONDISI PERUMAHAN --}}
        <h2 class="chapter page-break">VI. Kesejahteraan Sosial, Kondisi Perumahan &amp; Bantuan</h2>
        <table class="kv">
            <tr><td>Keluarga Terdata Profil Sosial Ekonomi</td><td>{{ number_format($report['welfare']['assessed_families_count']) }} KK</td></tr>
            @foreach($report['welfare']['by_welfare_category'] as $cat => $cnt)
                <tr><td>&nbsp;&nbsp;- Kategori Kesejahteraan: {{ $cat }}</td><td>{{ number_format($cnt) }} KK</td></tr>
            @endforeach
            @foreach($report['welfare']['by_dwelling_status'] as $k => $cnt)
                <tr><td>&nbsp;&nbsp;- Status Tempat Tinggal: {{ $k }}</td><td>{{ number_format($cnt) }} KK</td></tr>
            @endforeach
            @foreach($report['welfare']['by_wall_material'] as $k => $cnt)
                <tr><td>&nbsp;&nbsp;- Dinding Rumah: {{ $k }}</td><td>{{ number_format($cnt) }} KK</td></tr>
            @endforeach
            @foreach($report['welfare']['by_floor_material'] as $k => $cnt)
                <tr><td>&nbsp;&nbsp;- Lantai Rumah: {{ $k }}</td><td>{{ number_format($cnt) }} KK</td></tr>
            @endforeach
            @foreach($report['welfare']['by_roof_material'] as $k => $cnt)
                <tr><td>&nbsp;&nbsp;- Atap Rumah: {{ $k }}</td><td>{{ number_format($cnt) }} KK</td></tr>
            @endforeach
            @foreach($report['welfare']['by_water_source'] as $k => $cnt)
                <tr><td>&nbsp;&nbsp;- Sumber Air Minum: {{ $k }}</td><td>{{ number_format($cnt) }} KK</td></tr>
            @endforeach
            @foreach($report['welfare']['by_sanitation'] as $k => $cnt)
                <tr><td>&nbsp;&nbsp;- Sanitasi / Jamban: {{ $k }}</td><td>{{ number_format($cnt) }} KK</td></tr>
            @endforeach
            @foreach($report['welfare']['by_electricity'] as $k => $cnt)
                <tr><td>&nbsp;&nbsp;- Sumber Listrik: {{ $k }}</td><td>{{ number_format($cnt) }} KK</td></tr>
            @endforeach
            @foreach($report['welfare']['by_cooking_fuel'] as $k => $cnt)
                <tr><td>&nbsp;&nbsp;- Bahan Bakar Memasak: {{ $k }}</td><td>{{ number_format($cnt) }} KK</td></tr>
            @endforeach
            <tr><td>Program Bantuan Sosial Desa</td><td>{{ number_format($report['welfare']['programs_count']) }} program</td></tr>
            <tr><td>Total Nilai Penyaluran Bantuan Sosial</td><td>Rp {{ number_format($report['welfare']['distributions_value'], 0, ',', '.') }}</td></tr>
        </table>

        <table class="signs">
            <tr>
                <td>
                    Mengetahui,<br>
                    Kepala {{ ucfirst($village->type) }} {{ $village->name }}
                    <div class="space"></div>
                    <strong><u>{{ $report['head']?->name ?? '................................' }}</u></strong>
                </td>
                <td>
                    {{ $village->name }}, {{ $report['generated_at']->translatedFormat('d F Y') }}<br>
                    Sekretaris {{ ucfirst($village->type) }} {{ $village->name }}
                    <div class="space"></div>
                    <strong><u>{{ $report['secretary']?->name ?? '................................' }}</u></strong>
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
