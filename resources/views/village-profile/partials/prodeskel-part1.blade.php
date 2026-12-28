@php
    use App\Support\ProdeskelTemplateCatalog as Ptc;
    $p = $village->currentProfile;
    $extra = $report['prodeskel_extra'] ?? [];
    $geo = $extra['sda_geo'] ?? [];
    $commExtra = $extra['sda_commodities'] ?? [];
    $sdmExtra = $extra['sdm_extra'] ?? [];
    $potExtra = $extra['potential_analysis'] ?? [];
    $val = fn (array $arr, string $path, string $fallback = '—') => ($v = data_get($arr, $path)) !== null && $v !== '' ? $v : $fallback;
    $agriHarvestMap = collect($report['agriculture']['harvests'] ?? [])->keyBy(fn ($h) => mb_strtolower((string) $h['commodity']));
    $infraList = collect($report['infrastructure']['infrastructures'] ?? []);
    $eduList = collect($report['infrastructure']['educations'] ?? []);
    $worshipCount = fn (string $keyword) => $infraList->filter(fn ($i) => str_contains(mb_strtolower($i['sub_category'].' '.$i['name']), $keyword))->sum(fn ($i) => (int) ($i['good_qty'] + $i['damaged_qty']));
    $eduCount = fn (string $keyword) => $eduList->filter(fn ($e) => str_contains(mb_strtolower($e['category'].' '.$e['level'].' '.$e['name']), $keyword))->count();
    $eduTeachers = fn (string $keyword) => $eduList->filter(fn ($e) => str_contains(mb_strtolower($e['category'].' '.$e['level'].' '.$e['name']), $keyword))->sum('teachers');
    $eduStudents = fn (string $keyword) => $eduList->filter(fn ($e) => str_contains(mb_strtolower($e['category'].' '.$e['level'].' '.$e['name']), $keyword))->sum('students');
@endphp

{{-- ==================== BAGIAN 1: POTENSI DESA DAN KELURAHAN ==================== --}}
<div class="doc-header page-break">
    <h1>DAFTAR ISIAN POTENSI {{ mb_strtoupper($village->type ?: 'DESA') }} DAN KELURAHAN</h1>
    <p>{{ ucfirst($village->type) }} {{ $village->name }} &bull; Kecamatan {{ $village->district?->name ?? '—' }} &bull; Tahun {{ $report['year'] }}</p>
</div>

<table class="kv">
    <tr><td>Desa / Kelurahan</td><td>{{ $village->name }} ({{ ucfirst($village->type) }})</td></tr>
    <tr><td>Kode Kemendagri / Kode Lokal</td><td>{{ $village->code }} / {{ $p?->local_code ?: '—' }}</td></tr>
    <tr><td>Kecamatan / Kabupaten / Provinsi</td><td>{{ $village->district?->name ?? '—' }} / {{ $village->district?->regency?->name ?? '—' }} / {{ $village->district?->regency?->province?->name ?? '—' }}</td></tr>
    <tr><td>Kepala {{ ucfirst($village->type) }} / Sekretaris</td><td>{{ $report['head']?->name ?? '—' }} / {{ $report['secretary']?->name ?? '—' }}</td></tr>
    <tr><td>Alamat Kantor &amp; Kontak</td><td>{{ $p?->office_address ?: '—' }} &bull; {{ collect([$p?->phone, $p?->email, $p?->website])->filter()->implode(' · ') ?: '—' }}</td></tr>
    <tr><td>Hari Jadi / Luas Wilayah / Koordinat</td><td>{{ $p?->anniversary_date?->translatedFormat('d F Y') ?? '—' }} &bull; {{ $p?->area_size ? $p->area_size.' '.$p->area_unit : '—' }} &bull; {{ $p?->office_latitude ? $p->office_latitude.', '.$p->office_longitude : '—' }}</td></tr>
    <tr><td>Visi &amp; Moto</td><td>{{ $p?->vision ?: '—' }} @if($p?->motto) ({{ $p->motto }}) @endif</td></tr>
    <tr>
        <td>Misi</td>
        <td>
            @if(!empty($p?->missions))
                <ol style="margin:0; padding-left:16px;">@foreach($p->missions as $m)<li>{{ $m }}</li>@endforeach</ol>
            @else — @endif
        </td>
    </tr>
    <tr><td>Sumber Data Referensi</td><td>1. Pokja Profil Desa &nbsp; 2. Bidan Desa &nbsp; 3. PPL Pertanian &nbsp; 4. KPM Desa &nbsp; 5. Basis Data Sistem Informasi Desa (PP 16/2026 Pasal 164)</td></tr>
</table>

{{-- BAB I. POTENSI SUMBER DAYA ALAM --}}
<h2 class="chapter page-break">I. Potensi Sumber Daya Alam</h2>

