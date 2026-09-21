<!doctype html>
<html lang="id"><head><meta charset="utf-8"><title>{{ $letter->subject }}</title>@include('letters.partials.style')</head><body>
@include('letters.partials.header')
@if($letter->letter_type === 'SKTM')
@include('sktm.content')
@else
<table class="details"><tr><td style="width:15%">Nomor</td><td class="colon">:</td><td>{{ $letter->letter_number ?: 'Belum diterbitkan' }}</td></tr><tr><td>Perihal</td><td>:</td><td>{{ $letter->subject }}</td></tr></table>
<p>Kepada Yth.<br><strong>{{ $letter->recipient_name }}</strong><br>{{ $letter->recipient_institution }}<br>di Tempat</p>
<div style="white-space:pre-line;text-align:justify">{{ $letter->body }}</div>
@include('letters.partials.signature')
@endif
</body></html>
