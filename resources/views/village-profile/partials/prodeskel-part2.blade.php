@php
    use App\Support\ProdeskelTemplateCatalog as Ptc;
    $p = $village->currentProfile;
    $extra = $report['prodeskel_extra'] ?? [];
    $pdrbExtra = $extra['pdrb_economy'] ?? [];
    $eduHealthExtra = $extra['education_health_extra'] ?? [];
    $secPolExtra = $extra['security_politics'] ?? [];
    $val2 = fn (array $arr, string $path, string $fallback = '—') => ($v = data_get($arr, $path)) !== null && $v !== '' ? $v : $fallback;
@endphp

{{-- ==================== BAGIAN 2: DATA TINGKAT PERKEMBANGAN DESA DAN KELURAHAN ==================== --}}
<div class="doc-header page-break">
    <h1>DATA TINGKAT PERKEMBANGAN {{ mb_strtoupper($village->type ?: 'DESA') }} DAN KELURAHAN</h1>
    <p>{{ ucfirst($village->type) }} {{ $village->name }} &bull; Tahun {{ $report['year'] }}</p>
</div>

<h2 class="chapter">I. Perkembangan Kependudukan &amp; II. Ekonomi Masyarakat</h2>
<table class="kv">
    <tr><td>Jumlah Penduduk Tahun Ini (L / P / Total)</td><td>{{ number_format($report['demographics']['male']) }} L &bull; {{ number_format($report['demographics']['female']) }} P &bull; <strong>{{ number_format($report['demographics']['total']) }} jiwa</strong></td></tr>
    <tr><td>Jumlah Kepala Keluarga (KK) Tahun Ini</td><td>{{ number_format($report['demographics']['kk_count']) }} KK</td></tr>
    <tr><td>Keluarga Terdata Profil Sosial Ekonomi</td><td>{{ number_format($report['welfare']['assessed_families_count']) }} KK</td></tr>
    @foreach($report['welfare']['by_welfare_category'] as $cat => $cnt)
        <tr><td>&nbsp;&nbsp;- Kategori Kesejahteraan: {{ $cat }}</td><td>{{ number_format($cnt) }} KK</td></tr>
    @endforeach
    <tr><td>Program &amp; Nilai Penyaluran Bantuan Sosial Desa</td><td>{{ number_format($report['welfare']['programs_count']) }} program &bull; Rp {{ number_format($report['welfare']['distributions_value'], 0, ',', '.') }}</td></tr>
</table>

<h2 class="chapter page-break">III. Produk Domestik {{ ucfirst($village->type) }} / Kelurahan (PDRB Desa)</h2>
<table>
    <thead><tr><th>Sektor / Subsektor</th><th>Indikator</th><th class="num">Nilai / Capaian</th></tr></thead>
    <tbody>
        @foreach(Ptc::pdrbSectors() as $sectorName => $metrics)
            <tr><td colspan="3" style="background:#f5f5f4; font-weight:700;">{{ $sectorName }}</td></tr>
            @foreach($metrics as $m)
                <tr><td></td><td>{{ $m }}</td><td class="num">{{ $val2($pdrbExtra, "pdrb.{$sectorName}.{$m}") }}</td></tr>
            @endforeach
        @endforeach
        <tr><td colspan="2"><strong>NILAI TOTAL PENDAPATAN DOMESTIK DESA/KELURAHAN BRUTO SEMUA SEKTOR</strong></td><td class="num"><strong>Rp {{ $val2($pdrbExtra, 'total_pdrb') }}</strong></td></tr>
    </tbody>
</table>

<h2 class="chapter page-break">IV. Pendapatan Perkapita, V. Struktur Mata Pencaharian &amp; VI–VII. Aset Ekonomi &amp; Perumahan</h2>
<table>
    <thead><tr><th>Sektor Usaha</th><th class="num">Rumah Tangga</th><th class="num">Anggota Rumah Tangga</th><th class="num">Pendapatan Perkapita (Rp/th)</th></tr></thead>
    <tbody>
        @foreach(['Pertanian', 'Perkebunan', 'Peternakan', 'Perikanan', 'Kerajinan', 'Pertambangan', 'Kehutanan', 'Industri Kecil, Menengah & Besar', 'Jasa dan Perdagangan'] as $sec)
            <tr><td>{{ $sec }}</td><td class="num">—</td><td class="num">—</td><td class="num">Rp —</td></tr>
        @endforeach
    </tbody>
