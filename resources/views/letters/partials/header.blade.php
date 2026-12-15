@php
    $header = $presentation['header_template'] ?? \App\Support\LetterTemplate::defaults();
    $dual = ($header['logo_layout'] ?? 'single') === 'dual';
    $sideWidth = max($header['logo_size_mm'], $header['right_logo_size_mm'] ?? 19) + 3;
@endphp
@if($presentation['letterhead_image'])
    <div class="uploaded-letterhead"><img src="{{ $presentation['letterhead_image'] }}" style="max-height: {{ $presentation['letterhead_height_mm'] }}mm" alt="Kop surat"></div>
@elseif(!isset($presentation['header_template']))
    <div class="letterhead"><table><tr>
        @if($presentation['logo_image'])<td class="logo"><img src="{{ $presentation['logo_image'] }}" alt="Logo pemerintah"></td>@endif
        <td><h2>PEMERINTAH {{ $presentation['regency'] }}</h2><h2>KECAMATAN {{ $presentation['district'] }}</h2><h1>{{ $presentation['village_type'] }} {{ strtoupper($presentation['village']) }}</h1>
        @if($presentation['office_address'])<p style="text-align:center">{{ $presentation['office_address'] }}</p>@endif
        <p style="text-align:center">{{ collect([$presentation['phone'] ? 'Telepon '.$presentation['phone'] : null, $presentation['email'], $presentation['website']])->filter()->implode(' · ') }}</p></td>
    </tr></table></div>
@else
    <div class="letterhead" style="border-bottom: {{ $header['border_style'] === 'none' ? 'none' : ($header['border_style'] === 'double' ? '3px double #111' : '1px solid #111') }}; text-align: {{ $header['text_alignment'] }}">
        @if($presentation['logo_image'] && ! $dual && $header['logo_position'] === 'top')<div style="text-align: {{ $header['text_alignment'] }}; margin-bottom: 3mm"><img src="{{ $presentation['logo_image'] }}" style="max-width: {{ $header['logo_size_mm'] }}mm; max-height: {{ $header['logo_size_mm'] }}mm; width: auto; height: auto" alt="Logo pemerintah"></div>@endif
        <table><tr>
            @if($dual || ($presentation['logo_image'] && $header['logo_position'] !== 'top'))<td style="width: {{ $dual ? $sideWidth : $header['logo_size_mm'] + 3 }}mm; vertical-align: middle">@if($presentation['logo_image'] && ($dual || $header['logo_position'] === 'left'))<img src="{{ $presentation['logo_image'] }}" style="max-width: {{ $header['logo_size_mm'] }}mm; max-height: {{ $header['logo_size_mm'] }}mm; width: auto; height: auto; display: block" alt="{{ $dual ? 'Logo kiri' : 'Logo pemerintah' }}">@endif</td>@endif
            <td>
                @if($header['show_regency'])<h2 style="text-align: {{ $header['text_alignment'] }}; font-size: {{ $header['subheading_size'] }}pt">PEMERINTAH {{ $presentation['regency'] }}</h2>@endif
                @if($header['show_district'])<h2 style="text-align: {{ $header['text_alignment'] }}; font-size: {{ $header['subheading_size'] }}pt">KECAMATAN {{ $presentation['district'] }}</h2>@endif
                <h1 style="text-align: {{ $header['text_alignment'] }}; font-size: {{ $header['heading_size'] }}pt">{{ $presentation['village_type'] }} {{ strtoupper($presentation['village']) }}</h1>
                @if($header['show_address'] && $presentation['office_address'])<p style="text-align: {{ $header['text_alignment'] }}">{{ $presentation['office_address'] }}</p>@endif
                @if($header['show_contacts'])<p style="text-align: {{ $header['text_alignment'] }}">{{ collect([$presentation['phone'] ? 'Telepon '.$presentation['phone'] : null, $presentation['email'], $presentation['website']])->filter()->implode(' · ') }}</p>@endif
            </td>
            @if($dual || ($presentation['logo_image'] && $header['logo_position'] !== 'top'))<td style="width: {{ $dual ? $sideWidth : $header['logo_size_mm'] + 3 }}mm; vertical-align: middle">@if($dual && ($presentation['right_logo_image'] ?? null))<img src="{{ $presentation['right_logo_image'] }}" style="max-width: {{ $header['right_logo_size_mm'] }}mm; max-height: {{ $header['right_logo_size_mm'] }}mm; width: auto; height: auto; display: block" alt="Logo kanan">@elseif(!$dual && $header['logo_position'] === 'right')<img src="{{ $presentation['logo_image'] }}" style="max-width: {{ $header['logo_size_mm'] }}mm; max-height: {{ $header['logo_size_mm'] }}mm; width: auto; height: auto; display: block" alt="Logo pemerintah">@endif</td>@endif
        </tr></table>
    </div>
@endif
