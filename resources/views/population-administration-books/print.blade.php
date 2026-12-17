<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $book }} - {{ $village->name }}</title>
    <style>
        @page { margin: 8mm; }
        body { color: #000; font-family: DejaVu Serif, serif; font-size: 6.5px; }
        h1 { margin: 0 0 14px; text-align: center; font-size: 14px; }
        .meta { margin: 0 0 8px; font-size: 8px; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        th, td { border: 1px solid #000; padding: 2px; vertical-align: middle; word-wrap: break-word; }
        th { text-align: center; font-size: 5.8px; line-height: 1.15; }
        .center { text-align: center; }
        .signatures { margin-top: 12px; }
        .signatures td { border: 0; text-align: center; font-size: 8px; line-height: 1.5; }
        .space { height: 35px; }
        .empty { height: 28px; text-align: center; }
        .recap th, .recap td { font-size: 5px; padding: 1.5px; }
        .book-page { page-break-after: always; }
    </style>
</head>
<body>
@php
    $monthName = \Illuminate\Support\Carbon::create($year, $month, 1)->translatedFormat('F');
    $title = [
        'induk' => 'BUKU INDUK PENDUDUK',
        'mutasi' => 'BUKU MUTASI PENDUDUK DESA',
        'rekap' => 'BUKU REKAPITULASI JUMLAH PENDUDUK',
        'sementara' => 'BUKU PENDUDUK SEMENTARA',
        'ktp_kk' => 'BUKU KARTU TANDA PENDUDUK DAN BUKU KARTU KELUARGA',
    ][$book];
    $literacyCodes = ['LATIN' => 'L', 'REGIONAL' => 'D', 'ARABIC' => 'A', 'ARABIC_LATIN' => 'AL', 'ARABIC_REGIONAL' => 'AD', 'ARABIC_LATIN_REGIONAL' => 'ALD'];
    $maritalCodes = ['SINGLE' => 'BK', 'MARRIED' => 'K'];
    $familyLabels = ['HEAD' => 'KK', 'HUSBAND' => 'Suami', 'WIFE' => 'Ist', 'CHILD' => 'AK', 'ADOPTED_CHILD' => 'AA', 'DOMESTIC_HELPER' => 'Pemb', 'CHILD_IN_LAW' => 'Menantu', 'GRANDCHILD' => 'Cucu', 'PARENT' => 'Orang Tua', 'PARENT_IN_LAW' => 'Mertua', 'RELATIVE' => 'Famili', 'OTHER' => 'Lainnya'];
@endphp
@unless($book === 'induk')
    @include('partials.village-book-header')
    <h1>{{ $title }}</h1>
    <p class="meta">DESA: {{ mb_strtoupper($village->name) }} &nbsp;&nbsp; KECAMATAN: {{ mb_strtoupper($village->district?->name ?? '-') }} &nbsp;&nbsp; KABUPATEN: {{ mb_strtoupper($village->district?->regency?->name ?? '-') }}</p>
@endunless

@if($book === 'induk')
    @php
        $households = $records->groupBy(fn ($resident) => $resident->family_card_id ? 'kk-'.$resident->family_card_id : 'penduduk-'.$resident->id);
        if ($households->isEmpty()) {
            $households = collect([collect()]);
        }
    @endphp
    @foreach($households as $household)
    <section class="{{ $loop->last ? '' : 'book-page' }}">
    @include('partials.village-book-header')
    <h1>{{ $title }}</h1>
    <p class="meta">DESA: {{ mb_strtoupper($village->name) }} &nbsp;&nbsp; KECAMATAN: {{ mb_strtoupper($village->district?->name ?? '-') }} &nbsp;&nbsp; KABUPATEN: {{ mb_strtoupper($village->district?->regency?->name ?? '-') }}</p>
    <p class="meta">NOMOR KK: {{ $household->first()?->family_card_number ?: '-' }}</p>
    <table>
        <thead><tr>
            <th style="width:3%">NOMOR URUT</th><th style="width:8%">NAMA LENGKAP / PANGGILAN</th><th style="width:3%">JENIS KELAMIN</th><th style="width:4%">STATUS PERKAWINAN</th>
            <th style="width:6%">TEMPAT LAHIR</th><th style="width:6%">TANGGAL LAHIR</th><th style="width:5%">AGAMA</th><th style="width:7%">PENDIDIKAN TERAKHIR</th>
            <th style="width:7%">PEKERJAAN</th><th style="width:8%">DAPAT MEMBACA HURUF</th><th style="width:5%">KEWARGANEGARAAN</th>
            <th style="width:12%">ALAMAT LENGKAP</th><th style="width:7%">KEDUDUKAN DALAM KELUARGA</th><th style="width:8%">NIK</th>
            <th style="width:8%">NOMOR KK</th><th>KET.</th>
        </tr></thead>
        <tbody>@forelse($household as $index => $resident)<tr>
            <td class="center">{{ $index + 1 }}</td><td>{{ $resident->full_name }}<br>{{ $resident->nickname }}</td><td class="center">{{ $resident->gender === 'MALE' ? 'L' : 'P' }}</td><td class="center">{{ $maritalCodes[$resident->marital_status] ?? ($resident->gender === 'FEMALE' ? 'JD' : 'DD') }}</td>
            <td>{{ $resident->birth_place }}</td><td class="center">{{ $resident->birth_date?->format('d-m-Y') }}</td><td>{{ str($resident->religion)->headline() }}</td><td>{{ str($resident->education)->headline() }}</td>
            <td>{{ $resident->occupation }}</td><td class="center">{{ $literacyCodes[$resident->literacy_code] ?? '' }}</td><td class="center">{{ $resident->citizenship === 'FOREIGN_CITIZEN' ? 'WNA' : 'WNI' }}</td>
            <td>{{ $resident->current_address }}</td><td>{{ $familyLabels[$resident->family_relationship] ?? str($resident->family_relationship)->headline() }}</td><td>{{ $resident->nik }}</td><td>{{ $resident->family_card_number }}</td><td>{{ $resident->notes }}</td>
        </tr>@empty<tr><td colspan="16" class="empty">Belum ada data.</td></tr>@endforelse</tbody>
    </table>
    @include('population-administration-books.partials.signatures')
    </section>
    @endforeach
@elseif($book === 'mutasi')
    <p class="meta">BULAN: {{ mb_strtoupper($monthName) }} {{ $year }}</p>
    <table>
        <thead><tr>
            <th style="width:4%">NOMOR URUT</th><th style="width:10%">NAMA LENGKAP / PANGGILAN</th><th style="width:7%">TEMPAT LAHIR</th><th style="width:7%">TANGGAL LAHIR</th>
            <th style="width:3%">L/P</th><th style="width:4%">WNI/WNA</th><th>DATANG DARI</th><th style="width:7%">TANGGAL DATANG</th>
            <th>PINDAH KE</th><th style="width:7%">TANGGAL PINDAH</th><th style="width:9%">TEMPAT MENINGGAL</th><th style="width:7%">TANGGAL MENINGGAL</th><th style="width:8%">KET.</th>
        </tr></thead>
        <tbody>@forelse($records as $event)<tr>
            <td class="center">{{ $event->mutation_sequence }}</td><td>{{ $event->full_name }}<br>{{ $event->nickname }}</td><td>{{ $event->birth_place }}</td><td class="center">{{ $event->birth_date?->format('d-m-Y') }}</td>
            <td class="center">{{ $event->gender === 'MALE' ? 'L' : 'P' }}</td><td class="center">{{ $event->citizenship === 'FOREIGN_CITIZEN' ? 'WNA' : 'WNI' }}</td>
            <td>{{ $event->event_type === 'ARRIVAL' ? $event->origin_address : '' }}</td><td class="center">{{ $event->event_type === 'ARRIVAL' ? $event->event_date?->format('d-m-Y') : '' }}</td>
            <td>{{ $event->event_type === 'DEPARTURE' ? $event->destination_address : '' }}</td><td class="center">{{ $event->event_type === 'DEPARTURE' ? $event->event_date?->format('d-m-Y') : '' }}</td>
            <td>{{ $event->event_type === 'DEATH' ? $event->death_place : '' }}</td><td class="center">{{ $event->event_type === 'DEATH' ? $event->event_date?->format('d-m-Y') : '' }}</td><td>{{ $event->notes }}</td>
        </tr>@empty<tr><td colspan="13" class="empty">Belum ada data.</td></tr>@endforelse</tbody>
    </table>
@elseif($book === 'rekap')
    <p class="meta">BULAN: {{ mb_strtoupper($monthName) }} {{ $year }}</p>
    <table class="recap"><thead>
        <tr><th rowspan="2">NOMOR URUT</th><th rowspan="2">NAMA DUSUN / LINGKUNGAN</th><th colspan="7">JUMLAH PENDUDUK AWAL BULAN</th><th colspan="4">TAMBAHAN BULAN INI - LAHIR</th><th colspan="4">TAMBAHAN BULAN INI - DATANG</th><th colspan="4">PENGURANGAN BULAN INI - MENINGGAL</th><th colspan="4">PENGURANGAN BULAN INI - PINDAH</th><th colspan="7">JUMLAH PENDUDUK AKHIR BULAN</th><th rowspan="2">KET.</th></tr>
        <tr>@foreach(['WNA L','WNA P','WNI L','WNI P','JML KK','ANGGOTA KELUARGA','JML JIWA','WNA L','WNA P','WNI L','WNI P','WNA L','WNA P','WNI L','WNI P','WNA L','WNA P','WNI L','WNI P','WNA L','WNA P','WNI L','WNI P','WNA L','WNA P','WNI L','WNI P','JML KK','ANGGOTA KELUARGA','JML JIWA'] as $heading)<th>{{ $heading }}</th>@endforeach</tr>
    </thead><tbody>
        @forelse($records as $index => $row)<tr><td class="center">{{ $index + 1 }}</td><td>{{ $row->area_name_snapshot }}</td>
            @foreach(['opening_wna_male','opening_wna_female','opening_wni_male','opening_wni_female','opening_family_heads','opening_family_members'] as $field)<td class="center">{{ $row->{$field} }}</td>@endforeach<td class="center">{{ $row->opening_family_heads + $row->opening_family_members }}</td>
            @foreach(['birth_wna_male','birth_wna_female','birth_wni_male','birth_wni_female','arrival_wna_male','arrival_wna_female','arrival_wni_male','arrival_wni_female','death_wna_male','death_wna_female','death_wni_male','death_wni_female','departure_wna_male','departure_wna_female','departure_wni_male','departure_wni_female','closing_wna_male','closing_wna_female','closing_wni_male','closing_wni_female','closing_family_heads','closing_family_members'] as $field)<td class="center">{{ $row->{$field} }}</td>@endforeach<td class="center">{{ $row->closing_family_heads + $row->closing_family_members }}</td>
            <td>{{ $row->notes }}</td></tr>@empty<tr><td colspan="33" class="empty">Belum ada data.</td></tr>@endforelse
    </tbody></table>
@elseif($book === 'sementara')
    <p class="meta">TAHUN: {{ $year }}</p>
    <table><thead><tr>
        <th style="width:3%">NOMOR URUT</th><th style="width:8%">NAMA LENGKAP</th><th style="width:2%">L</th><th style="width:2%">P</th><th style="width:7%">NOMOR IDENTITAS / TANDA PENGENAL</th>
        <th style="width:7%">TEMPAT DAN TANGGAL LAHIR / UMUR</th><th style="width:6%">PEKERJAAN</th><th style="width:4%">KEBANGSAAN</th><th style="width:5%">KETURUNAN / NEGARA ASAL</th>
        <th>DATANG DARI</th><th style="width:7%">MAKSUD DAN TUJUAN</th><th>YANG DIKUNJUNGI</th><th style="width:6%">TANGGAL DATANG</th><th style="width:6%">TANGGAL PERGI</th><th style="width:7%">KET.</th>
    </tr></thead><tbody>
        @forelse($records as $visit)<tr><td class="center">{{ $visit->sequence }}</td><td>{{ $visit->full_name }}</td><td class="center">{{ $visit->gender === 'MALE' ? 'L' : '' }}</td><td class="center">{{ $visit->gender === 'FEMALE' ? 'P' : '' }}</td><td>{{ $visit->identity_type }}<br>{{ $visit->identity_number }}</td>
            <td>{{ $visit->birth_place }}<br>{{ $visit->birth_date?->format('d-m-Y') ?: ($visit->age_years !== null ? $visit->age_years.' tahun' : '') }}</td><td>{{ $visit->occupation }}</td><td class="center">{{ $visit->citizenship === 'INDONESIAN_CITIZEN' ? 'WNI' : '' }}</td><td>{{ $visit->citizenship === 'FOREIGN_CITIZEN' ? ($visit->origin_country ?: 'WNA') : '' }}</td>
            <td>{{ $visit->origin_address }}</td><td>{{ str($visit->visit_purpose)->headline() }} {{ $visit->visit_purpose_detail }}</td><td>{{ $visit->visited_name }}<br>{{ $visit->visited_address }}</td><td class="center">{{ $visit->arrived_on?->format('d-m-Y') }}</td><td class="center">{{ $visit->departed_on?->format('d-m-Y') }}</td><td>{{ $visit->status === 'CANCELLED' ? 'Dibatalkan: '.$visit->cancellation_reason : $visit->notes }}</td></tr>
        @empty<tr><td colspan="15" class="empty">Belum ada data.</td></tr>@endforelse
    </tbody></table>
@else
    <p class="meta">TAHUN: {{ $year }}</p>
    <table><thead><tr>
        <th style="width:3%">NOMOR URUT</th><th style="width:7%">NOMOR KK</th><th style="width:8%">NAMA LENGKAP</th><th style="width:7%">NIK</th><th style="width:3%">L/P</th><th style="width:7%">TEMPAT DAN TANGGAL LAHIR</th>
        <th style="width:4%">GOL. DARAH</th><th style="width:5%">AGAMA</th><th style="width:6%">PENDIDIKAN</th><th style="width:6%">PEKERJAAN</th><th>ALAMAT</th>
        <th style="width:6%">STATUS PERKAWINAN</th><th style="width:7%">TEMPAT DAN TANGGAL DIKELUARKAN KTP</th><th style="width:6%">STATUS HUBUNGAN KELUARGA</th>
        <th style="width:4%">WNI/WNA</th><th style="width:6%">AYAH</th><th style="width:6%">IBU</th><th style="width:6%">MULAI TINGGAL</th><th style="width:5%">KET.</th>
    </tr></thead><tbody>
        @forelse($records as $index => $resident)@php($ktp = $resident->activeKtpDocument)<tr>
            <td class="center">{{ $index + 1 }}</td><td>{{ $resident->family_card_number }}</td><td>{{ $resident->full_name }}</td><td>{{ $resident->nik }}</td><td class="center">{{ $resident->gender === 'MALE' ? 'L' : 'P' }}</td><td>{{ $resident->birth_place }}<br>{{ $resident->birth_date?->format('d-m-Y') }}</td>
            <td class="center">{{ $resident->blood_type }}</td><td>{{ str($resident->religion)->headline() }}</td><td>{{ str($resident->education)->headline() }}</td><td>{{ $resident->occupation }}</td><td>{{ $resident->current_address }}</td>
            <td>{{ str($resident->marital_status)->headline() }}</td><td>{{ $ktp?->issuedRegency?->name ?: $ktp?->issued_place_manual }}<br>{{ $ktp?->issued_on?->format('d-m-Y') }}</td><td>{{ str($resident->family_relationship)->headline() }}</td>
            <td class="center">{{ $resident->citizenship === 'FOREIGN_CITIZEN' ? 'WNA' : 'WNI' }}</td><td>{{ $resident->father_name }}</td><td>{{ $resident->mother_name }}</td><td class="center">{{ $resident->residing_since?->format('d-m-Y') }}</td><td>{{ $resident->notes }}</td>
        </tr>@empty<tr><td colspan="19" class="empty">Belum ada data.</td></tr>@endforelse
    </tbody></table>
@endif

@unless($book === 'induk')
    @include('population-administration-books.partials.signatures')
@endunless
</body>
</html>