<h3 class="subchapter">A. Potensi Umum</h3>
<p class="muted" style="margin:0 0 4px; font-size:9px;">1.a. Batas Wilayah &amp; 1.b. Penetapan Batas Wilayah (PP 16/2026 Pasal 30)</p>
<table>
    <thead><tr><th>Batas</th><th>Desa / Kelurahan Berbatasan</th><th>Kecamatan</th><th>Penetapan Batas &amp; Peta Wilayah</th></tr></thead>
    <tbody>
        <tr><td>Sebelah Utara</td><td>{{ $val($geo, 'batas_utara') }}</td><td>—</td><td rowspan="4">Status: Sudah ada / Belum ada<br>Dasar Hukum: Perbup / Perdes<br>Peta Wilayah &amp; GIS: {{ $p?->office_latitude ? 'Ada (Terpetakan)' : 'Belum Terpetakan' }}</td></tr>
        <tr><td>Sebelah Selatan</td><td>{{ $val($geo, 'batas_selatan') }}</td><td>—</td></tr>
        <tr><td>Sebelah Timur</td><td>{{ $val($geo, 'batas_timur') }}</td><td>—</td></tr>
        <tr><td>Sebelah Barat</td><td>{{ $val($geo, 'batas_barat') }}</td><td>—</td></tr>
    </tbody>
</table>

<p class="muted" style="margin:6px 0 4px; font-size:9px;">1.c. Hierarki Wilayah Administrasi ({{ $report['territory']['hamlet_count'] }} Dusun, {{ $report['territory']['rw_count'] }} RW, {{ $report['territory']['rt_count'] }} RT)</p>
<table>
    <thead><tr><th>No</th><th>Nama Dusun / Lingkungan</th><th class="num">Jumlah RW</th><th class="num">Jumlah RT</th></tr></thead>
    <tbody>
        @forelse($report['territory']['hamlet_rows'] as $i => $h)
            <tr><td class="center">{{ $i + 1 }}</td><td>{{ $h['name'] }}</td><td class="num">{{ number_format($h['rw_count']) }}</td><td class="num">{{ number_format($h['rt_count']) }}</td></tr>
        @empty
            <tr><td colspan="4" class="center muted">Belum ada data dusun.</td></tr>
        @endforelse
    </tbody>
</table>

<p class="muted" style="margin:6px 0 4px; font-size:9px;">2. Luas Wilayah Menurut Penggunaan &amp; Klasifikasi Tanah</p>
<table>
    <thead><tr><th>Klasifikasi / Penggunaan Lahan</th><th class="num">Jumlah Bidang</th><th class="num">Luas (Ha)</th></tr></thead>
    <tbody>
        <tr><td><strong>Total Seluruh Persil Terdata</strong></td><td class="num"><strong>{{ number_format($report['land']['total_parcels']) }}</strong></td><td class="num"><strong>{{ number_format($report['land']['total_area_ha'], 4, ',', '.') }}</strong></td></tr>
        @foreach($report['land']['by_owner'] as $ownerType => $row)
            <tr><td>&nbsp;&nbsp;- Kepemilikan: {{ $ownerType }}</td><td class="num">{{ number_format($row['count']) }}</td><td class="num">{{ number_format($row['area_ha'], 4, ',', '.') }}</td></tr>
        @endforeach
        @foreach($report['land']['by_certification'] as $certStatus => $row)
            <tr><td>&nbsp;&nbsp;- Sertifikasi: {{ $certStatus }}</td><td class="num">{{ number_format($row['count']) }}</td><td class="num">{{ number_format($row['area_ha'], 4, ',', '.') }}</td></tr>
        @endforeach
        <tr><td>Luas Pemukiman / Pekarangan / Perkantoran</td><td class="num">—</td><td class="num">—</td></tr>
        <tr><td>Tanah Sawah (Irigasi Teknis / ½ Teknis / Tadah Hujan / Pasang Surut)</td><td class="num">—</td><td class="num">—</td></tr>
        <tr><td>Tanah Kering (Tegal/Ladang, Pemukiman, Pekarangan)</td><td class="num">—</td><td class="num">—</td></tr>
        <tr><td>Tanah Basah (Rawa, Pasang Surut, Gambut, Situ/Waduk/Danau)</td><td class="num">—</td><td class="num">—</td></tr>
        <tr><td>Tanah Hutan (Lindung, Produksi, Konservasi, Adat, Mangrove, Rakyat)</td><td class="num">—</td><td class="num">—</td></tr>
        <tr><td>Sengketa Tanah (Total / Aktif)</td><td class="num">{{ number_format($report['land']['disputes_total']) }} / {{ number_format($report['land']['disputes_open']) }}</td><td class="num">—</td></tr>
    </tbody>
</table>

