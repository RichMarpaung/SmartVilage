<?php

namespace App\Support;

use Carbon\CarbonImmutable;

class ChildGrowthCalculator
{
    public const VERSION = 'WHO-2006-daily-LMS/b776d8a/v1';

    private static array $tables = [];

    public function assess(string $birthDate, string $date, string $gender, array $input): array
    {
        $dob = CarbonImmutable::parse($birthDate);
        $at = CarbonImmutable::parse($date);
        $days = (int) $dob->diffInDays($at, false);
        if ($days < 0 || $at->gte($dob->addYears(5)) || ! in_array($gender, ['MALE', 'FEMALE'], true)) {
            throw new \InvalidArgumentException('Tanggal atau jenis kelamin tidak sesuai referensi balita.');
        }
        $sex = $gender === 'MALE' ? 1 : 2;
        $length = (float) $input['height_cm'];
        $method = $input['method'];
        $adjustment = $days < 731 && $method === 'HEIGHT' ? 0.7 : ($days >= 731 && $method === 'LENGTH' ? -0.7 : 0);
        $length += $adjustment;
        $weight = (float) $input['weight_kg'];
        $bmi = $weight / (($length / 100) ** 2);
        $oedema = (bool) ($input['oedema'] ?? false);
        $values = [
            'hfa' => $this->z($length, $this->reference('len', $sex, $days), false),
            'wfa' => $oedema ? null : $this->z($weight, $this->reference('wei', $sex, $days)),
            'wfh' => $oedema ? null : $this->z($weight, $this->reference($days < 731 ? 'wfl' : 'wfh', $sex, round($length, 1))),
            'bfa' => $oedema ? null : $this->z($bmi, $this->reference('bmi', $sex, $days)),
        ];
        $ranges = ['hfa' => [-6, 6], 'wfa' => [-6, 5], 'wfh' => [-5, 5], 'bfa' => [-5, 5]];
        $flags = [];
        $classes = [];
        foreach ($values as $indicator => $z) {
            $flags[$indicator] = $z === null || $z < $ranges[$indicator][0] || $z > $ranges[$indicator][1];
            $classes[$indicator] = $flags[$indicator] ? 'UNAVAILABLE' : $this->classify($indicator, $z);
        }

        return ['version' => self::VERSION, 'age_days' => $days, 'birth_date' => $birthDate, 'gender' => $gender,
            'adjustment_cm' => $adjustment, 'adjusted_height_cm' => $length, 'bmi' => $bmi,
            'z_scores' => $values, 'flags' => $flags, 'classifications' => $classes,
            'oedema' => $oedema, 'provisional' => true];
    }

    public function reference(string $table, int $sex, float $ageOrHeight): ?array
    {
        if (! in_array($table, ['len', 'wei', 'wfl', 'wfh', 'bmi'], true)) {
            throw new \InvalidArgumentException;
        }
        if (! isset(self::$tables[$table])) {
            $handle = fopen(resource_path('data/who-growth/'.$table.'anthro.txt'), 'r');
            if (! $handle) {
                throw new \RuntimeException('Referensi WHO tidak tersedia.');
            }
            fgetcsv($handle, separator: "\t", escape: '');
            $rows = [];
            while (($row = fgetcsv($handle, separator: "\t", escape: '')) !== false) {
                if (count($row) >= 5) {
                    $rows[(int) $row[0]][number_format((float) $row[1], 1, '.', '')] = [(float) $row[2], (float) $row[3], (float) $row[4]];
                }
            }
            fclose($handle);
            self::$tables[$table] = $rows;
        }

        return self::$tables[$table][$sex][number_format($ageOrHeight, 1, '.', '')] ?? null;
    }

    public function centile(array $lms, float $z): float
    {
        [$l, $m, $s] = $lms;

        return $l == 0 ? $m * exp($s * $z) : $m * ((1 + $l * $s * $z) ** (1 / $l));
    }

    private function z(float $value, ?array $lms, bool $extend = true): ?float
    {
        if (! $lms || $value <= 0) {
            return null;
        }
        [$l, $m, $s] = $lms;
        $z = $l == 0 ? log($value / $m) / $s : ((($value / $m) ** $l) - 1) / ($l * $s);
        if ($extend && $z > 3) {
            return 3 + ($value - $this->centile($lms, 3)) / ($this->centile($lms, 3) - $this->centile($lms, 2));
        }
        if ($extend && $z < -3) {
            return -3 + ($value - $this->centile($lms, -3)) / ($this->centile($lms, -2) - $this->centile($lms, -3));
        }

        return $z;
    }

    public function classify(string $indicator, float $z): string
    {
        return match ($indicator) {
            'hfa' => $z < -3 ? 'SEVERELY_STUNTED' : ($z < -2 ? 'STUNTED' : ($z > 3 ? 'TALL' : 'NORMAL')),
            'wfa' => $z < -3 ? 'SEVERELY_UNDERWEIGHT' : ($z < -2 ? 'UNDERWEIGHT' : ($z > 1 ? 'RISK_OVERWEIGHT' : 'NORMAL')),
            default => $z < -3 ? 'SEVERELY_WASTED' : ($z < -2 ? 'WASTED' : ($z <= 1 ? 'NORMAL' : ($z <= 2 ? 'RISK_OVERWEIGHT' : ($z <= 3 ? 'OVERWEIGHT' : 'OBESE')))),
        };
    }
}