</table>

<h3 class="subchapter">Kondisi Perumahan &amp; Sanitasi Keluarga (Basis Data Sosial Ekonomi)</h3>
<table class="kv">
    @foreach($report['welfare']['by_dwelling_status'] as $k => $cnt)
        <tr><td>Status Tempat Tinggal: {{ $k }}</td><td>{{ number_format($cnt) }} KK</td></tr>
    @endforeach
    @foreach($report['welfare']['by_wall_material'] as $k => $cnt)
        <tr><td>Dinding Rumah: {{ $k }}</td><td>{{ number_format($cnt) }} KK</td></tr>
    @endforeach
    @foreach($report['welfare']['by_floor_material'] as $k => $cnt)
        <tr><td>Lantai Rumah: {{ $k }}</td><td>{{ number_format($cnt) }} KK</td></tr>
    @endforeach
    @foreach($report['welfare']['by_roof_material'] as $k => $cnt)
        <tr><td>Atap Rumah: {{ $k }}</td><td>{{ number_format($cnt) }} KK</td></tr>
    @endforeach
    @foreach($report['welfare']['by_water_source'] as $k => $cnt)
        <tr><td>Sumber Air Minum: {{ $k }}</td><td>{{ number_format($cnt) }} KK</td></tr>
    @endforeach
    @foreach($report['welfare']['by_sanitation'] as $k => $cnt)
        <tr><td>Sanitasi / Jamban: {{ $k }}</td><td>{{ number_format($cnt) }} KK</td></tr>
    @endforeach
    @foreach($report['welfare']['by_electricity'] as $k => $cnt)
        <tr><td>Sumber Listrik: {{ $k }}</td><td>{{ number_format($cnt) }} KK</td></tr>
    @endforeach
    @foreach($report['welfare']['by_cooking_fuel'] as $k => $cnt)
        <tr><td>Bahan Bakar Memasak: {{ $k }}</td><td>{{ number_format($cnt) }} KK</td></tr>
    @endforeach
    @if(empty($report['welfare']['by_dwelling_status']) && empty($report['welfare']['by_wall_material']))
        <tr><td>Rumah Menurut Dinding / Lantai / Atap / Sumber Air / Jamban / Listrik</td><td>Belum ada entri profil sosial ekonomi keluarga</td></tr>
    @endif
</table>

<h2 class="chapter page-break">VIII. Pendidikan Masyarakat &amp; IX. Kesehatan Masyarakat</h2>
<table class="kv">
    <tr><td>Anak Tidak Sekolah / Putus Sekolah</td><td>{{ number_format($report['infrastructure']['out_of_school_count']) }} anak terdata</td></tr>
    <tr><td>Rasio Guru &amp; Siswa Terdata</td><td>{{ number_format($report['infrastructure']['education_teachers_total']) }} guru &bull; {{ number_format($report['infrastructure']['education_students_total']) }} siswa</td></tr>
    <tr><td>Program Kesehatan &amp; Pemantauan Stunting</td><td>{{ number_format($report['infrastructure']['health_programs_count']) }} program &bull; {{ number_format($report['infrastructure']['stunting_records_count']) }} catatan stunting</td></tr>
    <tr><td>Pasangan Usia Subur (PUS) &amp; Akseptor KB</td><td>{{ number_format($report['infrastructure']['kb_pus_count']) }} PUS &bull; {{ number_format($report['infrastructure']['kb_acceptor_count']) }} akseptor KB</td></tr>
</table>

<table>
    <thead><tr><th>Kelembagaan Pendidikan Masyarakat</th><th class="num">Jumlah</th><th>Satuan</th></tr></thead>
    <tbody>
        @foreach(Ptc::communityEducationInstitutions() as [$label, $unit])
            <tr><td>{{ $label }}</td><td class="num">{{ $val2($eduHealthExtra, "community_education.{$label}.count") }}</td><td>{{ $unit }} ({{ $val2($eduHealthExtra, "community_education.{$label}.participants", '0') }} peserta)</td></tr>
        @endforeach
    </tbody>
</table>