<table>
    <thead><tr><th>Tanah Kas Desa / Fasilitas Umum (Asal Perolehan)</th><th>Dokumen</th><th>Peruntukan</th><th class="num">Luas (Ha)</th></tr></thead>
    <tbody>
        @forelse($report['land']['cash_land_rows'] as $cl)
            <tr><td>{{ $cl['origin'] }}</td><td>{{ $cl['document'] }}</td><td>{{ $cl['land_use'] }}</td><td class="num">{{ number_format($cl['area_ha'], 4, ',', '.') }}</td></tr>
        @empty
            <tr><td>Tanah Bengkok / Titi Sari / Kebun Desa / Sawah Desa / Lapangan / Makam</td><td>—</td><td>—</td><td class="num">0,0000</td></tr>
        @endforelse
    </tbody>
</table>

<p class="muted" style="margin:6px 0 4px; font-size:9px;">3. Iklim, 4. Jenis &amp; Kesuburan Tanah, 5. Topografi &amp; Orbitasi</p>
<table class="kv">
    <tr><td>Iklim (Curah Hujan / Bulan Hujan / Suhu / Ketinggian)</td><td>— mm / — bulan / — °C / — mdpl</td></tr>
    <tr><td>Warna &amp; Tekstur Tanah / Kemiringan / Lahan Kritis</td><td>— / — / — derajat / — Ha</td></tr>
    <tr><td>Bentang Wilayah (Dataran Rendah / Berbukit / Pegunungan / Pesisir / DAS)</td><td>Sesuai data geospasial wilayah</td></tr>
    <tr><td>Orbitasi (Jarak &amp; Waktu Tempuh ke Ibu Kota Kec. / Kab. / Prov.)</td><td>— km (— menit) / — km (— jam) / — km (— jam)</td></tr>
</table>

<h3 class="subchapter page-break">B. Pertanian</h3>
<table class="kv">
    <tr><td>Jumlah Petani Aktif / Total Lahan Pertanian</td><td>{{ number_format($report['agriculture']['farmers_count']) }} orang &bull; {{ number_format($report['agriculture']['lands_count']) }} bidang ({{ number_format($report['agriculture']['land_area_ha'], 2, ',', '.') }} Ha)</td></tr>
    @foreach($report['agriculture']['by_irrigation'] as $irr => $row)
        <tr><td>&nbsp;&nbsp;- Irigasi: {{ $irr }}</td><td>{{ number_format($row['count']) }} bidang ({{ number_format($row['area_ha'], 2, ',', '.') }} Ha)</td></tr>
    @endforeach
    <tr><td>Total Siklus Budidaya Tercatat</td><td>{{ number_format($report['agriculture']['cultivations_count']) }} budidaya</td></tr>
</table>

<p class="muted" style="margin:4px 0; font-size:9px;">B.1. Luas &amp; Hasil Tanaman Pangan Menurut Komoditas</p>
<table>
    <thead><tr><th>No</th><th>Komoditas Tanaman Pangan</th><th class="num">Luas (Ha)</th><th class="num">Hasil Produksi</th><th>Satuan</th></tr></thead>
    <tbody>
        @foreach(Ptc::foodCropCommodities() as $i => $comm)
            @php($hit = $agriHarvestMap->get(mb_strtolower($comm)))
            @php($exArea = $val($commExtra, "food_crops.{$comm}.col1"))
            @php($exYield = $val($commExtra, "food_crops.{$comm}.col2"))
            <tr><td class="center">{{ $i + 1 }}</td><td>{{ $comm }}</td><td class="num">{{ $exArea }}</td><td class="num">{{ $hit ? number_format($hit['quantity'], 2, ',', '.') : $exYield }}</td><td>{{ $hit['unit'] ?? 'Ton/ha' }}</td></tr>
        @endforeach
    </tbody>
</table>

<p class="muted" style="margin:6px 0 4px; font-size:9px;">B.2. Jenis Komoditas Buah-buahan &amp; Tanaman Apotik Hidup</p>
<table>
    <thead><tr><th>No</th><th>Komoditas Buah-buahan</th><th class="num">Luas (Ha)</th><th class="num">Hasil</th><th>Tanaman Apotik Hidup</th><th class="num">Luas (Ha)</th><th class="num">Hasil</th></tr></thead>
    <tbody>
        @php($fruits = Ptc::fruitCommodities())
        @php($meds = Ptc::medicinalPlants())
        @for($i = 0; $i < max(count($fruits), count($meds)); $i++)
            @php($fName = $fruits[$i] ?? null)
            @php($mName = $meds[$i] ?? null)
            <tr>
                <td class="center">{{ $i + 1 }}</td>
                <td>{{ $fName ?? '—' }}</td><td class="num">{{ $fName ? $val($commExtra, "fruits.{$fName}.col1") : '—' }}</td><td class="num">{{ $fName ? $val($commExtra, "fruits.{$fName}.col2") : '—' }}</td>
                <td>{{ $mName ?? '—' }}</td><td class="num">{{ $mName ? $val($commExtra, "medicinal_plants.{$mName}.col1") : '—' }}</td><td class="num">{{ $mName ? $val($commExtra, "medicinal_plants.{$mName}.col2") : '—' }}</td>
            </tr>
        @endfor
    </tbody>
