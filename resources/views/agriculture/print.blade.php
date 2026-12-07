<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Pertanian {{ $year }}</title>
    <style>
        @page { margin: 12mm }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #111 }
        h1, h2, p { text-align: center; margin: 0 }
        h1 { font-size: 15px }
        h2 { font-size: 11px; margin-top: 4px }
        .summary { margin: 14px 0 }
        .summary td { text-align: center }
        table { width: 100%; border-collapse: collapse }
        th, td { border: 1px solid #333; padding: 5px }
        th { background: #eee }
        .num { text-align: right }
        .center { text-align: center }
        .section { margin: 15px 0 6px; text-align: left; font-weight: bold }
    </style>
</head>
<body>
    <h1>LAPORAN PERTANIAN DESA</h1>
    <h2>DESA {{ mb_strtoupper($village->name) }} &middot; TAHUN {{ $year }}</h2>
    <table class="summary">
        <tr>
            <td>Petani Aktif<br><strong>{{ $summary['farmers'] }}</strong></td>
            <td>Kelompok Tani<br><strong>{{ $summary['groups'] }}</strong></td>
            <td>Luas Lahan<br><strong>{{ number_format($summary['land_ha'], 2, ',', '.') }} ha</strong></td>
            <td>Total Panen<br><strong>{{ number_format($summary['harvest_total'], 2, ',', '.') }} kg</strong></td>
        </tr>
    </table>
    <p class="section">REKAPITULASI HASIL PANEN PERTANIAN</p>
    <table>
        <thead>
            <tr>
                <th>No.</th>
                <th>Tanggal Panen</th>
                <th>Lahan</th>
                <th>Penggarap</th>
                <th>Komoditas</th>
                <th>Musim</th>
                <th class="num">Jumlah</th>
                <th>Mutu</th>
            </tr>
        </thead>
        <tbody>
            @forelse($harvests as $row)
                <tr>
                    <td class="center">{{ $loop->iteration }}</td>
                    <td>{{ $row->harvested_at->format('d-m-Y') }}</td>
                    <td>{{ $row->cultivation?->land?->name ?? '-' }}</td>
                    <td>{{ $row->cultivation?->land?->operator?->resident?->full_name ?? '-' }}</td>
                    <td>{{ $row->cultivation?->commodity?->name ?? '-' }}</td>
                    <td>{{ $row->cultivation?->season?->name ?? '-' }}</td>
                    <td class="num">{{ number_format($row->quantity, 2, ',', '.') }} {{ $row->unit }}</td>
                    <td>{{ $row->quality_grade ?: '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="8" class="center">Belum ada data panen pada tahun ini.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
