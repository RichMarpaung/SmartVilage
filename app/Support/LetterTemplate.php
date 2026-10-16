<?php

namespace App\Support;

use App\Models\Village;
use App\Models\VillageLetterSetting;
use App\Models\VillageProfileVersion;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class LetterTemplate
{
    public const TYPES = ['sktm' => 'SKTM', 'birth' => 'Surat Kelahiran', 'death' => 'Surat Kematian', 'movement' => 'Surat Pindah Datang/Keluar'];

    public const TOKENS = ['{desa}', '{jenis_desa}', '{kecamatan}', '{kabupaten}', '{penandatangan}', '{jabatan}', '{tanggal}', '{arah_pindah}'];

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
        return ['title' => match ($type) {
            'sktm' => 'SURAT KETERANGAN TIDAK MAMPU', 'birth' => 'SURAT KETERANGAN KELAHIRAN', 'death' => 'SURAT KETERANGAN KEMATIAN', default => 'SURAT KETERANGAN {arah_pindah}',
        }, 'opening' => $type === 'sktm'
            ? 'Yang bertanda tangan di bawah ini, {jabatan} {desa}, menerangkan bahwa:'
            : 'Yang bertanda tangan di bawah ini, {penandatangan}, selaku {jabatan} {desa}, menerangkan bahwa'.($type === 'birth' ? ' telah lahir seorang anak dengan data sebagai berikut:' : ':'),
            'closing' => $type === 'sktm' ? 'Demikian surat keterangan ini dibuat untuk dipergunakan sebagaimana mestinya.' : 'Surat keterangan ini dibuat berdasarkan '.($type === 'birth' ? 'data pengajuan' : 'pengajuan').' yang telah diverifikasi untuk dipergunakan sebagaimana mestinya.',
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
            default => VillageLetterPresentation::image($presentation['logo_path'], 'public'),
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