</table>

<h3 class="subchapter page-break">C. Perkebunan &amp; D. Kehutanan</h3>
<table>
    <thead><tr><th>No</th><th>Komoditas Perkebunan</th><th class="num">Swasta/Negara (Ha)</th><th class="num">Rakyat (Ha)</th><th class="num">Hasil (Kw/ha)</th></tr></thead>
    <tbody>
        @foreach(Ptc::plantationCommodities() as $i => $comm)
            @php($hit = $agriHarvestMap->get(mb_strtolower($comm)))
            <tr><td class="center">{{ $i + 1 }}</td><td>{{ $comm }}</td><td class="num">—</td><td class="num">{{ $val($commExtra, "plantations.{$comm}.col1") }}</td><td class="num">{{ $hit ? number_format($hit['quantity'], 2, ',', '.') : $val($commExtra, "plantations.{$comm}.col2") }}</td></tr>
        @endforeach
    </tbody>
</table>

<table>
    <thead><tr><th>No</th><th>Hasil Hutan</th><th class="num">Produksi</th><th>Satuan</th><th>Kondisi Hutan</th><th class="num">Baik (Ha)</th><th class="num">Rusak (Ha)</th></tr></thead>
    <tbody>
        @php($forestItems = Ptc::forestProducts())
        @php($forestConds = ['Hutan Bakau/Mangrove', 'Hutan Produksi', 'Hutan Lindung', 'Hutan Suaka Margasatwa', 'Hutan Suaka Alam'])
        @foreach($forestItems as $i => [$fname, $funit])
            <tr>
                <td class="center">{{ $i + 1 }}</td>
                <td>{{ $fname }}</td><td class="num">{{ $val($commExtra, "forest_products.{$fname}") }}</td><td>{{ $funit }}</td>
                <td>{{ $forestConds[$i] ?? '—' }}</td><td class="num">—</td><td class="num">—</td>
            </tr>
        @endforeach
    </tbody>
</table>

<h3 class="subchapter page-break">E. Peternakan &amp; F. Perikanan</h3>
<table>
    <thead><tr><th>No</th><th>Jenis Ternak</th><th class="num">Pemilik (Orang)</th><th class="num">Populasi (Ekor)</th><th>Produksi Peternakan</th><th class="num">Jumlah</th><th>Satuan</th></tr></thead>
    <tbody>
        @php($livestock = Ptc::livestockTypes())
        @php($lprod = [['Susu','kg/th'],['Kulit','m/th'],['Telur','kg/th'],['Daging','kg/th'],['Madu','lt/th'],['Bulu','kg/th'],['Air Liur Walet','kg/th'],['Minyak','lt/th'],['Hiasan/Lukisan','unit/th'],['Cinderamata','unit/th']])
        @foreach($livestock as $i => $lt)
            <tr>
                <td class="center">{{ $i + 1 }}</td>
                <td>{{ $lt }}</td><td class="num">{{ $val($commExtra, "livestock.{$lt}.owners") }}</td><td class="num">{{ $val($commExtra, "livestock.{$lt}.population") }}</td>
                <td>{{ $lprod[$i][0] ?? '—' }}</td><td class="num">—</td><td>{{ $lprod[$i][1] ?? '—' }}</td>
            </tr>
        @endforeach
    </tbody>
</table>

<table class="kv">
    <tr><td>Pelaku Usaha / Nelayan / Pembudidaya</td><td>{{ number_format($report['fishery']['actors_count']) }} orang</td></tr>
    <tr><td>Armada Kapal &amp; Fasilitas Perikanan</td><td>{{ number_format($report['fishery']['vessels_count']) }} kapal / {{ number_format($report['fishery']['facilities_count']) }} unit</td></tr>
    <tr><td>Total Produksi Tangkap &amp; Budidaya</td><td>{{ number_format($report['fishery']['capture_kg'], 2, ',', '.') }} kg tangkap &bull; {{ number_format($report['fishery']['culture_kg'], 2, ',', '.') }} kg budidaya</td></tr>
</table>

<table>
    <thead><tr><th>No</th><th>Jenis Ikan &amp; Hasil Perikanan</th><th class="num">Produksi (Ton/ha)</th><th>No</th><th>Jenis Ikan &amp; Hasil Perikanan</th><th class="num">Produksi (Ton/ha)</th></tr></thead>
    <tbody>
        @php($fishes = Ptc::fishTypes())
        @php($halfF = (int) ceil(count($fishes) / 2))
        @for($i = 0; $i < $halfF; $i++)
            @php($f1 = $fishes[$i])
            @php($f2 = $fishes[$i + $halfF] ?? null)
            <tr>
                <td class="center">{{ $i + 1 }}</td><td>{{ $f1 }}</td><td class="num">{{ $val($commExtra, "fish.{$f1}") }}</td>
                <td class="center">{{ $f2 ? $i + $halfF + 1 : '—' }}</td><td>{{ $f2 ?? '—' }}</td><td class="num">{{ $f2 ? $val($commExtra, "fish.{$f2}") : '—' }}</td>
            </tr>
        @endfor
    </tbody>
