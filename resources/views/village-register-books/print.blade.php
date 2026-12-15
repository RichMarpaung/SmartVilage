<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $bookMeta['label'] }} - {{ $village->name }}</title>
    <style>
        @page { size: A4 landscape; margin: 12mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9.5px; color: #1c1917; margin: 0; }
        .kop-table { width: 100%; border-collapse: collapse; border-bottom: 3px double #1c1917; margin-bottom: 10px; }
        .kop-table td { border: none; padding: 0 4px 6px; vertical-align: middle; }
        .kop-logo { width: 68px; text-align: center; }
        .kop-logo img { width: 54px; height: auto; max-height: 58px; }
        .kop-text { text-align: center; line-height: 1.3; padding-right: 68px !important; }
        .kop-regency { font-size: 11px; font-weight: bold; letter-spacing: 0.4px; }
        .kop-district { font-size: 10.5px; font-weight: bold; }
        .kop-village { font-size: 13px; font-weight: bold; letter-spacing: 0.5px; margin-top: 1px; }
        .kop-address { font-size: 8.5px; color: #44403c; margin-top: 2px; }
        .doc-title { text-align: center; margin: 8px 0 10px; }
        .doc-title h1 { font-size: 12.5px; margin: 0 0 2px; text-transform: uppercase; letter-spacing: 0.3px; }
        .doc-title p.sub { margin: 0; font-size: 9px; color: #57534e; }
        table.data { width: 100%; border-collapse: collapse; margin-top: 6px; }
        table.data th, table.data td { border: 1px solid #a8a29e; padding: 4px 5px; vertical-align: top; }
        table.data th { background: #f5f5f4; text-align: left; font-size: 8.5px; text-transform: uppercase; }
        .right { text-align: right; }
        .signs { width: 100%; margin-top: 20px; border: none; }
        .signs td { border: none; width: 50%; text-align: center; padding-top: 8px; font-size: 9.5px; }
    </style>
</head>
<body>
    <table class="kop-table">
        <tr>
            <td class="kop-logo">
                @if($logoDataUri)
                    <img src="{{ $logoDataUri }}" alt="Logo">
                @endif
            </td>
            <td class="kop-text">
                <div class="kop-regency">PEMERINTAH {{ mb_strtoupper(($village->district?->regency?->type ?: 'Kabupaten').' '.($village->district?->regency?->name ?? 'MAMUJU TENGAH')) }}</div>
                @if($isBpd)
                    <div class="kop-district">KECAMATAN {{ mb_strtoupper($village->district?->name ?? '—') }} &bull; DESA {{ mb_strtoupper($village->name) }}</div>
                    <div class="kop-village">BADAN PERMUSYAWARATAN DESA (BPD)</div>
                @else
                    <div class="kop-district">KECAMATAN {{ mb_strtoupper($village->district?->name ?? '—') }}</div>
                    <div class="kop-village">PEMERINTAH {{ mb_strtoupper($village->type ?: 'DESA') }} {{ mb_strtoupper($village->name) }}</div>
                @endif
                <div class="kop-address">
                    Alamat: {{ $profile?->office_address ?: 'Kantor Desa '.$village->name }}
                    @php($contacts = collect([$profile?->phone, $profile?->email])->filter()->implode(' / '))
                    @if($contacts !== '')
                        &bull; Kontak Layanan: {{ $contacts }}
                    @endif
                </div>
            </td>
        </tr>
    </table>

    <div class="doc-title">
        <h1>{{ mb_strtoupper($bookMeta['label']) }}</h1>
        <p class="sub">{{ $group['name'] }} &bull; Tahun Anggaran {{ $year }}</p>
    </div>

    <table class="data">
        <thead>
            <tr>
                <th style="width:28px;">No</th>
                <th style="width:110px;">Nomor</th>
                <th style="width:80px;">Tanggal</th>
                <th>{{ $bookMeta['title_label'] }}</th>
                <th>{{ $bookMeta['subject_label'] }}</th>
                <th>Lokasi / Tempat</th>
                @if($bookMeta['has_amount'] ?? false)
                    <th class="right" style="width:95px;">Nilai (Rp)</th>
                @endif
                <th style="width:85px;">Status</th>
                <th>Keterangan</th>
            </tr>
        </thead>
        <tbody>
            @forelse($entries as $i => $entry)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $entry->entry_number ?: '—' }}</td>
                    <td>{{ $entry->entry_date?->format('d/m/Y') ?: '—' }}</td>
                    <td>{{ $entry->title }}</td>
                    <td>{{ $entry->subject_name ?: '—' }}</td>
                    <td>{{ $entry->location_text ?: '—' }}</td>
                    @if($bookMeta['has_amount'] ?? false)
                        <td class="right">{{ $entry->amount !== null ? number_format((float) $entry->amount, 2, ',', '.') : '—' }}</td>
                    @endif
                    <td>{{ $bookMeta['statuses'][$entry->status] ?? $entry->status }}</td>
                    <td>{{ $entry->notes ?: '—' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ ($bookMeta['has_amount'] ?? false) ? 9 : 8 }}" style="text-align:center; padding:16px;">Belum ada catatan pada tahun {{ $year }}.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <table class="signs">
        <tr>
            @if($isBpd)
                <td>Mengetahui,<br>Ketua BPD {{ $village->name }}<br><br><br><br><strong>{{ $bpdChair?->name ?? '........................' }}</strong></td>
                <td>{{ $village->name }}, {{ now()->translatedFormat('d F Y') }}<br>Sekretaris BPD<br><br><br><br><strong>{{ $bpdSecretary?->name ?? '........................' }}</strong></td>
            @else
                <td>Mengetahui,<br>Kepala Desa {{ $village->name }}<br><br><br><br><strong>{{ $head?->name ?? '........................' }}</strong></td>
                <td>{{ $village->name }}, {{ now()->translatedFormat('d F Y') }}<br>Sekretaris Desa<br><br><br><br><strong>{{ $secretary?->name ?? '........................' }}</strong></td>
            @endif
        </tr>
    </table>
</body>
</html>
