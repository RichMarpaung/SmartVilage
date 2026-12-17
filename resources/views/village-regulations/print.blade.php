<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Buku Peraturan di Desa {{ $village->name }}</title>
    <style>
        @page { size: A4 landscape; margin: 9mm; }
        body { color: #000; font-family: DejaVu Sans, sans-serif; font-size: 7px; }
        h1 { margin: 0 0 9px; text-align: center; font-size: 13px; }
        .identity { margin: 0 0 9px; line-height: 1.5; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        th, td { border: 1px solid #000; padding: 4px 3px; vertical-align: top; word-wrap: break-word; }
        th { text-align: center; font-size: 6px; line-height: 1.25; }
        td { min-height: 22px; line-height: 1.35; }
        .center { text-align: center; }
        .signatures { width: 100%; margin-top: 14px; border: 0; page-break-inside: avoid; }
        .signatures td { width: 50%; border: 0; text-align: center; font-size: 8px; line-height: 1.45; }
        .space { height: 38px; }
    </style>
</head>
<body>
    @include('partials.village-book-header')
    <h1>BUKU PERATURAN DI DESA</h1>
    <div class="identity">
        DESA: {{ mb_strtoupper($village->name) }}<br>
        KECAMATAN: {{ mb_strtoupper($village->district?->name ?? '—') }}<br>
        KABUPATEN/KOTA: {{ mb_strtoupper($village->district?->regency?->name ?? '—') }}
    </div>

    <table>
        <colgroup>
            <col style="width:3%"><col style="width:9%"><col style="width:10%"><col style="width:12%"><col style="width:15%">
            <col style="width:9%"><col style="width:10%"><col style="width:11%"><col style="width:11%"><col style="width:10%">
        </colgroup>
        <thead>
            <tr>
                <th>NOMOR<br>URUT</th>
                <th>JENIS<br>PERATURAN<br>DI DESA</th>
                <th>NOMOR DAN<br>TANGGAL<br>DITETAPKAN</th>
                <th>TENTANG</th>
                <th>URAIAN<br>SINGKAT</th>
                <th>TANGGAL KESEPAKATAN<br>PERATURAN DESA</th>
                <th>NOMOR DAN<br>TANGGAL<br>DILAPORKAN</th>
                <th>NOMOR DAN TANGGAL<br>DIUNDANGKAN DALAM<br>LEMBARAN DESA</th>
                <th>NOMOR DAN TANGGAL<br>DIUNDANGKAN DALAM<br>BERITA DESA</th>
                <th>KET.</th>
            </tr>
        </thead>
        <tbody>
            @forelse($regulations as $regulation)
                <tr>
                    <td class="center">{{ $loop->iteration }}</td>
                    <td>{{ $regulation->typeLabel() }}</td>
                    <td>{{ $regulation->regulation_number }}<br>{{ $regulation->stipulated_at->format('d-m-Y') }}</td>
                    <td>{{ $regulation->title }}</td>
                    <td>{{ $regulation->summary }}</td>
                    <td class="center">{{ $regulation->agreement_at?->format('d-m-Y') ?? '—' }}</td>
                    <td>{{ $regulation->reported_number ?: '—' }}@if($regulation->reported_at)<br>{{ $regulation->reported_at->format('d-m-Y') }}@endif</td>
                    <td>{{ $regulation->village_gazette_number ?: '—' }}@if($regulation->village_gazette_promulgated_at)<br>{{ $regulation->village_gazette_promulgated_at->format('d-m-Y') }}@endif</td>
                    <td>{{ $regulation->village_news_number ?: '—' }}@if($regulation->village_news_promulgated_at)<br>{{ $regulation->village_news_promulgated_at->format('d-m-Y') }}@endif</td>
                    <td>{{ $regulation->notes ?: '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="10" class="center">Belum ada data.</td></tr>
            @endforelse
        </tbody>
    </table>

    <table class="signatures">
        <tr>
            <td>MENGETAHUI<br>KEPALA DESA {{ mb_strtoupper($village->name) }}<div class="space"></div><strong><u>{{ mb_strtoupper($head?->name ?? '................................') }}</u></strong></td>
            <td>{{ $village->name }}, {{ now()->translatedFormat('d F Y') }}<br>SEKRETARIS DESA {{ mb_strtoupper($village->name) }}<div class="space"></div><strong><u>{{ mb_strtoupper($secretary?->name ?? '................................') }}</u></strong></td>
        </tr>
    </table>
</body>
</html>
