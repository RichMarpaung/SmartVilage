<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>CV Aparatur Desa — {{ $official->official_name }}</title>
    <style>
        @page { size: A4 portrait; margin: 13mm 15mm; }
        body { color: #111; font-family: DejaVu Sans, sans-serif; font-size: 9px; line-height: 1.45; }
        .cv-title { text-align: center; margin: 6px 0 10px; }
        .cv-title h1 { margin: 0; font-size: 13px; text-decoration: underline; letter-spacing: 0.4px; }
        .cv-title p { margin: 2px 0 0; font-size: 9px; font-weight: bold; color: #334155; }
        .top-wrap { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
        .top-wrap td { vertical-align: top; }
        .photo-box { width: 92px; height: 118px; border: 1px solid #334155; text-align: center; vertical-align: middle; font-size: 8px; color: #64748b; }
        .photo-box img { width: 88px; height: 114px; object-fit: cover; }
        .sec-head { font-size: 9.5px; font-weight: bold; color: #064e3b; background: #ecfdf5; border-left: 3px solid #059669; padding: 4px 7px; margin: 10px 0 6px; }
        .info { width: 100%; border-collapse: collapse; }
        .info td { padding: 3px 4px; vertical-align: top; }
        .info td.no { width: 20px; }
        .info td.lbl { width: 145px; font-weight: bold; }
        .info td.col { width: 10px; }
        .tbl { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
        .tbl th, .tbl td { border: 1px solid #334155; padding: 4px 6px; vertical-align: top; }
        .tbl th { background: #f8fafc; text-align: left; font-size: 8.5px; }
        .sign { width: 100%; margin-top: 20px; border: 0; page-break-inside: avoid; }
        .sign td { border: 0; }
        .space { height: 48px; }
    </style>
</head>
<body>
    @include('partials.village-book-header')

    <div class="cv-title">
        <h1>DAFTAR RIWAYAT HIDUP (CURRICULUM VITAE)</h1>
        <p>APARATUR / PERANGKAT PEMERINTAH DESA {{ mb_strtoupper($village->name) }}</p>
    </div>

    <div class="sec-head">I. KETERANGAN PERORANGAN</div>
    <table class="top-wrap">
        <tr>
            <td>
                <table class="info">
                    <tr><td class="no">1.</td><td class="lbl">Nama Lengkap</td><td class="col">:</td><td><strong>{{ $official->official_name }}</strong></td></tr>
                    <tr><td class="no">2.</td><td class="lbl">NIAP / NIP</td><td class="col">:</td><td>{{ $official->niap ?: '—' }} / {{ $official->nip ?: '—' }}</td></tr>
                    <tr><td class="no">3.</td><td class="lbl">Tempat, Tanggal Lahir</td><td class="col">:</td><td>{{ trim(($official->birth_place ?: '—').($official->birth_date ? ', '.$official->birth_date->translatedFormat('d F Y') : '')) }}</td></tr>
                    <tr><td class="no">4.</td><td class="lbl">Jenis Kelamin</td><td class="col">:</td><td>{{ $official->gender === 'MALE' ? 'Laki-laki' : ($official->gender === 'FEMALE' ? 'Perempuan' : '—') }}</td></tr>
                    <tr><td class="no">5.</td><td class="lbl">Agama</td><td class="col">:</td><td>{{ $official->religionLabel() }}</td></tr>
                    @php
                        $maritalMap = [
                            'SINGLE' => 'Belum Kawin',
                            'MARRIED' => 'Kawin',
                            'DIVORCED' => 'Cerai Hidup',
                            'WIDOWED' => 'Cerai Mati',
                        ];
                        $maritalRaw = $official->resident?->marital_status;
                        $maritalLabel = $maritalMap[$maritalRaw] ?? ($maritalRaw ?: '—');
                    @endphp
                    <tr><td class="no">6.</td><td class="lbl">Status Perkawinan</td><td class="col">:</td><td>{{ $maritalLabel }}</td></tr>
                    <tr><td class="no">7.</td><td class="lbl">Alamat KTP</td><td class="col">:</td><td>{{ $official->resident?->current_address ?? ($cv['domicile_address'] ?? '—') }}</td></tr>
                    <tr><td class="no">8.</td><td class="lbl">Alamat Domisili</td><td class="col">:</td><td>{{ $cv['domicile_address'] ?? ($official->resident?->current_address ?? '—') }}</td></tr>
                    <tr><td class="no">9.</td><td class="lbl">No. HP / Email</td><td class="col">:</td><td>{{ $cv['phone'] ?? ($official->resident?->phone ?? '—') }} / {{ $cv['email'] ?? ($official->resident?->user?->email ?? '—') }}</td></tr>
                    <tr><td class="no">10.</td><td class="lbl">Jabatan / Formasi</td><td class="col">:</td><td><strong>{{ $official->position_name }}</strong> ({{ $official->appointmentTypeLabel() }})</td></tr>
                </table>
            </td>
            <td style="width:98px;text-align:right;">
                <div class="photo-box">
                    @if($photoDataUri)
                        <img src="{{ $photoDataUri }}" alt="Pas Foto">
                    @else
                        <div style="padding-top:44px;">Pas Foto<br>3 &times; 4 / 4 &times; 6</div>
                    @endif
                </div>
            </td>
        </tr>
    </table>

    <div class="sec-head">II. RIWAYAT PENDIDIKAN FORMAL</div>
    <table class="tbl">
        <thead>
            <tr><th style="width:24%">Tahun</th><th>Jenjang / Nama Sekolah / Perguruan Tinggi</th></tr>
        </thead>
        <tbody>
            @forelse($educationRows as $edu)
                <tr><td>{{ $edu['period'] ?: '—' }}</td><td>{{ $edu['institution'] ?: '—' }}</td></tr>
            @empty
                <tr><td>—</td><td>Pendidikan Terakhir: {{ $official->educationLabel() }}</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="sec-head">III. RIWAYAT PEKERJAAN / PENGABDIAN &amp; JABATAN</div>
    <table class="tbl">
        <thead>
            <tr><th style="width:24%">Periode</th><th>Jabatan &amp; Instansi / Lembaga</th></tr>
        </thead>
        <tbody>
            @forelse($careerRows as $car)
                <tr><td>{{ $car['period'] ?: '—' }}</td><td>{{ $car['role_institution'] ?: '—' }}</td></tr>
            @empty
                <tr><td colspan="2">Belum ada riwayat pekerjaan tercatat.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="sec-head">IV. PENGALAMAN ORGANISASI</div>
    <table class="tbl">
        <thead>
            <tr><th style="width:24%">Periode</th><th>Jabatan &amp; Nama Organisasi / Lembaga Desa</th></tr>
        </thead>
        <tbody>
            @forelse($orgRows as $org)
                <tr><td>{{ $org['period'] ?: '—' }}</td><td>{{ $org['role_organization'] ?: '—' }}</td></tr>
            @empty
                <tr><td colspan="2">Belum ada pengalaman organisasi tercatat.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="sec-head">V. PELATIHAN &amp; KETERAMPILAN</div>
    <table class="info">
        <tr><td class="lbl">Pelatihan / Diklat</td><td class="col">:</td><td>{{ $cv['trainings'] ?? '—' }}</td></tr>
        <tr><td class="lbl">Keahlian</td><td class="col">:</td><td>{{ $cv['skills'] ?? '—' }}</td></tr>
    </table>

    <p style="margin-top:12px;">Demikian Daftar Riwayat Hidup ini saya buat dengan sebenarnya untuk dapat dipergunakan sebagaimana mestinya.</p>

    <table class="sign">
        <tr>
            <td style="width:55%"></td>
            <td style="width:45%;text-align:center;">
                {{ $village->name }}, {{ now()->translatedFormat('d F Y') }}<br>
                Hormat saya,
                <div class="space"></div>
                <strong><u>{{ $official->official_name }}</u></strong>
            </td>
        </tr>
    </table>
</body>
</html>