</table>

<h3 class="subchapter page-break">G. Bahan Galian, H. Sumber Daya Air, I–K. Lingkungan &amp; L. Potensi Wisata</h3>
<table>
    <thead><tr><th>No</th><th>Jenis Bahan Galian</th><th>Deposit</th><th>Produksi</th><th>Pengelola / Pemilik</th></tr></thead>
    <tbody>
        @foreach(Ptc::mineralTypes() as $i => $min)
            <tr><td class="center">{{ $i + 1 }}</td><td>{{ $min }}</td><td>{{ $val($commExtra, "minerals.{$min}.exists", 'Ya / Tidak') }}</td><td>{{ $val($commExtra, "minerals.{$min}.scale", 'Besar / Sedang / Kecil') }}</td><td>Pemerintah / Swasta / Perorangan / Adat</td></tr>
        @endforeach
    </tbody>
</table>

<table>
    <thead><tr><th>Sumber Air Bersih</th><th class="num">Unit</th><th class="num">Pemanfaat (KK)</th><th>Kondisi / Kualitas</th></tr></thead>
    <tbody>
        @foreach(['Mata Air', 'Sumur Gali', 'Sumur Pompa', 'Hidran Umum', 'PAM', 'Pipa', 'Sungai', 'Embung', 'Bak Penampung Air Hujan', 'Beli dari Tangki Swasta', 'Depot Isi Ulang', 'Sumber Lain'] as $ws)
            <tr><td>{{ $ws }}</td><td class="num">—</td><td class="num">—</td><td>Baik / Rusak</td></tr>
        @endforeach
    </tbody>
</table>

<table>
    <thead><tr><th>Jenis Lokasi / Potensi Wisata</th><th>Keberadaan</th><th class="num">Luas (Ha)</th><th>Pemanfaatan</th></tr></thead>
    <tbody>
        @foreach(Ptc::tourismSiteTypes() as $ts)
            <tr><td>{{ $ts }}</td><td>{{ $val($commExtra, "tourism_sites.{$ts}.exists", !empty($report['infrastructure']['tourism_list']) ? 'Ada' : 'Ada / Tidak') }}</td><td class="num">{{ $val($commExtra, "tourism_sites.{$ts}.area") }}</td><td>Aktif / Pasif</td></tr>
        @endforeach
    </tbody>
</table>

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

<h3 class="subchapter">B. Komposisi Usia (5 Tahunan)</h3>
<table>
    <thead><tr><th>Kelompok Usia</th><th class="num">Laki-laki</th><th class="num">Perempuan</th><th class="num">Total</th></tr></thead>
    <tbody>
        @foreach($report['demographics']['age_brackets'] as $label => $counts)
            <tr><td>{{ $label }}</td><td class="num">{{ number_format($counts['L']) }}</td><td class="num">{{ number_format($counts['P']) }}</td><td class="num">{{ number_format($counts['L'] + $counts['P']) }}</td></tr>
        @endforeach
    </tbody>
</table>

<h3 class="subchapter">C. Tingkat Pendidikan &amp; D. Mata Pencaharian Pokok</h3>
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

<table>
    <thead><tr><th>Mata Pencaharian Pokok / Pekerjaan</th><th class="num">Laki-laki</th><th class="num">Perempuan</th><th class="num">Jumlah</th></tr></thead>
    <tbody>
        @forelse($report['demographics']['by_occupation'] as $row)
            <tr><td>{{ $row['label'] }}</td><td class="num">{{ number_format($row['L']) }}</td><td class="num">{{ number_format($row['P']) }}</td><td class="num">{{ number_format($row['total']) }}</td></tr>
        @empty
            <tr><td colspan="4" class="center muted">Belum ada data pekerjaan penduduk.</td></tr>
        @endforelse
    </tbody>
</table>

<h3 class="subchapter page-break">E. Agama, F. Kewarganegaraan, G. Etnis/Suku, H. Cacat Mental/Fisik &amp; I–J. Tenaga Kerja</h3>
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
        @foreach($report['demographics']['by_employment_status'] as $row)
            <tr><td>Status Ketenagakerjaan</td><td>{{ $row['label'] }}</td><td class="num">{{ number_format($row['L']) }}</td><td class="num">{{ number_format($row['P']) }}</td><td class="num">{{ number_format($row['total']) }}</td></tr>
        @endforeach
    </tbody>
</table>

