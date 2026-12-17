@php
    $bookVillage = $village ?? null;
    $bookProfile = $bookVillage
        ? \App\Models\VillageProfileVersion::query()
            ->where('village_id', $bookVillage->id)
            ->where('is_current', true)
            ->orderByDesc('version')
            ->first()
        : null;
    $bookLogoUri = $bookProfile?->logo_path
        ? (\App\Support\VillageLetterPresentation::image($bookProfile->logo_path, 'public')
            ?: \App\Support\VillageLetterPresentation::image($bookProfile->logo_path, 'local'))
        : null;
    if (! $bookLogoUri && is_file(public_path('images/logo_mateng.png'))) {
        $bookLogoUri = 'data:image/png;base64,'.base64_encode((string) file_get_contents(public_path('images/logo_mateng.png')));
    }
    $regencyName = mb_strtoupper(($bookVillage?->district?->regency?->type ?: 'Kabupaten').' '.($bookVillage?->district?->regency?->name ?? 'MAMUJU TENGAH'));
    $districtName = mb_strtoupper($bookVillage?->district?->name ?? '—');
    $villageType = mb_strtoupper($bookVillage?->type ?: 'DESA');
    $villageName = mb_strtoupper($bookVillage?->name ?? '—');
    $contactLine = collect([$bookProfile?->phone ? 'Telp. '.$bookProfile->phone : null, $bookProfile?->email])->filter()->implode(' • ');
@endphp
<style>
    .sv-kop-table { width: 100%; border-collapse: collapse; border-bottom: 3px double #111; margin-bottom: 10px; table-layout: auto; }
    .sv-kop-table td { border: 0 !important; padding: 0 4px 6px !important; vertical-align: middle !important; min-height: 0 !important; }
    .sv-kop-logo { width: 64px; text-align: center; }
    .sv-kop-logo img { width: 52px; height: auto; max-height: 54px; }
    .sv-kop-text { text-align: center; line-height: 1.3; {{ $bookLogoUri ? 'padding-right: 64px !important;' : '' }} }
    .sv-kop-regency { font-size: 10.5px; font-weight: bold; letter-spacing: 0.4px; }
    .sv-kop-district { font-size: 10px; font-weight: bold; }
    .sv-kop-village { font-size: 12.5px; font-weight: bold; letter-spacing: 0.5px; margin-top: 1px; }
    .sv-kop-address { font-size: 8px; color: #333; margin-top: 2px; }
</style>
<table class="sv-kop-table">
    <tr>
        @if($bookLogoUri)
            <td class="sv-kop-logo">
                <img src="{{ $bookLogoUri }}" alt="Logo Desa">
            </td>
        @endif
        <td class="sv-kop-text">
            <div class="sv-kop-regency">PEMERINTAH {{ $regencyName }}</div>
            <div class="sv-kop-district">KECAMATAN {{ $districtName }}</div>
            <div class="sv-kop-village">PEMERINTAH {{ $villageType }} {{ $villageName }}</div>
            @if($bookProfile?->office_address || $contactLine !== '')
                <div class="sv-kop-address">
                    {{ $bookProfile?->office_address }}@if($bookProfile?->office_address && $contactLine !== '') — @endif{{ $contactLine }}
                </div>
            @endif
        </td>
    </tr>
</table>
