<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Buku Inventaris dan Kekayaan Desa {{ $village->name }}</title>
    <style>
        @page { size: A4 landscape; margin: 7mm; }
        body { color: #000; font-family: DejaVu Serif, serif; font-size: 5.5px; }
        h1 { margin: 0 0 18px; text-align: center; font-size: 14px; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        th, td { border: 1px solid #000; padding: 3px 2px; vertical-align: top; word-wrap: break-word; }
        th { text-align: center; vertical-align: middle; font-size: 5.2px; line-height: 1.15; }
        td { line-height: 1.3; }
        .center { text-align: center; }
        .signatures { margin-top: 12px; border: 0; page-break-inside: avoid; }
        .signatures td { width: 50%; border: 0; text-align: center; font-size: 8px; line-height: 1.45; }
        .space { height: 38px; }
    </style>
</head>
<body>
    @include('partials.village-book-header')
    <h1>BUKU INVENTARIS DAN KEKAYAAN DESA</h1>
    <table>
        <colgroup>
            <col style="width:3%"><col style="width:8%"><col style="width:5%"><col style="width:6%">
            <col style="width:6%"><col style="width:6%"><col style="width:6%"><col style="width:5%">
            <col style="width:5%"><col style="width:5%"><col style="width:5%"><col style="width:7%">
            <col style="width:7%"><col style="width:5%"><col style="width:5%"><col style="width:11%">
        </colgroup>
        <thead>
            <tr>
                <th rowspan="3">NOMOR<br>URUT</th>
                <th rowspan="3">JENIS<br>BARANG/<br>BANGUNAN</th>
                <th colspan="5">ASAL BARANG/BANGUNAN</th>
                <th colspan="2" rowspan="2">KEADAAN BARANG/<br>BANGUNAN AWAL TAHUN</th>
                <th colspan="4">PENGHAPUSAN BARANG DAN BANGUNAN</th>
                <th colspan="2" rowspan="2">KEADAAN BARANG/<br>BANGUNAN AKHIR TAHUN</th>
                <th rowspan="3">KET.</th>
            </tr>
            <tr>
                <th rowspan="2">DIBELI<br>SENDIRI</th><th colspan="3">BANTUAN</th><th rowspan="2">SUMBANGAN</th>
                <th rowspan="2">RUSAK</th><th rowspan="2">DIJUAL</th><th rowspan="2">DISUMBANGKAN</th><th rowspan="2">TGL.<br>PENGHAPUSAN</th>
            </tr>
            <tr>
                <th>PEMERINTAH</th><th>PROVINSI</th><th>KAB./KOTA</th>
                <th>BAIK</th><th>RUSAK</th><th>BAIK</th><th>RUSAK</th>
            </tr>
        </thead>
        <tbody>
            @forelse($inventories as $inventory)
                <tr>
                    <td class="center">{{ $loop->iteration }}</td><td>{{ $inventory->item_type }}</td>
                    @foreach(['self_funded_qty','government_aid_qty','province_aid_qty','regency_aid_qty','donation_qty','beginning_good_qty','beginning_damaged_qty','disposed_damaged_qty','disposed_sold_qty','disposed_donated_qty'] as $field)<td class="center">{{ number_format($inventory->{$field}, 0, ',', '.') }}</td>@endforeach
                    <td class="center">{{ $inventory->disposed_at?->format('d-m-Y') ?? '—' }}</td>
                    <td class="center">{{ number_format($inventory->ending_good_qty, 0, ',', '.') }}</td><td class="center">{{ number_format($inventory->ending_damaged_qty, 0, ',', '.') }}</td>
                    <td>{{ $inventory->notes ?: '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="16" class="center">Belum ada data.</td></tr>
            @endforelse
        </tbody>
    </table>
    <table class="signatures"><tr>
        <td>MENGETAHUI<br><u>KEPALA DESA {{ mb_strtoupper($village->name) }}</u><div class="space"></div><strong><u>{{ mb_strtoupper($head?->name ?? '................................') }}</u></strong></td>
        <td>{{ $village->name }}, {{ now()->translatedFormat('d F Y') }}<br>SEKRETARIS DESA {{ mb_strtoupper($village->name) }}<div class="space"></div><strong><u>{{ mb_strtoupper($secretary?->name ?? '................................') }}</u></strong></td>
    </tr></table>
</body>
</html>
