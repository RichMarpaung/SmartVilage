<?php

namespace App\Support;

use App\Models\LetterNumberSetting;
use App\Models\Village;
use Carbon\CarbonInterface;
use Illuminate\Validation\ValidationException;

class LetterNumberFormat
{
    public const TYPES = ['sktm' => 'Surat Keterangan Tidak Mampu (SKTM)', 'birth' => 'Surat Keterangan Kelahiran', 'death' => 'Surat Keterangan Kematian', 'movement' => 'Surat Keterangan Pindah Datang/Keluar'];

    public const TOKENS = ['{kode}', '{nomor}', '{kode_desa}', '{desa}', '{kecamatan}', '{bulan}', '{bulan_romawi}', '{tahun}'];

    public static function defaults(string $type): array
    {
        return ['classification_code' => match ($type) {
            'sktm' => '400.9.10.2',
            'birth', 'death' => '400.12.3.1',
            default => '400.12.2.1',
        }, 'number_format' => '{kode}/{nomor}/{kode_desa}/{tahun}', 'sequence_digits' => 3];
    }

    public static function settings(int $villageId, string $type): array
    {
        $setting = LetterNumberSetting::where('village_id', $villageId)->where('letter_type', $type)->first();

        return $setting ? $setting->only(['classification_code', 'number_format', 'sequence_digits']) : self::defaults($type);
    }

    public static function validate(array $input): array
    {
        $data = validator($input, [
            'classification_code' => ['required', 'string', 'max:30', 'regex:/^[0-9A-Za-z.\-]+$/'],
            'number_format' => ['required', 'string', 'max:180', 'regex:/^[^\r\n]+$/u'],
            'sequence_digits' => ['required', 'integer', 'between:1,6'],
        ])->validate();
        $format = $data['number_format'];
        preg_match_all('/\{[^{}]*\}/', $format, $matches);
        $remaining = str_replace(self::TOKENS, '', $format);
        if (array_diff($matches[0], self::TOKENS) || str_contains($remaining, '{') || str_contains($remaining, '}') || ! str_contains($format, '{nomor}') || ! str_contains($format, '{tahun}')) {
            throw ValidationException::withMessages(['number_format' => 'Format harus memuat {nomor} dan {tahun}, serta hanya memakai penanda yang tersedia.']);
        }

        return $data;
    }

    public static function render(array $settings, Village $village, int $sequence, CarbonInterface $date): string
    {
        $months = [1 => 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];

        return strtr($settings['number_format'], [
            '{kode}' => $settings['classification_code'], '{nomor}' => str_pad((string) $sequence, (int) $settings['sequence_digits'], '0', STR_PAD_LEFT),
            '{kode_desa}' => $village->code, '{desa}' => $village->name, '{kecamatan}' => $village->district?->name ?? '',
            '{bulan}' => $date->format('m'), '{bulan_romawi}' => $months[$date->month], '{tahun}' => $date->format('Y'),
        ]);
    }
}
