<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Profil Lembaga — {{ $organization->name }}</title>
    <style>
        @page { size: A4 portrait; margin: 14mm; }
        body { color: #111; font-family: DejaVu Sans, sans-serif; font-size: 9px; line-height: 1.45; }
        .hero { width: 100%; border-collapse: collapse; margin: 8px 0 14px; border: 1px solid #d1fae5; background: #f0fdf4; }
        .hero td { padding: 10px 12px; vertical-align: middle; }
        .hero-logo { width: 70px; text-align: center; }
        .hero-logo img { width: 56px; height: 56px; object-fit: contain; }
        .hero-title { font-size: 14px; font-weight: bold; color: #064e3b; margin: 2px 0; }
        .hero-badge { font-size: 8px; font-weight: bold; text-transform: uppercase; color: #047857; letter-spacing: 0.5px; }
        .section-title { font-size: 10px; font-weight: bold; text-transform: uppercase; color: #065f46; border-bottom: 1.5px solid #10b981; padding-bottom: 3px; margin: 12px 0 6px; }
        .meta { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        .meta td { border: 1px solid #e2e8f0; padding: 5px 7px; vertical-align: top; }
        .meta td.label { width: 28%; font-weight: bold; background: #f8fafc; color: #475569; }
        .members { width: 100%; border-collapse: collapse; }
        .members th, .members td { border: 1px solid #334155; padding: 5px 6px; vertical-align: middle; }
        .members th { background: #ecfdf5; text-align: center; font-size: 8px; text-transform: uppercase; color: #064e3b; }
        .center { text-align: center; }
        .signatures { width: 100%; margin-top: 22px; border: 0; page-break-inside: avoid; }
        .signatures td { width: 50%; border: 0; text-align: center; font-size: 9px; line-height: 1.5; }
        .space { height: 48px; }
    </style>
</head>
<body>
    @include('partials.village-book-header')

    @php($logoUri = $organization->logoDataUri())
    <table class="hero">
        <tr>
            @if($logoUri)
                <td class="hero-logo"><img src="{{ $logoUri }}" alt="Logo {{ $organization->name }}"></td>
            @endif
            <td>
                <div class="hero-badge">Profil Lembaga / Unit Desa &bull; {{ $types[$organization->type] ?? $organization->type }}</div>
                <div class="hero-title">{{ $organization->name }}</div>
                <div style="color:#475569;">Status: <strong>{{ $organization->is_active ? 'Aktif' : 'Nonaktif' }}</strong> &bull; Pengurus &amp; Anggota Aktif: <strong>{{ $organization->assignments->count() }} orang</strong></div>
            </td>
        </tr>
    </table>

    <div class="section-title">I. Identitas &amp; Legalitas Lembaga</div>
    <table class="meta">
        <tr><td class="label">Nama Lembaga / Unit</td><td><strong>{{ $organization->name }}</strong></td></tr>
        <tr><td class="label">Jenis Lembaga</td><td>{{ $types[$organization->type] ?? $organization->type }}</td></tr>
        <tr><td class="label">Nomor Dasar Hukum / SK</td><td>{{ $organization->legal_basis_number ?: '—' }}</td></tr>
        <tr><td class="label">Tanggal Berdiri</td><td>{{ $organization->established_at?->format('d/m/Y') ?: '—' }}</td></tr>
        <tr><td class="label">Dokumen Akta / SK (PDF)</td><td>{{ $organization->deed_document_path ? ($organization->deed_document_name ?: 'Tersedia (Terunggah)') : 'Belum diunggah' }}</td></tr>
        <tr><td class="label">Alamat Sekretariat / Pusat</td><td>{{ $organization->office_address ?: '—' }}</td></tr>
        <tr><td class="label">Koordinat GIS &amp; Persil</td><td>
            {{ ($organization->latitude !== null && $organization->longitude !== null) ? ($organization->latitude.', '.$organization->longitude) : 'Belum ditandai' }}
            @if($organization->landParcel)
                &bull; Persil {{ $organization->landParcel->parcel_number ?: '#'.$organization->landParcel->id }} ({{ number_format((float) $organization->landParcel->total_area_sqm, 0, ',', '.') }} m²)
            @endif
        </td></tr>
        <tr><td class="label">Catatan / Keterangan</td><td>{{ $organization->notes ?: '—' }}</td></tr>
    </table>

    <div class="section-title">II. Daftar Pengurus &amp; Anggota Aktif ({{ $organization->assignments->count() }} Orang)</div>
    <table class="members">
        <thead>
            <tr>
                <th style="width:6%">No</th>
                <th style="width:30%">Nama Lengkap</th>
                <th style="width:24%">Jabatan / Peran</th>
                <th style="width:22%">Nomor SK / Penetapan</th>
                <th style="width:18%">Sumber Data</th>
            </tr>
        </thead>
        <tbody>
            @forelse($organization->assignments as $member)
                <tr>
                    <td class="center">{{ $loop->iteration }}</td>
                    <td><strong>{{ $member->official_name }}</strong></td>
                    <td>{{ $member->position_name }}</td>
                    <td>{{ $member->appointment_decision_number ?: '—' }}</td>
                    <td class="center">{{ $member->source_type === 'RESIDENT' ? 'Data Penduduk' : 'Input Manual' }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="center">Belum ada pengurus atau anggota aktif yang tercatat.</td></tr>
            @endforelse
        </tbody>
    </table>

    <table class="signatures">
        <tr>
            <td>MENGETAHUI,<br>KEPALA DESA {{ mb_strtoupper($village->name) }}<div class="space"></div><strong><u>{{ mb_strtoupper($head?->official_name ?? '................................') }}</u></strong></td>
            <td>{{ $village->name }}, {{ now()->translatedFormat('d F Y') }}<br>KETUA / PENGURUS {{ mb_strtoupper($organization->name) }}<div class="space"></div><strong><u>{{ mb_strtoupper($organization->assignments->first()?->official_name ?? '................................') }}</u></strong></td>
        </tr>
    </table>
</body>
</html>
