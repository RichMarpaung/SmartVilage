<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Draf Data Keluarga {{ $card->number }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 22px; color: #111; font-family: Arial, sans-serif; font-size: 9px; }
        body::before { content: "DRAF INTERNAL • BUKAN DOKUMEN RESMI DUKCAPIL"; position: fixed; inset: 43% auto auto 7%; z-index: -1; color: rgba(185, 28, 28, .09); font-size: 42px; font-weight: 900; letter-spacing: 3px; transform: rotate(-18deg); white-space: nowrap; }
        .toolbar { display: flex; justify-content: space-between; align-items: center; gap: 16px; margin-bottom: 14px; padding: 10px 12px; border-radius: 8px; background: #fff7ed; color: #9a3412; }
        .toolbar strong { display: block; font-size: 11px; }
        button { border: 0; border-radius: 8px; background: #047857; color: white; padding: 9px 15px; font-weight: 700; cursor: pointer; }
        .heading { position: relative; min-height: 54px; text-align: center; }
        .emblem { position: absolute; left: 0; top: 0; display: grid; width: 48px; height: 48px; place-items: center; border: 2px solid #111; border-radius: 50%; font-size: 13px; font-weight: 900; }
        h1 { margin: 0; font-size: 22px; letter-spacing: 2px; }
        .subtitle { margin: 3px 0 0; font-size: 8px; font-weight: 700; letter-spacing: 1.2px; }
        .number { margin: 5px 0 12px; text-align: center; font-size: 13px; font-weight: 700; }
        .meta { display: grid; grid-template-columns: 125px 1fr 125px 1fr; gap: 4px 8px; margin-bottom: 12px; }
        .label { font-weight: 700; }
        table { width: 100%; margin-top: 8px; border-collapse: collapse; table-layout: fixed; }
        th, td { overflow-wrap: anywhere; border: 1px solid #222; padding: 5px 3px; vertical-align: top; }
        th { background: #eee; font-size: 7px; line-height: 1.25; text-transform: uppercase; }
        td { font-size: 7.5px; line-height: 1.3; }
        .section-title { margin: 10px 0 0; font-size: 8px; font-weight: 800; text-transform: uppercase; }
        .footer { display: grid; grid-template-columns: 1fr 1fr; gap: 90px; margin-top: 18px; text-align: center; }
        .signature { margin-top: 42px; font-weight: 700; text-decoration: underline; }
        .disclaimer { margin-top: 16px; border: 1px solid #b91c1c; padding: 7px; color: #991b1b; text-align: center; font-size: 8px; font-weight: 700; }
        @media print { body { padding: 0; } .toolbar { display: none; } @page { size: A4 landscape; margin: 9mm; } }
    </style>
</head>
<body>
    <div class="toolbar"><div><strong>Draf internal Smart Village</strong>Dokumen ini bukan pengganti KK yang diterbitkan Dukcapil.</div><button type="button" onclick="window.print()">Cetak Draf</button></div>
    <div class="heading"><div class="emblem">RI</div><h1>DRAF DATA KELUARGA</h1><p class="subtitle">REPUBLIK INDONESIA · SUSUNAN DATA FORMAT KARTU KELUARGA</p></div>
    <p class="number">Nomor KK: {{ $card->number }}</p>

    <div class="meta">
        <span class="label">Nama Kepala Keluarga</span><span>: {{ $card->head?->full_name ?? '-' }}</span>
        <span class="label">Desa/Kelurahan</span><span>: {{ $card->village?->name ?? '-' }}</span>
        <span class="label">Alamat</span><span>: {{ $card->address }}</span>
        <span class="label">Kecamatan</span><span>: {{ $card->village?->district?->name ?? '-' }}</span>
        <span class="label">RT/RW</span><span>: {{ $card->neighborhoodUnit ? $card->neighborhoodUnit->rt.' / '.$card->neighborhoodUnit->rw : '-' }}</span>
        <span class="label">Kabupaten/Kota</span><span>: {{ $card->village?->district?->regency?->name ?? '-' }}</span>
        <span class="label">Kode Pos</span><span>: {{ $card->postal_code ?: '-' }}</span>
        <span class="label">Provinsi</span><span>: {{ $card->village?->district?->regency?->province?->name ?? '-' }}</span>
    </div>

    @php
        $gender = ['MALE' => 'Laki-laki', 'FEMALE' => 'Perempuan'];
        $religion = ['ISLAM'=>'Islam','PROTESTANT'=>'Kristen','CATHOLIC'=>'Katolik','HINDU'=>'Hindu','BUDDHIST'=>'Buddha','CONFUCIAN'=>'Khonghucu','BELIEF'=>'Kepercayaan'];
        $education = ['NONE'=>'Tidak/Belum Sekolah','ELEMENTARY'=>'SD/Sederajat','JUNIOR_HIGH'=>'SMP/Sederajat','SENIOR_HIGH'=>'SMA/Sederajat','DIPLOMA'=>'Diploma','BACHELOR'=>'Sarjana','POSTGRADUATE'=>'Pascasarjana'];
        $relationship = ['HEAD'=>'Kepala Keluarga','HUSBAND'=>'Suami','WIFE'=>'Istri','CHILD'=>'Anak','CHILD_IN_LAW'=>'Menantu','GRANDCHILD'=>'Cucu','PARENT'=>'Orang Tua','PARENT_IN_LAW'=>'Mertua','RELATIVE'=>'Famili Lain','OTHER'=>'Lainnya'];
        $marital = ['SINGLE'=>'Belum Kawin','MARRIED'=>'Kawin','DIVORCED'=>'Cerai Hidup','WIDOWED'=>'Cerai Mati'];
        $registration = ['UNKNOWN'=>'Belum Diperbarui','NOT_APPLICABLE'=>'-','REGISTERED'=>'Kawin Tercatat','UNREGISTERED'=>'Kawin Belum Tercatat'];
    @endphp

    <p class="section-title">Data Utama Anggota Keluarga</p>
    <table>
        <thead><tr><th style="width:3%">No.</th><th style="width:15%">Nama Lengkap</th><th style="width:12%">NIK</th><th style="width:7%">Jenis Kelamin</th><th style="width:10%">Tempat Lahir</th><th style="width:8%">Tanggal Lahir</th><th style="width:8%">Agama</th><th style="width:10%">Pendidikan</th><th style="width:12%">Jenis Pekerjaan</th><th style="width:6%">Gol. Darah</th><th style="width:9%">Status Data</th></tr></thead>
        <tbody>@forelse($card->members as $member)<tr><td>{{ $loop->iteration }}</td><td><strong>{{ $member->full_name }}</strong></td><td>{{ $member->nik }}</td><td>{{ $gender[$member->gender] ?? '-' }}</td><td>{{ $member->birth_place }}</td><td>{{ $member->birth_date?->format('d-m-Y') }}</td><td>{{ $religion[$member->religion] ?? '-' }}</td><td>{{ $education[$member->education] ?? '-' }}</td><td>{{ $member->occupation }}</td><td>{{ $member->blood_type ?: '-' }}</td><td>{{ $member->verification_status === 'VERIFIED' ? 'Terverifikasi' : 'Menunggu' }}</td></tr>@empty<tr><td colspan="11" style="text-align:center">Belum ada anggota keluarga.</td></tr>@endforelse</tbody>
    </table>

    <p class="section-title">Data Perkawinan, Kewarganegaraan, Imigrasi, dan Orang Tua</p>
    <table>
        <thead><tr><th style="width:3%">No.</th><th style="width:13%">Status Perkawinan</th><th style="width:9%">Tanggal Perkawinan</th><th style="width:13%">Status Hubungan</th><th style="width:7%">Kewarganegaraan</th><th style="width:11%">No. Paspor</th><th style="width:11%">No. KITAP/KITAS</th><th style="width:16%">Nama Ayah</th><th style="width:17%">Nama Ibu</th></tr></thead>
        <tbody>@forelse($card->members as $member)<tr><td>{{ $loop->iteration }}</td><td>{{ $registration[$member->marriage_registration_status] ?? ($marital[$member->marital_status] ?? '-') }}</td><td>{{ $member->marriage_date?->format('d-m-Y') ?? '-' }}</td><td>{{ $relationship[$member->family_relationship] ?? '-' }}</td><td>{{ $member->citizenship === 'FOREIGN_CITIZEN' ? 'WNA' : 'WNI' }}</td><td>{{ $member->passport_number ?: '-' }}</td><td>{{ $member->residence_permit_number ?: '-' }}</td><td>{{ $member->father_name ?: '-' }}</td><td>{{ $member->mother_name ?: '-' }}</td></tr>@empty<tr><td colspan="9" style="text-align:center">Belum ada anggota keluarga.</td></tr>@endforelse</tbody>
    </table>

    <div class="footer"><div><p>Kepala Keluarga</p><p class="signature">{{ $card->head?->full_name ?? '(................................)' }}</p></div><div><p>Data terakhir diperbarui<br>{{ $card->updated_at->format('d-m-Y H:i') }} WITA</p><p class="signature">Smart Village</p></div></div>
    <div class="disclaimer">DRAF/SALINAN INTERNAL — BUKAN DOKUMEN KEPENDUDUKAN RESMI — TIDAK MEMILIKI TANDA TANGAN ELEKTRONIK DUKCAPIL</div>
</body>
</html>
