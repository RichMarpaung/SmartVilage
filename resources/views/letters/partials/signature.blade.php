<div class="signature-wrap" style="text-align: {{ $presentation['signature_alignment'] }}"><div class="signature">
    <p>{{ $presentation['village'] }}{{ $presentation['date'] ? ', '.$presentation['date'] : '' }}</p>
    <p>{{ $presentation['signer_position'] }},</p>
    @if(!empty($presentation['signature_image']))
        <div style="margin: 3mm 0">
            <img src="{{ $presentation['signature_image'] }}" style="width: {{ $presentation['signature_size_mm'] }}mm; max-height: {{ $presentation['signature_size_mm'] }}mm" alt="QR Verifikasi / TTE">
            <div style="font-size: 6.5pt; color: #78716c; margin-top: 1mm;">Scan untuk verifikasi resmi</div>
        </div>
    @else
        <div class="signature-space"></div>
    @endif
    <p><strong><u>{{ $presentation['signer_name'] }}</u></strong></p>
    @if($presentation['signer_identifier'])<p>{{ $presentation['signer_identifier'] }}</p>@endif
</div></div>
