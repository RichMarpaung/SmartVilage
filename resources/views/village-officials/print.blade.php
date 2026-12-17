<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Buku Aparat Pemerintah Desa {{ $village->name }}</title>
    <style>
        @page { size: A4 landscape; margin: 8mm; }
        body { color: #000; font-family: DejaVu Serif, serif; font-size: 6px; }
        h1 { margin: 0 0 18px; text-align: center; font-size: 14px; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        th, td { border: 1px solid #000; padding: 3px 2px; vertical-align: top; word-wrap: break-word; }
        th { text-align: center; vertical-align: middle; font-size: 5.6px; line-height: 1.2; }
        td { line-height: 1.3; }
        .center { text-align: center; }
        .signatures { margin-top: 13px; border: 0; page-break-inside: avoid; }
        .signatures td { width: 50%; border: 0; text-align: center; font-size: 8px; line-height: 1.45; }
        .space { height: 38px; }
    </style>
</head>
<body>
    @include('partials.village-book-header')
    <h1>BUKU APARAT PEMERINTAH DESA</h1>
    <table>
        <colgroup><col style="width:4%"><col style="width:8%"><col style="width:6%"><col style="width:6%"><col style="width:6%"><col style="width:9%"><col style="width:6%"><col style="width:8%"><col style="width:8%"><col style="width:8%"><col style="width:12%"><col style="width:12%"><col style="width:7%"></colgroup>
        <thead><tr><th>NOMOR<br>URUT</th><th>NAMA</th><th>NIAP</th><th>NIP</th><th>JENIS<br>KELAMIN</th><th>TEMPAT DAN<br>TGL LAHIR</th><th>AGAMA</th><th>PANGKAT/<br>GOLONGAN</th><th>JABATAN</th><th>PENDIDIKAN<br>TERAKHIR</th><th>NOMOR DAN TANGGAL<br>KEPUTUSAN PENGANGKATAN</th><th>NOMOR DAN TANGGAL<br>KEPUTUSAN PEMBERHENTIAN</th><th>KET.</th></tr></thead>
        <tbody>
            @forelse($officials as $official)
                <tr><td class="center">{{ $loop->iteration }}</td><td>{{ $official->official_name }}</td><td class="center">{{ $official->niap ?: '—' }}</td><td class="center">{{ $official->nip ?: '—' }}</td><td class="center">{{ $official->gender === 'MALE' ? 'L' : ($official->gender === 'FEMALE' ? 'P' : '—') }}</td><td>{{ trim(($official->birth_place ?: '').($official->birth_date ? ', '.$official->birth_date->format('d-m-Y') : '')) ?: '—' }}</td><td>{{ $official->religionLabel() }}</td><td class="center">{{ $official->rank_grade ?: '—' }}</td><td>{{ $official->position_name }} ({{ $official->appointmentTypeLabel() }})</td><td>{{ $official->educationLabel() }}</td><td>{{ $official->appointment_decision_number }}<br>{{ $official->appointment_decision_date->format('d-m-Y') }}</td><td>{{ $official->dismissal_decision_number ?: '—' }}@if($official->dismissal_decision_date)<br>{{ $official->dismissal_decision_date->format('d-m-Y') }}@endif</td><td>{{ $official->notes ?: '—' }}</td></tr>
            @empty
                <tr><td colspan="13" class="center">Belum ada data.</td></tr>
            @endforelse
        </tbody>
    </table>
    <table class="signatures"><tr><td>MENGETAHUI<br><u>KEPALA DESA {{ mb_strtoupper($village->name) }}</u><div class="space"></div><strong><u>{{ mb_strtoupper($head?->official_name ?? '................................') }}</u></strong></td><td>{{ $village->name }}, {{ now()->translatedFormat('d F Y') }}<br>SEKRETARIS DESA {{ mb_strtoupper($village->name) }}<div class="space"></div><strong><u>{{ mb_strtoupper($secretary?->official_name ?? '................................') }}</u></strong></td></tr></table>
</body>
</html>
