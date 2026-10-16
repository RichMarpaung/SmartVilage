<!doctype html><html lang="id"><head><meta charset="utf-8"><title>Pratinjau Template Surat</title>@include('letters.partials.style')<style>body { padding: 20px; } .sample { color: #666; } </style></head><body>
@include('letters.partials.header')
<div class="title"><h2>{{ $presentation['content_template']['title'] }}</h2><p>Nomor: mengikuti pengaturan nomor surat</p></div>
<p style="white-space:pre-line">{{ $presentation['content_template']['opening'] }}</p>
<table class="details sample"><tr><td class="label">Nama / subjek</td><td class="colon">:</td><td>Otomatis dari data pengajuan</td></tr><tr><td class="label">Identitas dan keterangan</td><td class="colon">:</td><td>Mengikuti jenis layanan yang dipilih</td></tr></table>
<p style="white-space:pre-line">{{ $presentation['content_template']['closing'] }}</p>
@include('letters.partials.signature')
<p class="notice">Pratinjau tata letak. Data penduduk, nomor surat, dan penandatangan sebenarnya diisi saat penerbitan.</p>
</body></html>
