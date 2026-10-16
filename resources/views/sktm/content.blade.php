@php
    $details = $letter->sktm_details;
    $identity = $details['identity_snapshot'];
    $isIssued = in_array($letter->status, ['NUMBERED', 'DISTRIBUTED', 'ARCHIVED'], true);
    if (!$isIssued) { $presentation['signature_image'] = null; }
@endphp
@if(!$isIssued)<p style="text-align:center;font-weight:bold;color:#777">DRAFT — BELUM DITERBITKAN</p>@endif
<div class="title"><h2>{{ $presentation['content_template']['title'] ?? 'SURAT KETERANGAN TIDAK MAMPU' }}</h2><p>Nomor: {{ $isIssued ? $letter->letter_number : 'Belum diterbitkan' }}</p></div>
<p style="white-space:pre-line">{{ $presentation['content_template']['opening'] ?? ('Yang bertanda tangan di bawah ini, '.$presentation['signer_position'].' '.$presentation['village'].', menerangkan bahwa:') }}</p>
<table class="details">
    @foreach([
        'Nama lengkap' => $identity['full_name'],
        'NIK' => $identity['nik'],
        'Nomor Kartu Keluarga' => $identity['family_card_number'] ?: '—',
        'Tempat / tanggal lahir' => ($identity['birth_place'] ?: '—').', '.$identity['birth_date'],
        'Jenis kelamin' => match($identity['gender']) { 'MALE' => 'Laki-laki', 'FEMALE' => 'Perempuan', default => '—' },
        'Pekerjaan' => $identity['occupation'] ?: '—',
        'Alamat' => $identity['current_address'],
    ] as $label => $value)
        <tr><td class="label">{{ $label }}</td><td class="colon">:</td><td>{{ $value }}</td></tr>
    @endforeach
</table>
<p>Berdasarkan {{ $details['supporting_reference'] }}, yang bersangkutan merupakan penduduk {{ $presentation['village_type'] === 'KELURAHAN' ? 'Kelurahan' : 'Desa' }} {{ $presentation['village'] }} dengan kondisi ekonomi tidak mampu.</p>
<p>Keterangan kondisi ekonomi: {{ $details['economic_condition'] }}</p>
<p>Surat keterangan ini digunakan untuk keperluan: <strong>{{ $details['purpose'] }}</strong>.</p>
<p style="white-space:pre-line">{{ $presentation['content_template']['closing'] ?? 'Demikian surat keterangan ini dibuat untuk dipergunakan sebagaimana mestinya.' }}</p>
@include('letters.partials.signature')
