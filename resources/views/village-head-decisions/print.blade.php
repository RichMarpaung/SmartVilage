<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Buku Keputusan Kepala Desa {{ $village->name }}</title>
    <style>
        @page { size: A4 landscape; margin: 12mm 14mm; }
        body { color: #000; font-family: DejaVu Serif, serif; font-size: 9px; }
        h1 { margin: 0 0 34px; text-align: left; font-size: 16px; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        th, td { border: 1px solid #000; padding: 5px 4px; vertical-align: top; word-wrap: break-word; }
        th { height: 68px; text-align: center; vertical-align: middle; font-size: 9px; line-height: 1.25; }
        td { min-height: 30px; line-height: 1.4; }
        .center { text-align: center; }
        .signatures { width: 100%; margin-top: 18px; border: 0; page-break-inside: avoid; }
        .signatures td { width: 50%; border: 0; text-align: center; font-size: 10px; line-height: 1.5; }
        .space { height: 50px; }
    </style>
</head>
<body>
    @include('partials.village-book-header')
    <h1 style="text-align:center;margin:0 0 12px;">BUKU KEPUTUSAN KEPALA DESA</h1>
    <table>
        <colgroup>
            <col style="width:8%"><col style="width:20%"><col style="width:15%">
            <col style="width:20%"><col style="width:21%"><col style="width:16%">
        </colgroup>
        <thead>
            <tr>
                <th>NOMOR<br>URUT</th>
                <th>NOMOR DAN TANGGAL<br>KEPUTUSAN KEPALA DESA</th>
                <th>TENTANG</th>
                <th>URAIAN<br>SINGKAT</th>
                <th>NOMOR DAN TANGGAL<br>DILAPORKAN</th>
                <th>KET.</th>
            </tr>
        </thead>
        <tbody>
            @forelse($decisions as $decision)
                <tr>
                    <td class="center">{{ $loop->iteration }}</td>
                    <td>{{ $decision->decision_number }}<br>{{ $decision->decision_at->format('d-m-Y') }}</td>
                    <td>{{ $decision->title }}</td>
                    <td>{{ $decision->summary }}</td>
                    <td>{{ $decision->reported_number ?: '—' }}@if($decision->reported_at)<br>{{ $decision->reported_at->format('d-m-Y') }}@endif</td>
                    <td>{{ $decision->notes ?: '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="center">Belum ada data.</td></tr>
            @endforelse
        </tbody>
    </table>

    <table class="signatures">
        <tr>
            <td>MENGETAHUI<br><u>KEPALA DESA {{ mb_strtoupper($village->name) }}</u><div class="space"></div><strong><u>{{ mb_strtoupper($head?->name ?? '................................') }}</u></strong></td>
            <td>{{ $village->name }}, {{ now()->translatedFormat('d F Y') }}<br>SEKRETARIS DESA {{ mb_strtoupper($village->name) }}<div class="space"></div><strong><u>{{ mb_strtoupper($secretary?->name ?? '................................') }}</u></strong></td>
        </tr>
    </table>
</body>
</html>