<table>
    <thead><tr><th>No</th><th>Etnis / Suku</th><th class="num">L</th><th class="num">P</th><th>No</th><th>Etnis / Suku</th><th class="num">L</th><th class="num">P</th></tr></thead>
    <tbody>
        @php($ethnics = Ptc::ethnicGroups())
        @php($halfE = (int) ceil(count($ethnics) / 2))
        @for($i = 0; $i < $halfE; $i++)
            @php($e1 = $ethnics[$i])
            @php($e2 = $ethnics[$i + $halfE] ?? null)
            <tr>
                <td class="center">{{ $i + 1 }}</td><td>{{ $e1 }}</td><td class="num">{{ $val($sdmExtra, "ethnics.{$e1}.male") }}</td><td class="num">{{ $val($sdmExtra, "ethnics.{$e1}.female") }}</td>
                <td class="center">{{ $e2 ? $i + $halfE + 1 : '—' }}</td><td>{{ $e2 ?? '—' }}</td><td class="num">{{ $e2 ? $val($sdmExtra, "ethnics.{$e2}.male") : '—' }}</td><td class="num">{{ $e2 ? $val($sdmExtra, "ethnics.{$e2}.female") : '—' }}</td>
            </tr>
        @endfor
    </tbody>
</table>

{{-- BAB III. POTENSI KELEMBAGAAN --}}
<h2 class="chapter page-break">III. Potensi Kelembagaan Desa</h2>

<h3 class="subchapter">A. Lembaga Pemerintahan: Aparatur Pemerintah Desa ({{ number_format($report['governance']['pemdes_count']) }} Orang Aktif &bull; Masa Jabatan Kades 8 Tahun / Maks. 2 Periode — UU 3/2024 Pasal 39 &amp; PP 16/2026 Pasal 50)</h3>
<table>
    <thead><tr><th>No</th><th>Nama Pejabat</th><th>Jabatan</th><th>NIAP / NIP</th><th>Pendidikan</th><th>Penugasan</th><th>Masa Jabatan</th></tr></thead>
    <tbody>
        @forelse($report['governance']['pemdes'] as $i => $o)
            <tr><td class="center">{{ $i + 1 }}</td><td>{{ $o['name'] }}</td><td>{{ $o['position'] }}</td><td>{{ $o['identifier'] }}</td><td>{{ $o['education'] }}</td><td>{{ $o['appointment_type'] }}</td><td>{{ $o['period'] }}</td></tr>
        @empty
            <tr><td colspan="7" class="center muted">Belum ada data aparat aktif.</td></tr>
        @endforelse
    </tbody>
</table>

<h3 class="subchapter">B. Badan Permusyawaratan Desa / BPD ({{ number_format($report['governance']['bpd_count']) }} Orang Aktif &bull; Keterwakilan Perempuan {{ $report['governance']['bpd_female_count'] }} Orang / {{ number_format($report['governance']['bpd_female_percentage'], 1, ',', '.') }}% — Target Min. 30%, Masa Keanggotaan 8 Tahun — PP 16/2026 Pasal 76–77)</h3>
<table>
    <thead><tr><th>No</th><th>Nama Pengurus / Anggota</th><th>Jabatan BPD</th><th class="center">L/P</th><th>Pendidikan</th><th>Masa Keanggotaan</th></tr></thead>
    <tbody>
        @forelse($report['governance']['bpd'] as $i => $o)
            <tr><td class="center">{{ $i + 1 }}</td><td>{{ $o['name'] }}</td><td>{{ $o['position'] }}</td><td class="center">{{ $o['gender'] }}</td><td>{{ $o['education'] }}</td><td>{{ $o['period'] }}</td></tr>
        @empty
            <tr><td colspan="6" class="center muted">Belum ada data pengurus BPD aktif.</td></tr>
        @endforelse
    </tbody>
</table>

<h3 class="subchapter">C. Lembaga Kemasyarakatan Desa (LKD/LKK) &amp; Lembaga Adat Desa (LAD — PP 16/2026 Pasal 169–174)</h3>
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

<table>
    <thead><tr><th>Jenis Organisasi LKD / LAD / Keamanan / Politik</th><th>Keberadaan</th><th>Dasar Hukum</th><th>Keterangan</th></tr></thead>
    <tbody>
        @foreach(['LPMD / LPMK', 'PKK', 'Rukun Warga (RW)', 'Rukun Tetangga (RT)', 'Karang Taruna', 'Kelompok Tani / Nelayan', 'Lembaga Adat Desa (LAD)', 'Posyandu', 'Hansip / Linmas', 'Satpam Swakarsa', 'Kemitraan TNI (Babinsa) & POLRI (Bhabinkamtibmas)', 'Organisasi Keagamaan / Pemuda / Profesi'] as $lkd)
            <tr><td>{{ $lkd }}</td><td>Ada / Tidak</td><td>Perdes / SK Kades</td><td>Aktif</td></tr>
        @endforeach
    </tbody>
</table>

<h3 class="subchapter page-break">D. Lembaga Ekonomi Desa (BUMDes, UMKM &amp; Jasa Usaha)</h3>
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

