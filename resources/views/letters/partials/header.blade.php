@if($presentation['letterhead_image'])
    <div class="uploaded-letterhead"><img src="{{ $presentation['letterhead_image'] }}" style="max-height: {{ $presentation['letterhead_height_mm'] }}mm" alt="Kop surat"></div>
@else
    <div class="letterhead"><table><tr>
        @if($presentation['logo_image'])<td class="logo"><img src="{{ $presentation['logo_image'] }}" alt="Logo pemerintah"></td>@endif
        <td><h2>PEMERINTAH {{ $presentation['regency'] }}</h2><h2>KECAMATAN {{ $presentation['district'] }}</h2><h1>{{ $presentation['village_type'] }} {{ strtoupper($presentation['village']) }}</h1>
        @if($presentation['office_address'])<p style="text-align:center">{{ $presentation['office_address'] }}</p>@endif
        <p style="text-align:center">{{ collect([$presentation['phone'] ? 'Telepon '.$presentation['phone'] : null, $presentation['email'], $presentation['website']])->filter()->implode(' · ') }}</p></td>
    </tr></table></div>
@endif
