<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rekapitulasi Lembaga &amp; Unit Desa {{ $village->name }}</title>
    <style>
        @page { size: A4 landscape; margin: 10mm; }
        body { color: #111; font-family: DejaVu Sans, sans-serif; font-size: 8px; }
        h1 { margin: 4px 0 2px; text-align: center; font-size: 13px; letter-spacing: 0.4px; }
        .sub { margin: 0 0 10px; text-align: center; font-size: 8.5px; color: #555; }
        .recap { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        .recap td { border: 1px solid #cbd5e1; background: #f8fafc; padding: 6px 8px; text-align: center; width: 25%; }
        .recap .num { font-size: 13px; font-weight: bold; color: #065f46; display: block; }
        .data { width: 100%; border-collapse: collapse; table-layout: fixed; }
        .data thead { display: table-header-group; }
        .data tr { page-break-inside: avoid; }
        .data th, .data td { border: 1px solid #334155; padding: 4px 5px; vertical-align: middle; word-wrap: break-word; }
        .data th { background: #ecfdf5; text-align: center; font-size: 7.5px; text-transform: uppercase; color: #064e3b; }
        .center { text-align: center; }
        .logo-cell img { width: 26px; height: 26px; object-fit: contain; }
        .signatures { width: 100%; margin-top: 16px; border: 0; page-break-inside: avoid; }
        .signatures td { width: 50%; border: 0; text-align: center; font-size: 8.5px; line-height: 1.5; }
        .space { height: 42px; }
    </style>
</head>
<body>
    @include('partials.village-book-header')

    <h1>REKAPITULASI LEMBAGA &amp; UNIT DESA</h1>
    <p class="sub">Daftar resmi lembaga kemasyarakatan, unit ekonomi, dan kelompok kerja di {{ $village->name }} per {{ now()->translatedFormat('d F Y') }}</p>

    <table class="recap">
        <tr>
            <td><span class="num">{{ $organizations->count() }}</span>Total Lembaga / Unit ({{ $organizations->where('is_active', true)->count() }} Aktif)</td>
            <td><span class="num">{{ $organizations->sum('active_members_count') }}</span>Total Pengurus &amp; Anggota Aktif</td>
            <td><span class="num">{{ $organizations->whereNotNull('deed_document_path')->count() }}</span>Memiliki Dokumen Akta PDF</td>
            <td><span class="num">{{ $organizations->filter(fn ($o) => $o->latitude !== null && $o->longitude !== null)->count() }}</span>Titik Lokasi GIS Terpetakan</td>
        </tr>
    </table>

    <table class="data">
        <colgroup>
            <col style="width:4%">
            <col style="width:6%">
            <col style="width:20%">
            <col style="width:12%">
            <col style="width:9%">
            <col style="width:18%">
            <col style="width:23%">
            <col style="width:8%">
        </colgroup>
        <thead>
            <tr>
                <th>No</th>
                <th>Logo</th>
                <th>Nama Lembaga / Unit</th>
                <th>Jenis</th>
                <th>Anggota</th>
                <th>Dasar Hukum &amp; Akta</th>
                <th>Alamat Sekretariat &amp; GIS</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($organizations as $org)
                @php($logoUri = $org->logoDataUri())
                <tr>
                    <td class="center">{{ $loop->iteration }}</td>
                    <td class="center logo-cell">@if($logoUri)<img src="{{ $logoUri }}" alt="Logo">@else — @endif</td>
                    <td><strong>{{ $org->name }}</strong>@if($org->established_at)<br><span style="color:#64748b;">Berdiri: {{ $org->established_at->format('d/m/Y') }}</span>@endif</td>
                    <td>{{ $types[$org->type] ?? $org->type }}</td>
                    <td class="center"><strong>{{ $org->active_members_count }}</strong> org</td>
                    <td>
                        {{ $org->legal_basis_number ?: '—' }}
                        @if($org->deed_document_path)<br><span style="color:#0369a1;">Akta PDF Tersedia</span>@endif
                    </td>
                    <td>
                        {{ $org->office_address ?: '—' }}
                        @if($org->latitude !== null && $org->longitude !== null)
                            <br><span style="color:#0f766e;">GIS: {{ $org->latitude }}, {{ $org->longitude }}</span>
                        @endif
                    </td>
                    <td class="center">{{ $org->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                </tr>
            @empty
                <tr><td colspan="8" class="center">Belum ada data lembaga atau unit desa.</td></tr>
            @endforelse
        </tbody>
    </table>

    <table class="signatures">
        <tr>
            <td>MENGETAHUI,<br>KEPALA DESA {{ mb_strtoupper($village->name) }}<div class="space"></div><strong><u>{{ mb_strtoupper($head?->official_name ?? '................................') }}</u></strong></td>
            <td>{{ $village->name }}, {{ now()->translatedFormat('d F Y') }}<br>SEKRETARIS DESA {{ mb_strtoupper($village->name) }}<div class="space"></div><strong><u>{{ mb_strtoupper($secretary?->official_name ?? '................................') }}</u></strong></td>
        </tr>
    </table>
</body>
</html>