<table>
    <thead><tr><th>Wabah Penyakit (1 Tahun)</th><th class="num">Kejadian</th><th class="num">Meninggal</th><th>Penderita Penyakit Kronis</th><th class="num">Penderita</th><th>Dirawat di</th></tr></thead>
    <tbody>
        @php($outbreaks = Ptc::diseaseOutbreaks())
        @php($chronics = Ptc::chronicDiseases())
        @for($i = 0; $i < max(count($outbreaks), count($chronics)); $i++)
            @php($obName = $outbreaks[$i] ?? null)
            @php($chName = $chronics[$i] ?? null)
            <tr>
                <td>{{ $obName ?? '—' }}</td><td class="num">{{ $obName ? $val2($eduHealthExtra, "outbreaks.{$obName}.cases") : '—' }}</td><td class="num">{{ $obName ? $val2($eduHealthExtra, "outbreaks.{$obName}.deaths") : '—' }}</td>
                <td>{{ $chName ?? '—' }}</td><td class="num">{{ $chName ? $val2($eduHealthExtra, "chronics.{$chName}") : '—' }}</td><td>Rumah / RS / Puskesmas</td>
            </tr>
        @endfor
    </tbody>
</table>

<h2 class="chapter page-break">X. Keamanan dan Ketertiban &amp; Semangat Kegotongroyongan</h2>
<table>
    <thead><tr><th>Kategori Keamanan &amp; Ketertiban</th><th>Indikator</th><th class="num">Jumlah Kasus</th></tr></thead>
    <tbody>
        @foreach(Ptc::securityCategories() as $secCat => $items)
            <tr><td colspan="3" style="background:#f5f5f4; font-weight:700;">{{ $secCat }}</td></tr>
            @foreach($items as $item)
                <tr><td></td><td>{{ $item }}</td><td class="num">{{ $val2($secPolExtra, "security.{$secCat}.{$item}") }}</td></tr>
            @endforeach
        @endforeach
    </tbody>
</table>

<table>
    <thead><tr><th>No</th><th>Semangat Kegotongroyongan Penduduk</th><th>Status</th></tr></thead>
    <tbody>
        @foreach(Ptc::mutualAidActivities() as $i => $act)
            <tr><td class="center">{{ $i + 1 }}</td><td>Kegiatan gotong royong dalam {{ $act }}</td><td>{{ $val2($secPolExtra, "mutual_aid.{$act}", 'Ada / Tidak') }}</td></tr>
        @endforeach
    </tbody>
</table>

<h2 class="chapter page-break">XI. Kedaulatan Politik Masyarakat &amp; Pajak Retribusi</h2>
<table class="kv">
    <tr><td>Objek Pajak &amp; Retribusi Desa</td><td>{{ number_format($report['finance']['tax_objects_count']) }} objek pajak</td></tr>
    <tr><td>Tagihan / Realisasi Pajak Tahun {{ $report['year'] }}</td><td>Tagihan Rp {{ number_format($report['finance']['tax_bills_amount'], 0, ',', '.') }} &bull; Terbayar Rp {{ number_format($report['finance']['tax_payments_amount'], 0, ',', '.') }}</td></tr>
    <tr><td>Penentuan Kepala Desa (UU 3/2024 &amp; PP 16/2026)</td><td>Dipilih masyarakat secara langsung (Masa jabatan 8 tahun, maks. 2 periode)</td></tr>
    <tr><td>Penentuan BPD (UU 3/2024 &amp; PP 16/2026)</td><td>Dipilih secara demokratis dengan keterwakilan wilayah &amp; 30% perempuan (Masa keanggotaan 8 tahun)</td></tr>
</table>

<h2 class="chapter page-break">XII. Pemerintahan Desa, Keuangan, Pembinaan &amp; Kelengkapan Buku Administrasi</h2>

