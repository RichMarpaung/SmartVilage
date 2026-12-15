<?php

namespace App\Support;

use App\Models\Village;
use App\Models\VillageLetterSetting;
use App\Models\VillageProfileVersion;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class LetterTemplate
{
    public const TYPES = [
        'birth' => 'Surat Kelahiran',
        'death' => 'Surat Kematian',
        'movement' => 'Surat Pindah Datang/Keluar',
        'sktm' => 'Surat Keterangan Tidak Mampu (SKTM)',
        'domicile' => 'Surat Keterangan Domisili',
        'ktp_request' => 'Surat Pengantar KTP',
        'kk_request' => 'Surat Pengantar KK',
        'business' => 'Surat Keterangan Usaha',
        'income' => 'Surat Keterangan Penghasilan',
        'unmarried' => 'Surat Keterangan Belum Menikah',
        'death_cert' => 'Surat Keterangan Kematian',
        'heir' => 'Surat Keterangan Ahli Waris',
        'loss' => 'Surat Keterangan Kehilangan',
        'land' => 'Surat Keterangan Tanah',
        'skck' => 'Surat Pengantar SKCK',
        'movement_req' => 'Surat Keterangan Pindah Domisili',
        'marriage_intro' => 'Surat Pengantar Nikah',
        'stmt_domicile' => 'Surat Pernyataan Domisili',
        'stmt_unmarried' => 'Surat Pernyataan Belum Menikah',
        'stmt_poor' => 'Surat Pernyataan Tidak Mampu',
        'stmt_heir' => 'Surat Pernyataan Ahli Waris',
        'stmt_responsible' => 'Surat Pernyataan Tanggung Jawab',
        'stmt_commitment' => 'Surat Pernyataan Kesanggupan',
        'power_att_land' => 'Surat Kuasa Jual Tanah',
        'power_att_heir' => 'Surat Kuasa Ahli Waris',
        'power_att_docs' => 'Surat Kuasa Pengambilan Dokumen',
    ];

    public const TOKENS = ['{desa}', '{jenis_desa}', '{kecamatan}', '{kabupaten}', '{penandatangan}', '{jabatan}', '{tanggal}', '{arah_pindah}'];

    /**
     * @return array<string, string>
     */
    public static function types(): array
    {
        $types = self::TYPES;

        foreach (PublicServiceCatalog::all() as $code => $item) {
            $types[strtolower($code)] = $item['name'];
        }

        return $types;
    }

    public static function defaults(): array
    {
        return ['logo_layout' => 'single', 'right_logo_source' => 'none', 'right_logo_size_mm' => 19,
            'logo_source' => 'profile', 'logo_position' => 'left', 'logo_size_mm' => 19,
            'show_regency' => true, 'show_district' => true, 'show_address' => true, 'show_contacts' => true,
            'text_alignment' => 'center', 'border_style' => 'double', 'font_family' => 'serif',
            'heading_size' => 17, 'subheading_size' => 14, 'body_size' => 11,
            'margin_top' => 18, 'margin_bottom' => 18, 'margin_left' => 20, 'margin_right' => 20];
    }

    public static function validateHeader(array $input): array
    {
        $input = array_replace(['logo_layout' => 'single', 'right_logo_source' => 'none', 'right_logo_size_mm' => 19], $input);
        $rules = [
            'logo_layout' => ['required', Rule::in(['single', 'dual'])],
            'right_logo_source' => ['required', Rule::in(['profile', 'province', 'regency', 'custom', 'none'])], 'right_logo_size_mm' => ['required', 'integer', 'between:12,35'],
            'logo_source' => ['required', Rule::in(['profile', 'province', 'regency', 'custom', 'none'])], 'logo_position' => ['required', Rule::in(['left', 'right', 'top'])],
            'logo_size_mm' => ['required', 'integer', 'between:12,35'], 'text_alignment' => ['required', Rule::in(['center', 'left'])],
            'border_style' => ['required', Rule::in(['double', 'solid', 'none'])], 'font_family' => ['required', Rule::in(['serif', 'sans'])],
            'heading_size' => ['required', 'integer', 'between:14,24'], 'subheading_size' => ['required', 'integer', 'between:10,20'], 'body_size' => ['required', 'integer', 'between:9,14'],
        ];
        foreach (['show_regency', 'show_district', 'show_address', 'show_contacts'] as $key) {
            $rules[$key] = ['required', 'boolean'];
        }
        foreach (['margin_top', 'margin_bottom', 'margin_left', 'margin_right'] as $key) {
            $rules[$key] = ['required', 'integer', 'between:10,35'];
        }

        return validator($input, $rules)->validate();
    }

    public static function contentDefaults(string $type): array
    {
        $code = strtoupper($type);
        if ($catalog = PublicServiceCatalog::find($code)) {
            return [
                'title' => $catalog['title'],
                'opening' => $catalog['opening'] ?? 'Yang bertanda tangan di bawah ini, {penandatangan}, selaku {jabatan} {desa}, menerangkan bahwa:',
                'closing' => $catalog['closing'],
            ];
        }

        return [
            'title' => match ($type) {
                'sktm' => 'SURAT KETERANGAN TIDAK MAMPU',
                'birth' => 'SURAT KETERANGAN KELAHIRAN',
                'death' => 'SURAT KETERANGAN KEMATIAN',
                'domicile' => 'SURAT KETERANGAN DOMISILI',
                'ktp_request' => 'SURAT PENGANTAR KTP-el',
                'kk_request' => 'SURAT PENGANTAR KARTU KELUARGA',
                'business' => 'SURAT KETERANGAN USAHA',
                'heir' => 'SURAT KETERANGAN AHLI WARIS',
                'marriage_intro' => 'SURAT PENGANTAR NIKAH (MODEL N1-N4)',
                default => 'SURAT KETERANGAN {arah_pindah}',
            },
            'opening' => match ($type) {
                'sktm' => 'Yang bertanda tangan di bawah ini, {jabatan} {desa}, menerangkan bahwa:',
                'birth' => 'Yang bertanda tangan di bawah ini, {penandatangan}, selaku {jabatan} {desa}, menerangkan bahwa telah lahir seorang anak dengan data sebagai berikut:',
                'death' => 'Yang bertanda tangan di bawah ini, {penandatangan}, selaku {jabatan} {desa}, menerangkan bahwa telah meninggal dunia penduduk berikut:',
                'domicile' => 'Yang bertanda tangan di bawah ini, {penandatangan}, selaku {jabatan} {desa}, menerangkan dengan sebenarnya bahwa penduduk berikut berdomisili sah di wilayah kami:',
                'ktp_request' => 'Yang bertanda tangan di bawah ini, {penandatangan}, selaku {jabatan} {desa}, memberikan pengantar permohonan penerbitan/perekaman KTP-el kepada penduduk berikut:',
                'kk_request' => 'Yang bertanda tangan di bawah ini, {penandatangan}, selaku {jabatan} {desa}, memberikan pengantar permohonan penerbitan/perubahan Kartu Keluarga kepada:',
                'business' => 'Yang bertanda tangan di bawah ini, {penandatangan}, selaku {jabatan} {desa}, menerangkan bahwa yang bersangkutan benar memiliki usaha aktif di wilayah kami:',
                'heir' => 'Yang bertanda tangan di bawah ini, {penandatangan}, selaku {jabatan} {desa}, menerangkan susunan ahli waris yang sah sebagai berikut:',
                'marriage_intro' => 'Yang bertanda tangan di bawah ini, {penandatangan}, selaku {jabatan} {desa}, memberikan pengantar permohonan pernikahan bagi penduduk berikut:',
                default => 'Yang bertanda tangan di bawah ini, {penandatangan}, selaku {jabatan} {desa}, menerangkan bahwa:',
            },
            'closing' => match ($type) {
                'sktm' => 'Demikian surat keterangan ini dibuat untuk dipergunakan sebagaimana mestinya.',
                'domicile' => 'Demikian surat keterangan domisili ini dibuat berdasarkan data kependudukan desa yang sah untuk dipergunakan sebagaimana mestinya.',
                'ktp_request' => 'Demikian surat pengantar ini diberikan untuk melengkapi berkas permohonan KTP-el di Dinas Kependudukan dan Pencatatan Sipil / Kecamatan.',
                'kk_request' => 'Demikian surat pengantar ini diberikan untuk melengkapi berkas permohonan Kartu Keluarga sesuai ketentuan yang berlaku.',
                'business' => 'Demikian surat keterangan usaha ini diberikan kepada yang bersangkutan untuk dapat dipergunakan sesuai kebutuhan administrasi atau perbankan.',
                'heir' => 'Demikian surat keterangan ahli waris ini dibuat dengan sebenar-benarnya dan penuh tanggung jawab untuk dipergunakan sebagaimana mestinya.',
                'marriage_intro' => 'Demikian surat pengantar nikah ini dibuat dengan sesungguhnya untuk dapat diproses lebih lanjut pada Kantor Urusan Agama (KUA) / Kantor Catatan Sipil.',
                default => 'Surat keterangan ini dibuat berdasarkan pengajuan yang telah diverifikasi untuk dipergunakan sebagaimana mestinya.',
            },
        ];
    }

    public static function validateContent(array $input): array
    {
        $data = validator($input, ['title' => ['required', 'string', 'max:160'], 'opening' => ['required', 'string', 'max:1500'], 'closing' => ['required', 'string', 'max:1500']])->validate();
        foreach ($data as $key => $text) {
            $remaining = str_replace(self::TOKENS, '', $text);
            if (str_contains($remaining, '{') || str_contains($remaining, '}')) {
                throw ValidationException::withMessages([$key => 'Gunakan hanya isian otomatis yang tersedia.']);
            }
        }

        return $data;
    }

    public static function resolveContent(array $content, array $presentation, string $direction = 'PINDAH KELUAR'): array
    {
        $values = ['{desa}' => $presentation['village'], '{jenis_desa}' => ucfirst(strtolower($presentation['village_type'])),
            '{kecamatan}' => $presentation['district'], '{kabupaten}' => $presentation['regency'], '{penandatangan}' => $presentation['signer_name'],
            '{jabatan}' => $presentation['signer_position'], '{tanggal}' => $presentation['date'] ?? '', '{arah_pindah}' => $direction];

        return array_map(fn ($text) => strtr($text, $values), $content);
    }

    public static function villagePresentation(int $villageId): array
    {
        $village = Village::with('district.regency.province')->findOrFail($villageId);
        $profile = VillageProfileVersion::where('village_id', $villageId)->where('is_current', true)->where('status', 'APPROVED')->first();

        return ['regency' => strtoupper(($village->district?->regency?->type ?: 'Kabupaten').' '.$village->district?->regency?->name),
            'district' => strtoupper($village->district?->name ?? ''), 'village' => $village->name, 'village_type' => strtolower($village->type) === 'kelurahan' ? 'KELURAHAN' : 'DESA',
            'office_address' => $profile?->office_address, 'phone' => $profile?->phone, 'email' => $profile?->email, 'website' => $profile?->website,
            'logo_path' => $profile?->logo_path, 'logo_disk' => 'public',
            'province_logo_path' => $village->district?->regency?->province?->logo_path,
            'regency_logo_path' => $village->district?->regency?->logo_path];
    }

    public static function preview(int $villageId, array $header, string $type, ?array $content = null, ?string $logoImage = null, ?string $signatureAlignment = null, ?string $rightLogoImage = null): string
    {
        $setting = VillageLetterSetting::where('village_id', $villageId)->first();
        $presentation = [...self::villagePresentation($villageId), 'header_template' => $header,
            'letterhead_image' => null, 'signature_alignment' => $signatureAlignment ?? $setting?->signature_alignment ?? 'right', 'signature_image' => null,
            'signer_name' => 'Nama pejabat penandatangan', 'signer_position' => 'Kepala Desa', 'date' => LocalTime::now()->translatedFormat('d F Y'), 'signer_identifier' => null,
        ];
        $presentation['signer_position'] = $presentation['village_type'] === 'KELURAHAN' ? 'Lurah' : 'Kepala Desa';
        $presentation['logo_image'] = match ($header['logo_source']) {
            'none' => null, 'custom' => $logoImage ?? VillageLetterPresentation::image($setting?->template_logo_path),
            'province' => VillageLetterPresentation::image($presentation['province_logo_path']),
            'regency' => VillageLetterPresentation::image($presentation['regency_logo_path']),
            default => VillageLetterPresentation::image($presentation['logo_path'], 'public') ?? VillageLetterPresentation::image($presentation['regency_logo_path']),
        };
        $presentation['right_logo_image'] = ($header['logo_layout'] ?? 'single') === 'dual' ? match ($header['right_logo_source']) {
            'custom' => $rightLogoImage ?? VillageLetterPresentation::image($setting?->template_right_logo_path),
            'profile' => VillageLetterPresentation::image($presentation['logo_path'], 'public'),
            'province' => VillageLetterPresentation::image($presentation['province_logo_path']),
            'regency' => VillageLetterPresentation::image($presentation['regency_logo_path']), default => null,
        } : null;
        $presentation['content_template'] = self::resolveContent($content ?? ($setting?->letter_templates[$type] ?? self::contentDefaults($type)), $presentation);

        return view('letters.template-preview', ['presentation' => $presentation])->render();
    }
}
