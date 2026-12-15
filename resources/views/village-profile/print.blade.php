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
            padding: 5px 7px;
            vertical-align: top;
            font-size: 10px;
        }
        th {
            background: #f5f5f4;
            text-align: left;
            font-weight: 700;
            font-size: 9.5px;
        }
        .num { text-align: right; font-variant-numeric: tabular-nums; }
        .center { text-align: center; }
        .kv td:first-child { width: 38%; font-weight: 600; background: #fafaf9; }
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
        <div class="muted">Dokumen Lengkap Profil {{ ucfirst($village->type) }} (Format Prodeskel) · Dicetak {{ $report['generated_at']->translatedFormat('d F Y H:i') }}</div>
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

        <h3 class="subchapter">A. Hierarki Wilayah Administrasi</h3>
        <table>
            <thead>
                <tr><th>Jumlah Dusun</th><th>Jumlah RW</th><th>Jumlah RT</th><th>Daftar Wilayah Dusun</th></tr>
            </thead>
            <tbody>
                <tr>
                    <td class="center">{{ number_format($report['territory']['hamlet_count']) }}</td>
                    <td class="center">{{ number_format($report['territory']['rw_count']) }}</td>
                    <td class="center">{{ number_format($report['territory']['rt_count']) }}</td>
                    <td>{{ !empty($report['territory']['hamlets']) ? implode(', ', $report['territory']['hamlets']) : '—' }}</td>
                </tr>
            </tbody>
        </table>

        <h3 class="subchapter">B. Pertanahan Desa &amp; Tanah Kas Desa</h3>
        <table>
            <thead>
                <tr><th>Uraian Pertanahan</th><th class="num">Jumlah</th><th class="num">Luas (Ha)</th></tr>
            </thead>
            <tbody>
                <tr><td>Total Persil Tanah Terdata</td><td class="num">{{ number_format($report['land']['total_parcels']) }} persil</td><td class="num">{{ number_format($report['land']['total_area_ha'], 4, ',', '.') }}</td></tr>
                <tr><td>Tanah Kas Desa (Total)</td><td class="num">{{ number_format($report['land']['cash_land']['count']) }} bidang</td><td class="num">{{ number_format($report['land']['cash_land']['total_ha'], 4, ',', '.') }}</td></tr>
                <tr><td>&nbsp;&nbsp;- Sawah / Tegal / Kebun / Kolam / Darat</td><td class="num">—</td><td class="num">{{ number_format($report['land']['cash_land']['rice_field_ha'], 2, ',', '.') }} / {{ number_format($report['land']['cash_land']['dry_field_ha'], 2, ',', '.') }} / {{ number_format($report['land']['cash_land']['garden_ha'], 2, ',', '.') }} / {{ number_format($report['land']['cash_land']['pond_ha'], 2, ',', '.') }} / {{ number_format($report['land']['cash_land']['dry_land_ha'], 2, ',', '.') }}</td></tr>
                <tr><td>Sengketa Tanah (Total / Aktif)</td><td class="num">{{ number_format($report['land']['disputes_total']) }} / {{ number_format($report['land']['disputes_open']) }} kasus</td><td class="num">—</td></tr>
            </tbody>
        </table>

        <h3 class="subchapter">C. Potensi Sektor Pertanian &amp; Perikanan</h3>
        <table>
            <thead>
                <tr><th>Sektor</th><th>Indikator</th><th class="num">Capaian</th></tr>
            </thead>
            <tbody>
                <tr><td rowspan="3">Pertanian</td><td>Jumlah Petani Aktif</td><td class="num">{{ number_format($report['agriculture']['farmers_count']) }} orang</td></tr>
                <tr><td>Jumlah &amp; Luas Lahan Pertanian</td><td class="num">{{ number_format($report['agriculture']['lands_count']) }} bidang ({{ number_format($report['agriculture']['land_area_ha'], 2, ',', '.') }} Ha)</td></tr>
                <tr><td>Total Siklus Budidaya Tercatat</td><td class="num">{{ number_format($report['agriculture']['cultivations_count']) }} budidaya</td></tr>
                <tr><td rowspan="3">Perikanan</td><td>Pelaku Usaha / Nelayan / Pembudidaya</td><td class="num">{{ number_format($report['fishery']['actors_count']) }} orang</td></tr>
                <tr><td>Armada Kapal &amp; Fasilitas Perikanan</td><td class="num">{{ number_format($report['fishery']['vessels_count']) }} kapal / {{ number_format($report['fishery']['facilities_count']) }} unit</td></tr>
                <tr><td>Total Produksi Tangkap &amp; Budidaya</td><td class="num">{{ number_format($report['fishery']['capture_kg'], 2, ',', '.') }} kg tangkap &bull; {{ number_format($report['fishery']['culture_kg'], 2, ',', '.') }} kg budidaya</td></tr>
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
            <tr><td>Penyandang Disabilitas / Kebutuhan Khusus</td><td>{{ number_format($report['demographics']['disability_count']) }} disabilitas &bull; {{ number_format($report['demographics']['special_population_count']) }} catatan khusus</td></tr>
        </table>

        <h3 class="subchapter">B. Komposisi Penduduk Menurut Kelompok Usia</h3>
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

        <h3 class="subchapter">D. Mata Pencaharian Pokok / Pekerjaan (20 Teratas)</h3>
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

        <h3 class="subchapter">E. Agama, Kewarganegaraan &amp; Status Perkawinan</h3>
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

        <h3 class="subchapter">C. Lembaga Ekonomi Desa (BUMDes &amp; UMKM)</h3>
        <table class="kv">
            <tr><td>Jumlah BUMDes Terdaftar</td><td>{{ number_format($report['economy']['bumdes_count']) }} lembaga</td></tr>
            @foreach($report['economy']['bumdes_list'] as $b)
                <tr><td>&nbsp;&nbsp;- {{ $b['name'] }}</td><td>{{ $b['units_count'] }} unit usaha &bull; Dasar Hukum: {{ $b['legal_basis'] }} ({{ $b['status'] }})</td></tr>
            @endforeach
            <tr><td>Total Pelaku UMKM Terdata</td><td>{{ number_format($report['economy']['umkm_total']) }} usaha</td></tr>
            @foreach($report['economy']['umkm_by_scale'] as $scale => $cnt)
                <tr><td>&nbsp;&nbsp;- Skala {{ ucfirst(strtolower((string) $scale)) }}</td><td>{{ number_format($cnt) }} usaha</td></tr>
            @endforeach
        </table>

        {{-- BAB IV. PRASARANA, SARANA, KESEHATAN, PENDIDIKAN & PARIWISATA --}}
        <h2 class="chapter">IV. Prasarana, Sarana, Kesehatan &amp; Pariwisata</h2>
        <table class="kv">
            <tr><td>Fasilitas Kesehatan Aktif</td><td>{{ number_format($report['infrastructure']['health_facilities_count']) }} unit</td></tr>
            <tr><td>Program / Agenda Kesehatan Desa</td><td>{{ number_format($report['infrastructure']['health_programs_count']) }} program</td></tr>
            <tr><td>Pasangan Usia Subur (PUS) &amp; Akseptor KB</td><td>{{ number_format($report['infrastructure']['kb_pus_count']) }} PUS &bull; {{ number_format($report['infrastructure']['kb_acceptor_count']) }} akseptor KB</td></tr>
            <tr><td>Anak Tidak Sekolah / Putus Sekolah</td><td>{{ number_format($report['infrastructure']['out_of_school_count']) }} anak terdata</td></tr>
            <tr><td>Destinasi &amp; Daya Tarik Wisata</td><td>{{ number_format($report['infrastructure']['tourism_count']) }} destinasi &bull; {{ number_format($report['infrastructure']['tourism_attractions_count']) }} atraksi</td></tr>
            <tr><td>Aset Pemerintah Desa</td><td>{{ number_format($report['infrastructure']['assets_count']) }} item (Nilai Perolehan Rp {{ number_format($report['infrastructure']['assets_value'], 0, ',', '.') }})</td></tr>
            <tr><td>Inventaris Barang Desa (Baik / Rusak)</td><td>{{ number_format($report['infrastructure']['inventories_good_qty']) }} baik / {{ number_format($report['infrastructure']['inventories_damaged_qty']) }} rusak</td></tr>
        </table>

        {{-- BAB V. KEUANGAN, PAJAK & ADMINISTRASI PEMERINTAHAN --}}
        <h2 class="chapter">V. Keuangan Desa, Pajak &amp; Kelengkapan Administrasi</h2>
        <table class="kv">
            <tr><td>Status APBDes Tahun {{ $report['year'] }}</td><td>{{ $report['finance']['budget_status'] }}</td></tr>
            <tr><td>Anggaran Pendapatan (APBDes {{ $report['year'] }})</td><td>Rp {{ number_format($report['finance']['budget_revenue'], 0, ',', '.') }}</td></tr>
            <tr><td>Anggaran Belanja (APBDes {{ $report['year'] }})</td><td>Rp {{ number_format($report['finance']['budget_expenditure'], 0, ',', '.') }}</td></tr>
            <tr><td>Rekening Kas Desa Aktif / Transaksi Keuangan</td><td>{{ number_format($report['finance']['cash_accounts_count']) }} rekening &bull; {{ number_format($report['finance']['transactions_count']) }} transaksi</td></tr>
            <tr><td>Objek Pajak &amp; Retribusi Desa</td><td>{{ number_format($report['finance']['tax_objects_count']) }} objek pajak</td></tr>
            <tr><td>Tagihan / Realisasi Pajak Tahun {{ $report['year'] }}</td><td>Tagihan Rp {{ number_format($report['finance']['tax_bills_amount'], 0, ',', '.') }} &bull; Terbayar Rp {{ number_format($report['finance']['tax_payments_amount'], 0, ',', '.') }}</td></tr>
            <tr><td>Produk Hukum Desa (Perdes / SK Kades)</td><td>{{ number_format($report['administration']['regulations_count']) }} Perdes &bull; {{ number_format($report['administration']['decisions_count']) }} SK Kepala Desa</td></tr>
            <tr><td>Administrasi Persuratan</td><td>{{ number_format($report['administration']['incoming_letters_count']) }} surat masuk &bull; {{ number_format($report['administration']['outgoing_letters_count']) }} surat keluar</td></tr>
            <tr><td>Pelayanan Publik &amp; Pengaduan</td><td>{{ number_format($report['administration']['document_applications_count']) }} permohonan layanan &bull; {{ number_format($report['administration']['complaints_count']) }} pengaduan</td></tr>
            <tr><td>Buku Register Desa Terisi ({{ $report['year'] }})</td><td>{{ number_format($report['administration']['register_entries_total']) }} entri pada {{ number_format($report['administration']['register_books_filled']) }} buku register</td></tr>
        </table>

        {{-- BAB VI. KESEJAHTERAAN SOSIAL --}}
        <h2 class="chapter">VI. Kesejahteraan Sosial &amp; Bantuan Masyarakat</h2>
        <table class="kv">
            <tr><td>Keluarga Terdata Profil Sosial Ekonomi</td><td>{{ number_format($report['welfare']['assessed_families_count']) }} KK</td></tr>
            @foreach($report['welfare']['by_welfare_category'] as $cat => $cnt)
                <tr><td>&nbsp;&nbsp;- {{ $cat }}</td><td>{{ number_format($cnt) }} KK</td></tr>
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
