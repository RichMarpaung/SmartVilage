<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Surat Keterangan Kematian {{ $registration->resident->full_name }}</title>
    @include('letters.partials.style')
</head>
<body>
@include('letters.partials.header')
<div class="title"><h2>{{ $presentation['content_template']['title'] ?? 'SURAT KETERANGAN KEMATIAN' }}</h2><p>{{ $registration->letter_number ? 'Nomor surat' : 'Nomor registrasi' }}: {{ $registration->letter_number ?: $registration->registration_number }}</p></div>
<p style="white-space:pre-line">{{ $presentation['content_template']['opening'] ?? ('Yang bertanda tangan di bawah ini, '.$presentation['signer_name'].', selaku '.$presentation['signer_position'].' '.$presentation['village'].', menerangkan bahwa:') }}</p>
<table class="details">@foreach ([
    ['Nama lengkap', $registration->resident->full_name],
    ['NIK', $registration->resident->nik],
    ['Nomor KK', $registration->resident->family_card_number],
    ['Jenis kelamin', $registration->resident->gender === 'MALE' ? 'Laki-laki' : 'Perempuan'],
    ['Tempat, tanggal lahir', $registration->resident->birth_place.', '.$registration->resident->birth_date->translatedFormat('d F Y')],
    ['Alamat', $registration->resident->current_address],
] as [$label, $value])<tr><td class="label">{{ $label }}</td><td class="colon">:</td><td><strong>{{ $value }}</strong></td></tr>@endforeach</table>
<p>Telah meninggal dunia dengan keterangan:</p>
<table class="details">@foreach ([
    ['Hari/tanggal', $registration->death_date->translatedFormat('l, d F Y')],
    ['Waktu', $registration->death_time ? substr($registration->death_time, 0, 5).' WITA' : '-'],
    ['Tempat', $registration->death_place],
    ['Penyebab', $registration->death_cause],
    ['Pelapor', $registration->reporter_name],
] as [$label, $value])<tr><td class="label">{{ $label }}</td><td class="colon">:</td><td>{{ $value }}</td></tr>@endforeach</table>
<p style="white-space:pre-line">{{ $presentation['content_template']['closing'] ?? 'Surat keterangan ini dibuat berdasarkan pengajuan yang telah diverifikasi untuk dipergunakan sebagaimana mestinya.' }}</p>
@include('letters.partials.signature')
<div class="notice">Dokumen ini adalah Surat Keterangan Kematian dari desa/kelurahan dan bukan Akta Kematian yang diterbitkan Dinas Kependudukan dan Pencatatan Sipil.</div>
</body>
</html>
