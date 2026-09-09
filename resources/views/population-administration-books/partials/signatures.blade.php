<table class="signatures">
    <tr>
        <td>
            MENGETAHUI<br>
            <u>KEPALA DESA {{ mb_strtoupper($village->name) }}</u>
            <div class="space"></div>
            <strong><u>{{ mb_strtoupper($head?->official_name ?? '................................') }}</u></strong>
        </td>
        <td>
            {{ $village->name }}, {{ now()->translatedFormat('d F Y') }}<br>
            SEKRETARIS DESA {{ mb_strtoupper($village->name) }}
            <div class="space"></div>
            <strong><u>{{ mb_strtoupper($secretary?->official_name ?? '................................') }}</u></strong>
        </td>
    </tr>
</table>
