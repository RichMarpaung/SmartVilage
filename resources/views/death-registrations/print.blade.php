<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Surat Keterangan Kematian {{ $registration->resident->full_name }}</title>
    <style>
        @page{size:A4;margin:18mm}body{font-family:Arial,sans-serif;color:#171717;font-size:12px;line-height:1.55}.header{text-align:center;border-bottom:3px double #111;padding-bottom:12px}.header h1,.header p{margin:0}.title{text-align:center;margin:25px 0 18px}.title h2{font-size:16px;text-decoration:underline;margin:0}.title p{margin:3px}.row{display:grid;grid-template-columns:190px 12px 1fr;padding:3px 0}.footer{margin-top:30px;display:flex;justify-content:flex-end}.sign{text-align:center;width:260px}.warning{margin-top:35px;border:1px solid #aaa;padding:8px;text-align:center;font-size:10px;color:#555}@media print{button{display:none}}
    </style>
</head>
<body>
<button onclick="window.print()">Cetak</button>
<div class="header">
    <h1>PEMERINTAH {{ strtoupper($registration->resident->village?->district?->regency?->type ?? 'KABUPATEN') }} {{ strtoupper($registration->resident->village?->district?->regency?->name ?? '') }}</h1>
    <h1>DESA/KELURAHAN {{ strtoupper($registration->resident->village?->name ?? '') }}</h1>
    <p>{{ $registration->resident->current_address }}</p>
</div>
<div class="title"><h2>SURAT KETERANGAN KEMATIAN</h2><p>Nomor: {{ $registration->registration_number }}</p></div>
<p>Yang bertanda tangan di bawah ini menerangkan bahwa:</p>
@foreach ([
    ['Nama lengkap', $registration->resident->full_name],
    ['NIK', $registration->resident->nik],
    ['Nomor KK', $registration->resident->family_card_number],
    ['Jenis kelamin', $registration->resident->gender === 'MALE' ? 'Laki-laki' : 'Perempuan'],
    ['Tempat, tanggal lahir', $registration->resident->birth_place.', '.$registration->resident->birth_date->translatedFormat('d F Y')],
    ['Alamat', $registration->resident->current_address],
] as [$label, $value])<div class="row"><span>{{ $label }}</span><span>:</span><strong>{{ $value }}</strong></div>@endforeach
<p>Telah meninggal dunia dengan keterangan:</p>
@foreach ([
    ['Hari/tanggal', $registration->death_date->translatedFormat('l, d F Y')],
    ['Waktu', $registration->death_time ? substr($registration->death_time, 0, 5).' WITA' : '-'],
    ['Tempat', $registration->death_place],
    ['Penyebab', $registration->death_cause],
    ['Pelapor', $registration->reporter_name],
] as [$label, $value])<div class="row"><span>{{ $label }}</span><span>:</span><span>{{ $value }}</span></div>@endforeach
<p>Surat keterangan ini dibuat berdasarkan pengajuan yang telah diverifikasi untuk dipergunakan sebagaimana mestinya.</p>
<div class="footer"><div class="sign"><p>{{ $registration->resident->village?->name }}, {{ $registration->reviewed_at->translatedFormat('d F Y') }}</p><p>{{ $registration->approval_required ? 'Kepala Desa/Kelurahan,' : 'Pejabat yang memverifikasi,' }}</p><br><br><br><strong><u>{{ $registration->reviewer?->name }}</u></strong></div></div>
<div class="warning">Dokumen ini adalah Surat Keterangan Kematian dari desa/kelurahan dan bukan Akta Kematian yang diterbitkan Dinas Kependudukan dan Pencatatan Sipil.</div>
</body>
</html>