<h3 class="subchapter">A. Ringkasan &amp; Rincian APBDes Tahun {{ $report['year'] }} ({{ $report['finance']['budget_status'] }})</h3>
<p class="muted" style="margin:0 0 6px; font-size:9px;">Acuan UU 3/2024 &amp; PP 16/2026: RPJM Desa berjangka waktu 8 tahun (Pasal 143); Belanja APBDes minimal 70% untuk penyelenggaraan pemerintahan, pembangunan, pembinaan, dan pemberdayaan masyarakat, serta maksimal 30% untuk penghasilan tetap, tunjangan, dan operasional BPD (Pasal 121).</p>
<table class="kv">
    <tr><td>Anggaran Pendapatan (APBDes {{ $report['year'] }})</td><td>Rp {{ number_format($report['finance']['budget_revenue'], 0, ',', '.') }}</td></tr>
    <tr><td>Anggaran Belanja (APBDes {{ $report['year'] }})</td><td>Rp {{ number_format($report['finance']['budget_expenditure'], 0, ',', '.') }}</td></tr>
    <tr><td>Rekening Kas Desa Aktif / Transaksi Keuangan</td><td>{{ number_format($report['finance']['cash_accounts_count']) }} rekening &bull; {{ number_format($report['finance']['transactions_count']) }} transaksi</td></tr>
    <tr><td>Aset Pemerintah Desa &amp; Inventaris</td><td>{{ number_format($report['infrastructure']['assets_count']) }} aset (Rp {{ number_format($report['infrastructure']['assets_value'], 0, ',', '.') }}) &bull; {{ number_format($report['infrastructure']['inventories_good_qty']) }} baik / {{ number_format($report['infrastructure']['inventories_damaged_qty']) }} rusak</td></tr>
    <tr><td>Produk Hukum &amp; Persuratan</td><td>{{ number_format($report['administration']['regulations_count']) }} Perdes &bull; {{ number_format($report['administration']['decisions_count']) }} SK Kades &bull; {{ number_format($report['administration']['incoming_letters_count']) }} surat masuk &bull; {{ number_format($report['administration']['outgoing_letters_count']) }} surat keluar</td></tr>
    <tr><td>Pelayanan Publik &amp; Pengaduan</td><td>{{ number_format($report['administration']['document_applications_count']) }} permohonan layanan &bull; {{ number_format($report['administration']['complaints_count']) }} pengaduan</td></tr>
</table>

<table>
    <thead><tr><th>Kode Rekening</th><th>Uraian Anggaran APBDes {{ $report['year'] }}</th><th>Jenis</th><th class="num">Jumlah (Rp)</th></tr></thead>
    <tbody>
        @forelse($report['finance']['budget_lines'] as $bl)
            <tr><td>{{ $bl['code'] }}</td><td>{{ $bl['name'] }}</td><td>{{ $bl['type'] }}</td><td class="num">{{ number_format($bl['amount'], 0, ',', '.') }}</td></tr>
        @empty
            <tr><td colspan="4" class="center muted">Belum ada rincian baris APBDes tahun {{ $report['year'] }}.</td></tr>
        @endforelse
    </tbody>
</table>

<h3 class="subchapter page-break">B. Kelengkapan 78 Buku Administrasi &amp; Register Desa ({{ $report['administration']['register_books_filled'] }} Buku Terisi, {{ $report['administration']['register_entries_total'] }} Entri)</h3>
<table>
    <thead><tr><th>Kelompok Buku</th><th>Kode</th><th>Nama Buku Administrasi</th><th>Status</th><th class="num">Jumlah Entri</th></tr></thead>
    <tbody>
        @foreach($report['administration']['books_checklist'] as $bk)
            <tr><td>{{ $bk['group'] }}</td><td>{{ $bk['code'] }}</td><td>{{ $bk['label'] }}</td><td>{{ $bk['filled'] ? 'Ada / Terisi' : 'Belum Diisi' }}</td><td class="num">{{ number_format($bk['count']) }}</td></tr>
        @endforeach
    </tbody>
</table>

<h3 class="subchapter page-break">C. Pembinaan &amp; Pengawasan serta Analisa Tingkat Perkembangan {{ ucfirst($village->type) }}</h3>
<table class="kv">
    <tr><td>Pembinaan Pemerintah Pusat, Provinsi, Kabupaten/Kota &amp; Camat</td><td>Sesuai PP Nomor 16 Tahun 2026 Pasal 180 (Fasilitasi Perdes, Administrasi, Keuangan, Aset, Batas Desa, LKD/LAD)</td></tr>
    <tr><td>Laju Perkembangan Tahunan</td><td>{{ $val2($secPolExtra, 'development.laju', 'Cepat Berkembang / Berkembang / Lamban Berkembang / Kurang Berkembang') }}</td></tr>
    <tr><td>Klasifikasi Tingkat Perkembangan Selama 5 Tahun</td><td>{{ $val2($secPolExtra, 'development.klasifikasi', 'Swadaya / Swakarsa / Swasembada') }} ({{ $val2($secPolExtra, 'development.tingkat', 'Mula / Madya / Lanjut') }})</td></tr>
    <tr><td>Masalah yang Dihadapi &amp; Indikasi Program Tahun Depan</td><td>Mengacu pada RKP Desa dan RPJM Desa (8 Tahun)</td></tr>
</table>