<table>
    <thead><tr><th>Subsektor Lembaga Ekonomi &amp; Jasa</th><th class="num">Jumlah Unit</th><th class="num">Kegiatan</th><th class="num">Tenaga Kerja / Anggota</th></tr></thead>
    <tbody>
        @foreach(['Koperasi Unit Desa (KUD)', 'Koperasi Simpan Pinjam / LKBB', 'BUMDes', 'Industri Kecil & Menengah (Makanan, Kerajinan, Bahan Bangunan)', 'Usaha Jasa Pengangkutan (Darat, Sungai, Laut, Ekspedisi)', 'Usaha Jasa & Perdagangan (Pasar, Toko/Kios, Swalayan, Warung)', 'Usaha Jasa Hiburan & Penginapan (Losmen, Wisma, Homestay)', 'Usaha Jasa Gas, Listrik, BBM & Air Minum', 'Usaha Jasa Keterampilan (Kayu, Jahit, Elektronik, Bengkel)', 'Usaha Jasa Hukum & Konsultasi (Notaris, Pengacara, PPAT)'] as $econ)
            <tr><td>{{ $econ }}</td><td class="num">—</td><td class="num">—</td><td class="num">—</td></tr>
        @endforeach
    </tbody>
</table>

<h3 class="subchapter">E. Lembaga Pendidikan Formal, Keagamaan &amp; Non-Formal ({{ number_format($report['infrastructure']['educations_count']) }} Lembaga &bull; {{ number_format($report['infrastructure']['education_teachers_total']) }} Guru &bull; {{ number_format($report['infrastructure']['education_students_total']) }} Siswa)</h3>
<table>
    <thead><tr><th>Kategori</th><th>Jenjang</th><th>Nama Lembaga</th><th>Akreditasi</th><th>Kepemilikan</th><th class="num">Guru</th><th class="num">Siswa</th></tr></thead>
    <tbody>
        @forelse($report['infrastructure']['educations'] as $edu)
            <tr><td>{{ $edu['category'] }}</td><td>{{ $edu['level'] }}</td><td>{{ $edu['name'] }}</td><td>{{ $edu['accreditation'] }}</td><td>{{ $edu['ownership'] }}</td><td class="num">{{ number_format($edu['teachers']) }}</td><td class="num">{{ number_format($edu['students']) }}</td></tr>
        @empty
            <tr><td colspan="7" class="center muted">Belum ada data lembaga pendidikan terdata.</td></tr>
        @endforelse
    </tbody>
</table>

<table>
    <thead><tr><th>Rekap Jenjang Pendidikan Standar Prodeskel</th><th class="num">Jumlah Lembaga</th><th class="num">Tenaga Pengajar</th><th class="num">Siswa / Mahasiswa</th></tr></thead>
    <tbody>
        @foreach([
            ['PAUD / Play Group', 'paud'], ['TK / RA', 'tk'], ['SD / MI / Sederajat', 'sd'],
            ['SMP / MTs / Sederajat', 'smp'], ['SMA / SMK / MA / Sederajat', 'sma'],
            ['Perguruan Tinggi (PTN / PTS)', 'perguruan'], ['SLB', 'slb'],
            ['Pondok Pesantren / Keagamaan', 'pesantren'], ['Kursus / Pelatihan Non-Formal', 'non'],
        ] as [$lbl, $kw])
            <tr><td>{{ $lbl }}</td><td class="num">{{ number_format($eduCount($kw)) }}</td><td class="num">{{ number_format($eduTeachers($kw)) }}</td><td class="num">{{ number_format($eduStudents($kw)) }}</td></tr>
        @endforeach
    </tbody>
</table>

{{-- BAB IV. POTENSI PRASARANA DAN SARANA --}}
<h2 class="chapter page-break">IV. Potensi Prasarana dan Sarana</h2>

<h3 class="subchapter">A. Prasarana &amp; Sarana Desa Terdata ({{ number_format($report['infrastructure']['infrastructures_count']) }} Item)</h3>
<table>
    <thead><tr><th>Sub Kategori</th><th>Nama Sarana / Prasarana</th><th class="num">Baik</th><th class="num">Rusak</th><th>Satuan</th><th>Kondisi</th><th>Pengelola</th></tr></thead>
    <tbody>
        @forelse($report['infrastructure']['infrastructures'] as $inf)
            <tr><td>{{ $inf['sub_category'] }}</td><td>{{ $inf['name'] }}</td><td class="num">{{ rtrim(rtrim(number_format($inf['good_qty'], 2, ',', '.'), '0'), ',') }}</td><td class="num">{{ rtrim(rtrim(number_format($inf['damaged_qty'], 2, ',', '.'), '0'), ',') }}</td><td>{{ $inf['unit'] }}</td><td>{{ $inf['condition'] }}</td><td>{{ $inf['ownership'] }}</td></tr>
        @empty
            <tr><td colspan="7" class="center muted">Belum ada data prasarana dan sarana terdata.</td></tr>
        @endforelse
    </tbody>
</table>

