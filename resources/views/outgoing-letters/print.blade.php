<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $letter->subject }}</title>
    @include('letters.partials.style')
</head>
<body>
@include('letters.partials.header')

@if($letter->letter_type === 'SKTM')
    @include('sktm.content')
@elseif($letter->resident)
    @php
        $resident = $letter->resident;
        $isIssued = in_array($letter->status, ['NUMBERED', 'DISTRIBUTED', 'ARCHIVED'], true);
        $catalog = \App\Support\PublicServiceCatalog::find($letter->letter_type);
        $categoryKey = $catalog['category_key'] ?? 'keterangan';
        $title = $presentation['content_template']['title'] ?? ($catalog['title'] ?? match($letter->letter_type) {
            'DOMICILE' => 'SURAT KETERANGAN DOMISILI',
            'KTP_REQUEST' => 'SURAT PENGANTAR KTP-el',
            'KK_REQUEST' => 'SURAT PENGANTAR KARTU KELUARGA',
            'BUSINESS' => 'SURAT KETERANGAN USAHA',
            'HEIR' => 'SURAT KETERANGAN AHLI WARIS',
            'MARRIAGE_INTRO' => 'SURAT PENGANTAR NIKAH (MODEL N1-N4)',
            default => $letter->subject,
        });
        $sktmDetails = $letter->sktm_details ?? [];
        $extraFieldItems = is_array($sktmDetails['extra_fields'] ?? null) ? $sktmDetails['extra_fields'] : [];
    @endphp

    @if(!$isIssued)
        <p style="text-align:center;font-weight:bold;color:#78716c;margin-bottom:8px;font-size:10pt;">DRAFT — BELUM DITERBITKAN</p>
    @endif

    {{-- JUDUL SURAT RESMI & NOMOR REGISTER --}}
    <div class="title">
        <h2>{{ $title }}</h2>
        <p>Nomor: {{ $isIssued ? $letter->letter_number : 'Belum diterbitkan' }}</p>
    </div>

    @if($categoryKey === 'pengantar')
        {{-- FORMAT 2: SURAT PENGANTAR --}}
        <table class="details" style="margin-bottom:12px;">
            <tr><td style="width:14%">Kepada Yth.</td><td class="colon">:</td><td><strong>{{ $letter->recipient_institution ?: ($sktmDetails['institution_target'] ?? 'Instansi / Pihak Terkait') }}</strong></td></tr>
            <tr><td></td><td></td><td>di – Tempat</td></tr>
        </table>
        <p>Dengan hormat,</p>
        <p style="white-space:pre-line">{{ $catalog['opening'] ?? ('Yang bertanda tangan di bawah ini, '.$presentation['signer_position'].' '.$presentation['village'].', memberikan pengantar kepada warga dengan identitas:') }}</p>

        <div class="section">Identitas Warga:</div>
        <table class="details">
            <tr><td class="label">Nama Lengkap</td><td class="colon">:</td><td><strong>{{ $resident->name }}</strong></td></tr>
            <tr><td class="label">NIK</td><td class="colon">:</td><td>{{ $resident->nik }}</td></tr>
            <tr><td class="label">Nomor Kartu Keluarga</td><td class="colon">:</td><td>{{ $resident->familyCard?->number ?? $resident->family_card_number ?? '—' }}</td></tr>
            <tr><td class="label">Tempat / Tgl Lahir</td><td class="colon">:</td><td>{{ $resident->birth_place ?? '—' }}, {{ $resident->birth_date?->format('d/m/Y') ?? '—' }}</td></tr>
            <tr><td class="label">Jenis Kelamin</td><td class="colon">:</td><td>{{ $resident->gender === 'MALE' || $resident->gender === 'L' ? 'Laki-laki' : 'Perempuan' }}</td></tr>
            <tr><td class="label">Agama</td><td class="colon">:</td><td>{{ $resident->religion ?? '—' }}</td></tr>
            <tr><td class="label">Pekerjaan</td><td class="colon">:</td><td>{{ $resident->occupation ?? '—' }}</td></tr>
            <tr><td class="label">Alamat Sesuai KTP/KK</td><td class="colon">:</td><td>{{ $resident->address ?? $resident->familyCard?->address ?? $resident->current_address ?? '—' }}</td></tr>
        </table>

        @if(!empty($extraFieldItems))
            <div class="section">Rincian Pengantar:</div>
            <table class="details">
                @foreach($extraFieldItems as $item)
                    <tr><td class="label">{{ $item['label'] ?? '-' }}</td><td class="colon">:</td><td>{{ $item['value'] ?? '—' }}</td></tr>
                @endforeach
            </table>
        @endif

        @if($letter->body)
            <div style="white-space:pre-line;text-align:justify;margin:6px 0;">{{ $letter->body }}</div>
        @endif

        <p style="white-space:pre-line">{{ $catalog['closing'] ?? 'Demikian surat pengantar ini diberikan untuk dipergunakan sebagaimana mestinya. Atas perhatian dan pelayanannya diucapkan terima kasih.' }}</p>

        @include('letters.partials.signature')

    @elseif($categoryKey === 'pernyataan')
        {{-- FORMAT 3: SURAT PERNYATAAN --}}
        <p style="white-space:pre-line">{{ $catalog['opening'] ?? 'Saya yang bertanda tangan di bawah ini:' }}</p>

        <div class="section">I. Identitas Pembuat Pernyataan:</div>
        <table class="details">
            <tr><td class="label">Nama Lengkap</td><td class="colon">:</td><td><strong>{{ $resident->name }}</strong></td></tr>
            <tr><td class="label">NIK</td><td class="colon">:</td><td>{{ $resident->nik }}</td></tr>
            <tr><td class="label">Tempat / Tgl Lahir</td><td class="colon">:</td><td>{{ $resident->birth_place ?? '—' }}, {{ $resident->birth_date?->format('d/m/Y') ?? '—' }}</td></tr>
            <tr><td class="label">Jenis Kelamin</td><td class="colon">:</td><td>{{ $resident->gender === 'MALE' || $resident->gender === 'L' ? 'Laki-laki' : 'Perempuan' }}</td></tr>
            <tr><td class="label">Pekerjaan</td><td class="colon">:</td><td>{{ $resident->occupation ?? '—' }}</td></tr>
            <tr><td class="label">Alamat Sesuai KTP/KK</td><td class="colon">:</td><td>{{ $resident->address ?? $resident->familyCard?->address ?? $resident->current_address ?? '—' }}</td></tr>
        </table>

        <div class="section">II. Isi Pernyataan:</div>
        @if(!empty($extraFieldItems))
            <div class="section">Rincian Pengantar:</div>
            <table class="details">
                @foreach($extraFieldItems as $item)
                    <tr><td class="label">{{ $item['label'] ?? '-' }}</td><td class="colon">:</td><td>{{ $item['value'] ?? '—' }}</td></tr>
                @endforeach
            </table>
        @endif

        @if($letter->body)
            <div style="white-space:pre-line;text-align:justify;margin:6px 0;">{{ $letter->body }}</div>
        @endif

        <p style="white-space:pre-line">{{ $catalog['closing'] ?? 'Demikian surat pernyataan ini saya buat dengan sebenar-benarnya dalam keadaan sadar dan tanpa paksaan dari pihak mana pun, untuk dipergunakan sebagaimana mestinya.' }}</p>

        {{-- TANDA TANGAN DUAL (Kiri: Mengetahui Kades, Kanan: Pembuat Pernyataan) --}}
        <table class="signature-dual">
            <tr>
                <td>
                    <p>Mengetahui,</p>
                    <p>{{ $presentation['signer_position'] }} {{ $presentation['village'] }},</p>
                    @if(!empty($presentation['signature_image']))
                        <div style="margin: 3mm auto; width: 75mm; text-align: center;">
                            <img src="{{ $presentation['signature_image'] }}" style="width: {{ $presentation['signature_size_mm'] }}mm; max-height: {{ $presentation['signature_size_mm'] }}mm" alt="QR Verifikasi / TTE">
                            <div style="font-size: 6.5pt; color: #78716c; margin-top: 1mm;">Scan untuk verifikasi resmi</div>
                        </div>
                    @else
                        <div class="signature-space"></div>
                    @endif
                    <p><strong><u>{{ $presentation['signer_name'] }}</u></strong></p>
                    @if($presentation['signer_identifier'])<p>{{ $presentation['signer_identifier'] }}</p>@endif
                </td>
                <td>
                    <p>{{ $presentation['village'] }}{{ $presentation['date'] ? ', '.$presentation['date'] : '' }}</p>
                    <p>Yang Membuat Pernyataan,</p>
                    <div style="height: 25mm; display:flex; align-items:flex-end; justify-content:center; text-align:center;">
                        <span style="font-size:8pt;color:#999;border:1px dashed #ccc;padding:2px 8px;display:inline-block;margin-top:10mm;">Materai Rp10.000</span>
                    </div>
                    <p style="margin-top:5mm;"><strong><u>{{ $resident->name }}</u></strong></p>
                </td>
            </tr>
        </table>

    @elseif($categoryKey === 'kuasa')
        {{-- FORMAT 4: SURAT KUASA --}}
        <p style="white-space:pre-line">{{ $catalog['opening'] ?? 'Saya yang bertanda tangan di bawah ini:' }}</p>

        <div class="section">I. Identitas Pemberi Kuasa:</div>
        <table class="details">
            <tr><td class="label">Nama Lengkap</td><td class="colon">:</td><td><strong>{{ $resident->name }}</strong></td></tr>
            <tr><td class="label">NIK</td><td class="colon">:</td><td>{{ $resident->nik }}</td></tr>
            <tr><td class="label">Alamat Sesuai KTP/KK</td><td class="colon">:</td><td>{{ $resident->address ?? $resident->familyCard?->address ?? $resident->current_address ?? '—' }}</td></tr>
        </table>

        @if(!empty($sktmDetails['attorney_name']))
            <div class="section">II. Identitas Penerima Kuasa:</div>
            <table class="details">
                <tr><td class="label">Nama Lengkap</td><td class="colon">:</td><td><strong>{{ $sktmDetails['attorney_name'] }}</strong></td></tr>
                <tr><td class="label">NIK / Identitas</td><td class="colon">:</td><td>{{ $sktmDetails['attorney_nik'] ?? '—' }}</td></tr>
            </table>
        @endif

        <div class="section">III. Objek dan Kewenangan Kuasa:</div>
        @if(!empty($extraFieldItems))
            <div class="section">Rincian Pengantar:</div>
            <table class="details">
                @foreach($extraFieldItems as $item)
                    <tr><td class="label">{{ $item['label'] ?? '-' }}</td><td class="colon">:</td><td>{{ $item['value'] ?? '—' }}</td></tr>
                @endforeach
            </table>
        @endif

        @if($letter->body)
            <div style="white-space:pre-line;text-align:justify;margin:6px 0;">{{ $letter->body }}</div>
        @endif

        <p style="white-space:pre-line">{{ $catalog['closing'] ?? 'Demikian surat kuasa ini dibuat dengan sebenarnya dalam keadaan sadar dan tanpa paksaan dari pihak mana pun untuk dapat dipergunakan sebagaimana mestinya.' }}</p>

        {{-- TANDA TANGAN SURAT KUASA --}}
        <table class="signature-dual">
            <tr>
                <td>
                    <p>Penerima Kuasa,</p>
                    <div class="signature-space"></div>
                    <p><strong><u>{{ $sktmDetails['attorney_name'] ?? '(Nama Penerima Kuasa)' }}</u></strong></p>
                </td>
                <td>
                    <p>{{ $presentation['village'] }}{{ $presentation['date'] ? ', '.$presentation['date'] : '' }}</p>
                    <p>Pemberi Kuasa,</p>
                    <div style="height: 25mm; display:flex; align-items:flex-end; justify-content:center; text-align:center;">
                        <span style="font-size:8pt;color:#999;border:1px dashed #ccc;padding:2px 8px;display:inline-block;margin-top:10mm;">Materai Rp10.000</span>
                    </div>
                    <p style="margin-top:5mm;"><strong><u>{{ $resident->name }}</u></strong></p>
                </td>
            </tr>
            <tr>
                <td colspan="2" style="padding-top:15px;text-align:center;">
                    <p>Mengetahui,</p>
                    <p>{{ $presentation['signer_position'] }} {{ $presentation['village'] }},</p>
                    @if(!empty($presentation['signature_image']))
                        <div style="margin: 3mm auto; width: 75mm; text-align: center;">
                            <img src="{{ $presentation['signature_image'] }}" style="width: {{ $presentation['signature_size_mm'] }}mm; max-height: {{ $presentation['signature_size_mm'] }}mm" alt="QR Verifikasi / TTE">
                            <div style="font-size: 6.5pt; color: #78716c; margin-top: 1mm;">Scan untuk verifikasi resmi</div>
                        </div>
                    @else
                        <div class="signature-space"></div>
                    @endif
                    <p><strong><u>{{ $presentation['signer_name'] }}</u></strong></p>
                    @if($presentation['signer_identifier'])<p>{{ $presentation['signer_identifier'] }}</p>@endif
                </td>
            </tr>
        </table>

    @elseif($categoryKey === 'perjanjian')
        {{-- FORMAT 5: SURAT PERJANJIAN & KESEPAKATAN --}}
        <p style="white-space:pre-line">{{ $catalog['opening'] ?? 'Pada hari ini, para pihak yang bertanda tangan di bawah ini sepakat mengadakan perjanjian sebagai berikut:' }}</p>

        <div class="section">I. Identitas Pihak Pertama:</div>
        <table class="details">
            <tr><td class="label">Nama Lengkap</td><td class="colon">:</td><td><strong>{{ $resident->name }}</strong></td></tr>
            <tr><td class="label">NIK</td><td class="colon">:</td><td>{{ $resident->nik }}</td></tr>
            <tr><td class="label">Pekerjaan</td><td class="colon">:</td><td>{{ $resident->occupation ?? '—' }}</td></tr>
            <tr><td class="label">Alamat Sesuai KTP/KK</td><td class="colon">:</td><td>{{ $resident->address ?? $resident->familyCard?->address ?? $resident->current_address ?? '—' }}</td></tr>
        </table>

        @if(!empty($extraFieldItems))
            <div class="section">II. Pihak Kedua &amp; Rincian Kesepakatan:</div>
            <table class="details">
                @foreach($extraFieldItems as $item)
                    <tr><td class="label">{{ $item['label'] ?? '-' }}</td><td class="colon">:</td><td>{{ $item['value'] ?? '—' }}</td></tr>
                @endforeach
            </table>
        @endif

        @if($letter->body)
            <div class="section">{{ !empty($extraFieldItems) ? 'III.' : 'II.' }} Isi Perjanjian:</div>
            <div style="white-space:pre-line;text-align:justify;margin:6px 0;">{{ $letter->body }}</div>
        @endif

        <p style="white-space:pre-line">{{ $catalog['closing'] ?? 'Demikian surat perjanjian/kesepakatan ini dibuat dengan penuh kesadaran dan tanpa paksaan dari pihak mana pun untuk dipatuhi oleh kedua belah pihak.' }}</p>

        @php
            $secondPartyName = collect($extraFieldItems)->first(fn ($item) => str_contains(strtolower($item['key'] ?? ''), 'second_party') || str_contains(strtolower($item['label'] ?? ''), 'pihak kedua'))['value'] ?? '(Nama Pihak Kedua)';
        @endphp
        <table class="signature-dual">
            <tr>
                <td>
                    <p>Pihak Kedua,</p>
                    <div class="signature-space"></div>
                    <p><strong><u>{{ $secondPartyName }}</u></strong></p>
                </td>
                <td>
                    <p>{{ $presentation['village'] }}{{ $presentation['date'] ? ', '.$presentation['date'] : '' }}</p>
                    <p>Pihak Pertama,</p>
                    <div style="height: 25mm; display:flex; align-items:flex-end; justify-content:center; text-align:center;">
                        <span style="font-size:8pt;color:#999;border:1px dashed #ccc;padding:2px 8px;display:inline-block;margin-top:10mm;">Materai Rp10.000</span>
                    </div>
                    <p style="margin-top:5mm;"><strong><u>{{ $resident->name }}</u></strong></p>
                </td>
            </tr>
            <tr>
                <td colspan="2" style="padding-top:15px;text-align:center;">
                    <p>Mengetahui,</p>
                    <p>{{ $presentation['signer_position'] }} {{ $presentation['village'] }},</p>
                    @if(!empty($presentation['signature_image']))
                        <div style="margin: 3mm auto; width: 75mm; text-align: center;">
                            <img src="{{ $presentation['signature_image'] }}" style="width: {{ $presentation['signature_size_mm'] }}mm; max-height: {{ $presentation['signature_size_mm'] }}mm" alt="QR Verifikasi / TTE">
                            <div style="font-size: 6.5pt; color: #78716c; margin-top: 1mm;">Scan untuk verifikasi resmi</div>
                        </div>
                    @else
                        <div class="signature-space"></div>
                    @endif
                    <p><strong><u>{{ $presentation['signer_name'] }}</u></strong></p>
                    @if($presentation['signer_identifier'])<p>{{ $presentation['signer_identifier'] }}</p>@endif
                </td>
            </tr>
        </table>

    @else
        {{-- FORMAT 1: SURAT KETERANGAN UMUM, NIKAH, REKOMENDASI & IZIN --}}
        <p style="white-space:pre-line">{{ $presentation['content_template']['opening'] ?? ($catalog['opening'] ?? ('Yang bertanda tangan di bawah ini, '.$presentation['signer_position'].' '.$presentation['village'].', Kecamatan '.$presentation['district'].', Kabupaten '.$presentation['regency'].', menerangkan bahwa:')) }}</p>

        <div class="section">1. Identitas Penduduk:</div>
        <table class="details">
            <tr><td class="label">Nama Lengkap</td><td class="colon">:</td><td><strong>{{ $resident->name }}</strong></td></tr>
            <tr><td class="label">NIK</td><td class="colon">:</td><td>{{ $resident->nik }}</td></tr>
            <tr><td class="label">Nomor Kartu Keluarga</td><td class="colon">:</td><td>{{ $resident->familyCard?->number ?? $resident->family_card_number ?? '—' }}</td></tr>
            <tr><td class="label">Tempat / Tgl Lahir</td><td class="colon">:</td><td>{{ $resident->birth_place ?? '—' }}, {{ $resident->birth_date?->format('d/m/Y') ?? '—' }}</td></tr>
            <tr><td class="label">Jenis Kelamin</td><td class="colon">:</td><td>{{ $resident->gender === 'MALE' || $resident->gender === 'L' ? 'Laki-laki' : 'Perempuan' }}</td></tr>
            <tr><td class="label">Agama</td><td class="colon">:</td><td>{{ $resident->religion ?? '—' }}</td></tr>
            <tr><td class="label">Status Perkawinan</td><td class="colon">:</td><td>{{ $resident->marital_status ?? '—' }}</td></tr>
            <tr><td class="label">Pekerjaan</td><td class="colon">:</td><td>{{ $resident->occupation ?? '—' }}</td></tr>
            <tr><td class="label">Alamat Sesuai KTP/KK</td><td class="colon">:</td><td>{{ $resident->address ?? $resident->familyCard?->address ?? $resident->current_address ?? '—' }}</td></tr>
        </table>

        @if(!empty($extraFieldItems))
            <div class="section">2. Rincian Keterangan / Objek:</div>
            <table class="details">
                @foreach($extraFieldItems as $item)
                    <tr><td class="label">{{ $item['label'] ?? '-' }}</td><td class="colon">:</td><td>{{ $item['value'] ?? '—' }}</td></tr>
                @endforeach
            </table>
        @endif

        @if($letter->body)
            <div class="section">{{ !empty($extraFieldItems) ? '3.' : '2.' }} Keterangan:</div>
            <div style="white-space:pre-line;text-align:justify;margin:6px 0;">{{ $letter->body }}</div>
        @endif

        <p style="white-space:pre-line">{{ $presentation['content_template']['closing'] ?? ($catalog['closing'] ?? 'Demikian surat keterangan ini dibuat dengan sebenarnya untuk dapat dipergunakan sebagaimana mestinya.') }}</p>

        @include('letters.partials.signature')
    @endif

@else
    {{-- SURAT DINAS BIASA --}}
    <table class="details">
        <tr><td style="width:15%">Nomor</td><td class="colon">:</td><td>{{ $letter->letter_number ?: 'Belum diterbitkan' }}</td></tr>
        <tr><td>Perihal</td><td>:</td><td>{{ $letter->subject }}</td></tr>
    </table>
    <p>Kepada Yth.<br><strong>{{ $letter->recipient_name }}</strong><br>{{ $letter->recipient_institution }}<br>di Tempat</p>
    <div style="white-space:pre-line;text-align:justify">{{ $letter->body }}</div>
    @include('letters.partials.signature')
@endif

</body>
</html>
