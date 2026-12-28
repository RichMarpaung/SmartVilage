<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Profil {{ ucfirst($village->type) }} {{ $village->name }} - Tahun {{ $report['year'] }}</title>
    <style>
        @page { size: A4 portrait; margin: 14mm; }
        * { box-sizing: border-box; }
        body {
            font-family: Arial, Helvetica, sans-serif;
            color: #1c1917;
            font-size: 11px;
            line-height: 1.45;
            margin: 0;
            padding: 16px;
            background: #f5f5f4;
        }
        .sheet {
            max-width: 210mm;
            margin: 0 auto;
            background: #fff;
            padding: 16mm 14mm;
            box-shadow: 0 4px 24px rgba(0,0,0,.08);
        }
        .toolbar {
            max-width: 210mm;
            margin: 0 auto 12px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
        }
        .btn-print {
            background: #059669;
            color: #fff;
            border: 0;
            border-radius: 8px;
            padding: 9px 16px;
            font-weight: 700;
            cursor: pointer;
            font-size: 12px;
        }
        .kop {
            display: table;
            width: 100%;
            border-bottom: 3px double #1c1917;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }
        .kop-logo { display: table-cell; width: 72px; vertical-align: middle; text-align: center; }
        .kop-logo img { width: 58px; height: auto; max-height: 62px; }
        .kop-text { display: table-cell; vertical-align: middle; text-align: center; padding-right: 72px; }
        .kop-text .l1 { font-size: 12px; font-weight: 700; }
        .kop-text .l2 { font-size: 11.5px; font-weight: 700; }
        .kop-text .l3 { font-size: 14.5px; font-weight: 700; margin-top: 2px; }
        .kop-text .l4 { font-size: 9.5px; color: #44403c; margin-top: 2px; }

        .doc-header { text-align: center; margin: 12px 0 18px; }
        .doc-header h1 { font-size: 16px; margin: 0 0 4px; letter-spacing: .4px; text-transform: uppercase; }
        .doc-header p { margin: 0; font-size: 11px; color: #57534e; }

        h2.chapter {
            font-size: 12.5px;
            background: #ecfdf5;
            border-left: 4px solid #059669;
            padding: 6px 10px;
            margin: 18px 0 8px;
            text-transform: uppercase;
            page-break-after: avoid;
        }
        h3.subchapter {
            font-size: 11px;
            margin: 12px 0 6px;
            color: #065f46;
            page-break-after: avoid;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            page-break-inside: auto;
        }
        tr { page-break-inside: avoid; }
        th, td {
            border: 1px solid #d6d3d1;
            padding: 4px 6px;
            vertical-align: top;
            font-size: 9.5px;
        }
        th {
            background: #f5f5f4;
            text-align: left;
            font-weight: 700;
            font-size: 9px;
        }
        .num { text-align: right; font-variant-numeric: tabular-nums; }
        .center { text-align: center; }
        .kv td:first-child { width: 40%; font-weight: 600; background: #fafaf9; }
        .signs { margin-top: 24px; border: 0; }
        .signs td { border: 0; width: 50%; text-align: center; padding-top: 8px; font-size: 10.5px; }
        .space { height: 52px; }
        .muted { color: #78716c; }
        .page-break { page-break-before: always; }

        @media print {
            body { background: #fff; padding: 0; }
            .sheet { box-shadow: none; padding: 0; max-width: none; }
            .toolbar { display: none; }
        }
    </style>
</head>
<body>
    @php($p = $village->currentProfile)
    @php($regencyName = mb_strtoupper(($village->district?->regency?->type ?: 'Kabupaten').' '.($village->district?->regency?->name ?? 'MAMUJU TENGAH')))

    <div class="toolbar">
        <div class="muted">Dokumen Lengkap Profil {{ ucfirst($village->type) }} (Format Prodeskel) &middot; Dicetak {{ $report['generated_at']->translatedFormat('d F Y H:i') }}</div>
        <button type="button" class="btn-print" onclick="window.print()">Cetak / Simpan PDF</button>
    </div>

    <div class="sheet">
        <div class="kop">
            <div class="kop-logo">
                @if($report['logo_data_uri'])
                    <img src="{{ $report['logo_data_uri'] }}" alt="Logo">
                @endif
            </div>
            <div class="kop-text">
                <div class="l1">PEMERINTAH {{ $regencyName }}</div>
                <div class="l2">KECAMATAN {{ mb_strtoupper($village->district?->name ?? '—') }}</div>
                <div class="l3">PEMERINTAH {{ mb_strtoupper($village->type ?: 'DESA') }} {{ mb_strtoupper($village->name) }}</div>
                <div class="l4">
                    Alamat: {{ $p?->office_address ?: 'Kantor Desa '.$village->name }}
                    @php($contacts = collect([$p?->phone, $p?->email])->filter()->implode(' / '))
                    @if($contacts !== '')
                        &bull; Kontak: {{ $contacts }}
                    @endif
                </div>
            </div>
        </div>

        <div class="doc-header">
            <h1>LAPORAN PROFIL {{ mb_strtoupper($village->type ?: 'DESA') }} DAN KELURAHAN</h1>
            <p style="font-size:12px; font-weight:700; margin-top:4px;">DAFTAR ISIAN POTENSI DAN TINGKAT PERKEMBANGAN {{ mb_strtoupper($village->type ?: 'DESA') }} {{ mb_strtoupper($village->name) }}</p>
            <p>{{ ucfirst($village->type) }} {{ $village->name }}, Kec. {{ $village->district?->name ?? '—' }}, {{ $village->district?->regency?->name ?? '—' }}, Prov. {{ $village->district?->regency?->province?->name ?? '—' }} &bull; Tahun {{ $report['year'] }}</p>
            <p style="font-size:9.5px; margin-top:4px;">Berdasarkan Permendagri No. 12 Tahun 2007 tentang Pedoman Penyusunan dan Pendayagunaan Data Profil Desa dan Kelurahan, UU Nomor 6 Tahun 2014 jo. UU Nomor 3 Tahun 2024 &amp; PP Nomor 16 Tahun 2026 (Sistem Informasi Desa, Pasal 164)</p>
        </div>

        {{-- IDENTITAS UMUM DESA / KELURAHAN --}}
        <h2 class="chapter">Identitas Umum {{ ucfirst($village->type) }} / Kelurahan</h2>
        <table class="kv">
            <tr><td>Nama {{ ucfirst($village->type) }} / Kelurahan</td><td><strong>{{ $village->name }}</strong> ({{ ucfirst($village->type) }})</td></tr>
            <tr><td>Kode Kemendagri / Kode Lokal</td><td>{{ $village->code }} / {{ $p?->local_code ?: '—' }}</td></tr>
            <tr><td>Kecamatan / Kabupaten-Kota / Provinsi</td><td>{{ $village->district?->name ?? '—' }} / {{ $village->district?->regency?->name ?? '—' }} / {{ $village->district?->regency?->province?->name ?? '—' }}</td></tr>
            <tr><td>Kepala {{ ucfirst($village->type) }} / Sekretaris {{ ucfirst($village->type) }}</td><td>{{ $report['head']?->name ?? '—' }} / {{ $report['secretary']?->name ?? '—' }}</td></tr>
            <tr><td>Alamat Kantor</td><td>{{ $p?->office_address ?: '—' }}</td></tr>
            <tr><td>Telepon / Email / Website</td><td>{{ collect([$p?->phone, $p?->email, $p?->website])->filter()->implode(' · ') ?: '—' }}</td></tr>
            <tr><td>Hari Jadi / Tahun Pembentukan</td><td>{{ $p?->anniversary_date?->translatedFormat('d F Y') ?? '—' }}</td></tr>
            <tr><td>Luas Wilayah &amp; Koordinat Kantor</td><td>{{ $p?->area_size ? $p->area_size.' '.$p->area_unit : '—' }} &bull; {{ $p?->office_latitude ? $p->office_latitude.', '.$p->office_longitude : '—' }}</td></tr>
            <tr><td>Visi</td><td>{{ $p?->vision ?: '—' }}</td></tr>
            <tr>
                <td>Misi</td>
                <td>
                    @if(!empty($p?->missions))
                        <ol style="margin:0; padding-left:16px;">
                            @foreach($p->missions as $m)<li>{{ $m }}</li>@endforeach
                        </ol>
                    @else
                        —
                    @endif
                </td>
            </tr>
            <tr><td>Moto</td><td>{{ $p?->motto ?: '—' }}</td></tr>
        </table>

        @include('village-profile.partials.prodeskel-part1')
        @include('village-profile.partials.prodeskel-part2')

        <table class="signs">
            <tr>
                <td>
                    Mengetahui,<br>
                    Kepala {{ ucfirst($village->type) }} {{ $village->name }}
                    <div class="space"></div>
                    <strong><u>{{ $report['head']?->name ?? '................................' }}</u></strong>
                </td>
                <td>
                    {{ $village->name }}, {{ $report['generated_at']->translatedFormat('d F Y') }}<br>
                    Sekretaris {{ ucfirst($village->type) }} {{ $village->name }}
                    <div class="space"></div>
                    <strong><u>{{ $report['secretary']?->name ?? '................................' }}</u></strong>
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