<h3 class="subchapter">B. Rincian Standar Prodeskel: Transportasi, Komunikasi, Sanitasi, Irigasi, Peribadatan, Olahraga &amp; Kebersihan</h3>
<table>
    <thead><tr><th>Kelompok Prasarana / Sarana</th><th>Jenis</th><th class="num">Jumlah / Nilai</th><th>Keterangan / Kondisi</th></tr></thead>
    <tbody>
        <tr><td>Transportasi Darat</td><td>Jalan Desa (Aspal / Beton / Tanah / Sirtu) &amp; Jembatan</td><td class="num">—</td><td>Baik / Rusak</td></tr>
        <tr><td>Komunikasi &amp; Informasi</td><td>Sinyal Seluler, Warnet, Kantor Pos, Radio/TV, Papan Pengumuman</td><td class="num">—</td><td>Ada / Tidak</td></tr>
        <tr><td>Irigasi &amp; Sanitasi</td><td>Saluran Primer/Sekunder/Tersier, Pintu Air, Drainase, MCK Umum</td><td class="num">—</td><td>Baik / Rusak</td></tr>
        <tr><td>Peribadatan</td><td>Masjid ({{ $worshipCount('masjid') }}), Mushola ({{ $worshipCount('mushola') }}), Gereja ({{ $worshipCount('gereja') }}), Wihara, Pura, Klenteng</td><td class="num">{{ number_format($worshipCount('masjid') + $worshipCount('mushola') + $worshipCount('gereja')) }}</td><td>Terdata pada modul Prasarana</td></tr>
        <tr><td>Olahraga</td><td>Lapangan Sepak Bola, Voli, Bulu Tangkis, Basket, Tenis, Meja Pingpong</td><td class="num">{{ number_format($worshipCount('lapangan') + $worshipCount('olahraga')) }}</td><td>Terdata pada modul Prasarana</td></tr>
        <tr><td>Energi &amp; Kebersihan</td><td>Listrik PLN, TPS, TPA, Gerobak Sampah, Tong Sampah, Satgas Kebersihan</td><td class="num">—</td><td>Ada / Tidak</td></tr>
    </tbody>
</table>

<h3 class="subchapter">C. Fasilitas Kesehatan ({{ number_format($report['infrastructure']['health_facilities_count']) }} Unit Aktif) &amp; Destinasi Wisata</h3>
<table>
    <thead><tr><th>Nama Fasilitas Kesehatan</th><th>Jenis</th><th class="num">Dokter</th><th class="num">Bidan</th><th class="num">Perawat</th><th class="num">Tempat Tidur</th></tr></thead>
    <tbody>
        @forelse($report['infrastructure']['health_facilities'] as $hf)
            <tr><td>{{ $hf['name'] }}</td><td>{{ $hf['type'] }}</td><td class="num">{{ $hf['doctors'] }}</td><td class="num">{{ $hf['midwives'] }}</td><td class="num">{{ $hf['nurses'] }}</td><td class="num">{{ $hf['beds'] }}</td></tr>
        @empty
            <tr><td colspan="6" class="center muted">Belum ada data fasilitas kesehatan.</td></tr>
        @endforelse
    </tbody>
</table>

<table>
    <thead><tr><th>No</th><th>Nama Destinasi Wisata</th><th>Lokasi / Alamat</th><th>Status</th></tr></thead>
    <tbody>
        @forelse($report['infrastructure']['tourism_list'] as $i => $t)
            <tr><td class="center">{{ $i + 1 }}</td><td>{{ $t['name'] }}</td><td>{{ $t['address'] }}</td><td>{{ $t['status'] }}</td></tr>
        @empty
            <tr><td colspan="4" class="center muted">Belum ada destinasi wisata terdata.</td></tr>
        @endforelse
    </tbody>
</table>

{{-- B. ANALISA POTENSI DESA/KELURAHAN --}}
<h3 class="subchapter page-break">B. Analisa Potensi, Potensi Pengembangan &amp; Tipologi {{ ucfirst($village->type) }}</h3>
<table>
    <thead><tr><th>No</th><th>Sektor Potensi Pengembangan</th><th>Tingkat Potensi</th><th>Kendala / Catatan</th></tr></thead>
    <tbody>
        @foreach(Ptc::developmentPotentialSectors() as $i => $sec)
            <tr><td class="center">{{ $i + 1 }}</td><td>{{ $sec }}</td><td>{{ $val($potExtra, "sectors.{$sec}.status", 'Sangat Potensial / Potensial / Kurang Potensial') }}</td><td>{{ $val($potExtra, "sectors.{$sec}.notes") }}</td></tr>
        @endforeach
    </tbody>
</table>

<table>
    <thead><tr><th>Tipologi Desa / Kelurahan</th><th>Indikator Unggulan</th></tr></thead>
    <tbody>
        @foreach(Ptc::villageTypologies() as $typ)
            <tr><td>{{ $typ }}</td><td>{{ $val($potExtra, "typologies.{$typ}") }}</td></tr>
        @endforeach
    </tbody>
</table>
