<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Buku Tanah Kas Desa {{ $village->name }}</title>
    <style>
        @page { size: A4 landscape; margin: 5mm; }
        body { color: #000; font-family: DejaVu Serif, serif; font-size: 4.5px; }
        h1 { margin: 0 0 13px; text-align: center; font-size: 13px; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        th, td { border: 1px solid #000; padding: 2px 1px; vertical-align: top; word-wrap: break-word; }
        th { text-align: center; vertical-align: middle; font-size: 4.1px; line-height: 1.1; }
        td { line-height: 1.25; }
        .center { text-align: center; }
        .signatures { margin-top: 10px; border: 0; page-break-inside: avoid; }
        .signatures td { width: 50%; border: 0; text-align: center; font-size: 7px; line-height: 1.4; }
        .space { height: 32px; }
    </style>
</head>
<body>
    @include('partials.village-book-header')
    <h1>BUKU TANAH KAS DESA</h1>
    <table>
        <colgroup>@foreach([3,5,6,4,3,4,4,4,4,4,5,3,3,3,4,4,3,3,3,3,6,6,7,6] as $width)<col style="width:{{ $width }}%">@endforeach</colgroup>
        <thead>
            <tr><th rowspan="3">NOMOR<br>URUT</th><th rowspan="3">ASAL TANAH<br>KAS DESA</th><th rowspan="3">NOMOR SERTIFIKAT/<br>BUKU LETTER C/<br>PERSIL</th><th rowspan="3">LUAS<br>(m²)</th><th rowspan="3">KELAS</th><th colspan="6">PEROLEHAN TKD</th><th colspan="5">JENIS TKD</th><th colspan="2" rowspan="2">PATOK TANDA BATAS</th><th colspan="2" rowspan="2">PAPAN NAMA</th><th rowspan="3">LOKASI</th><th rowspan="3">PERUNTUKAN</th><th rowspan="3">MUTASI</th><th rowspan="3">KET.</th></tr>
            <tr><th rowspan="2">ASLI MILIK<br>DESA</th><th colspan="4">BANTUAN</th><th rowspan="2">TGL.<br>PEROLEHAN</th><th rowspan="2">SAWAH</th><th rowspan="2">TEGALAN</th><th rowspan="2">KEBUN</th><th rowspan="2">TAMBAK/<br>KOLAM</th><th rowspan="2">TANAH KERING/<br>DARAT</th></tr>
            <tr><th>PEMERINTAH</th><th>PROVINSI</th><th>KAB./KOTA</th><th>LAIN-LAIN</th><th>ADA</th><th>TDK ADA</th><th>ADA</th><th>TDK ADA</th></tr>
        </thead>
        <tbody>
            @forelse($lands as $land)
                <tr><td class="center">{{ $loop->iteration }}</td><td>{{ $land->originLabel() }}{{ $land->origin_detail ? ': '.$land->origin_detail : '' }}</td><td>{{ $land->documentTypeLabel() }}: {{ $land->document_number }}</td><td class="center">{{ number_format((float)$land->area_sqm, 2, ',', '.') }}</td><td class="center">{{ $land->land_class ?: '—' }}</td>@foreach(['village_purchase_sqm','government_aid_sqm','province_aid_sqm','regency_aid_sqm','other_acquisition_sqm'] as $field)<td class="center">{{ number_format((float)$land->{$field}, 2, ',', '.') }}</td>@endforeach<td class="center">{{ $land->acquired_at->format('d-m-Y') }}</td>@foreach(['rice_field_sqm','dry_field_sqm','garden_sqm','pond_sqm','dry_land_sqm','boundary_marked_sqm','boundary_unmarked_sqm','name_board_present_sqm','name_board_absent_sqm'] as $field)<td class="center">{{ number_format((float)$land->{$field}, 2, ',', '.') }}</td>@endforeach<td>{{ $land->locationLabel() }}</td><td>{{ $land->landUseLabel() }}</td><td>{{ $land->mutation_notes ?: '—' }}</td><td>{{ $land->notes ?: '—' }}</td></tr>
            @empty<tr><td colspan="24" class="center">Belum ada data.</td></tr>@endforelse
        </tbody>
    </table>
    <table class="signatures"><tr><td>MENGETAHUI<br><u>KEPALA DESA {{ mb_strtoupper($village->name) }}</u><div class="space"></div><strong><u>{{ mb_strtoupper($head?->official_name ?? '................................') }}</u></strong></td><td>{{ $village->name }}, {{ now()->translatedFormat('d F Y') }}<br>SEKRETARIS DESA {{ mb_strtoupper($village->name) }}<div class="space"></div><strong><u>{{ mb_strtoupper($secretary?->official_name ?? '................................') }}</u></strong></td></tr></table>
</body>
</html>
