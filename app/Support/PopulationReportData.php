<?php

namespace App\Support;

use App\Models\BirthRegistration;
use App\Models\DeathRegistration;
use App\Models\FamilyCard;
use App\Models\MovementRegistration;
use App\Models\PopulationChangeRequest;
use App\Models\Resident;
use App\Models\SpecialPopulationRecord;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

final class PopulationReportData
{
    public const TYPES = [
        'RESIDENTS' => 'Laporan Jumlah Penduduk',
        'FAMILY_CARDS' => 'Laporan Kartu Keluarga',
        'BIRTHS' => 'Laporan Kelahiran',
        'DEATHS' => 'Laporan Kematian',
        'MOVEMENTS' => 'Laporan Pindah Datang',
        'POVERTY' => 'Laporan Penduduk Miskin',
        'DISABILITY' => 'Laporan Disabilitas',
        'ELDERLY' => 'Laporan Lansia',
        'VOTERS' => 'Laporan Data Pemilih',
        'CHANGES' => 'Laporan Perubahan Data',
        'REGIONS' => 'Rekapitulasi per Dusun / RT',
    ];

    public static function query(User $user, string $type, string $start, string $end): Builder
    {
        $villageIds = VoterDataQuery::scopedVillages($user)->select('villages.id');

        return match ($type) {
            'RESIDENTS' => Resident::query()->with(['village', 'hamlet', 'neighborhoodUnit'])
                ->whereIn('village_id', clone $villageIds)->where('verification_status', 'VERIFIED')->where('life_status', 'ALIVE'),
            'FAMILY_CARDS' => FamilyCard::query()->with(['head', 'village', 'hamlet', 'neighborhoodUnit'])->withCount('members')
                ->whereIn('village_id', clone $villageIds)->where('status', 'ACTIVE'),
            'BIRTHS' => BirthRegistration::query()->with(['familyCard', 'mother'])->where('status', 'APPROVED')
                ->whereBetween('birth_date', [$start, $end])->whereHas('familyCard', fn (Builder $query) => $query->whereIn('village_id', clone $villageIds)),
            'DEATHS' => DeathRegistration::query()->with(['resident', 'familyCard'])->where('status', 'APPROVED')
                ->whereBetween('death_date', [$start, $end])->whereHas('resident', fn (Builder $query) => $query->whereIn('village_id', clone $villageIds)),
            'MOVEMENTS' => MovementRegistration::query()->with(['originVillage', 'destinationVillage'])->where('status', 'APPROVED')
                ->whereBetween('movement_date', [$start, $end])->where(function (Builder $query) use ($villageIds): void {
                    $query->where(fn (Builder $query) => $query->where('movement_type', 'ARRIVAL')->whereIn('destination_village_id', clone $villageIds))
                        ->orWhere(fn (Builder $query) => $query->where('movement_type', 'DEPARTURE')->whereIn('origin_village_id', clone $villageIds));
                }),
            'POVERTY' => self::specialQuery($villageIds, 'POVERTY', $end)->with(['familyCard.head', 'familyCard.village']),
            'DISABILITY' => self::specialQuery($villageIds, 'DISABILITY', $end)->with(['resident.village', 'resident.hamlet']),
            'ELDERLY' => Resident::query()->with(['village', 'hamlet', 'neighborhoodUnit'])
                ->whereIn('village_id', clone $villageIds)->where('verification_status', 'VERIFIED')->where('life_status', 'ALIVE')
                ->whereDate('birth_date', '<=', Carbon::parse($end)->subYears(config('population.elderly_minimum_age'))),
            'VOTERS' => VoterDataQuery::make($user, Carbon::parse($end))->with(['village', 'hamlet', 'neighborhoodUnit']),
            'CHANGES' => PopulationChangeRequest::query()->with(['resident.village', 'submitter', 'reviewer'])
                ->where('status', 'APPROVED')->whereBetween('reviewed_at', [Carbon::parse($start)->startOfDay(), Carbon::parse($end)->endOfDay()])
                ->whereHas('resident', fn (Builder $query) => $query->whereIn('village_id', clone $villageIds)),
            'REGIONS' => Resident::query()
                ->leftJoin('hamlets', 'residents.hamlet_id', '=', 'hamlets.id')
                ->leftJoin('neighborhood_units', 'residents.neighborhood_unit_id', '=', 'neighborhood_units.id')
                ->whereIn('residents.village_id', clone $villageIds)->where('residents.verification_status', 'VERIFIED')->where('residents.life_status', 'ALIVE')
                ->selectRaw("coalesce(hamlets.name, 'Belum ada dusun') as hamlet_name, coalesce(neighborhood_units.rt, '-') as rt, coalesce(neighborhood_units.rw, '-') as rw, count(residents.id) as residents_count, sum(case when residents.gender = 'MALE' then 1 else 0 end) as male_count, sum(case when residents.gender = 'FEMALE' then 1 else 0 end) as female_count")
                ->groupBy('hamlets.name', 'neighborhood_units.rt', 'neighborhood_units.rw'),
            default => throw new \InvalidArgumentException('Jenis laporan kependudukan tidak valid.'),
        };
    }

    public static function applySearch(Builder $query, string $type, string $search): Builder
    {
        $term = '%'.trim($search).'%';
        if (trim($search) === '') {
            return $query;
        }

        return match ($type) {
            'RESIDENTS', 'ELDERLY', 'VOTERS' => $query->where(fn (Builder $query) => $query->where('full_name', 'like', $term)->orWhere('nik', 'like', $term)->orWhere('family_card_number', 'like', $term)),
            'FAMILY_CARDS' => $query->where(fn (Builder $query) => $query->where('number', 'like', $term)->orWhereHas('head', fn (Builder $query) => $query->where('full_name', 'like', $term))),
            'BIRTHS' => $query->where(fn (Builder $query) => $query->where('child_name', 'like', $term)->orWhere('registration_number', 'like', $term)->orWhereHas('familyCard', fn (Builder $query) => $query->where('number', 'like', $term))),
            'DEATHS' => $query->where(fn (Builder $query) => $query->where('registration_number', 'like', $term)->orWhereHas('resident', fn (Builder $query) => $query->where('full_name', 'like', $term)->orWhere('nik', 'like', $term))),
            'MOVEMENTS' => $query->where(fn (Builder $query) => $query->where('full_name', 'like', $term)->orWhere('nik', 'like', $term)->orWhere('registration_number', 'like', $term)),
            'POVERTY' => $query->where(fn (Builder $query) => $query->where('reference_number', 'like', $term)->orWhereHas('familyCard', fn (Builder $query) => $query->where('number', 'like', $term)->orWhereHas('head', fn (Builder $query) => $query->where('full_name', 'like', $term)))),
            'DISABILITY' => $query->whereHas('resident', fn (Builder $query) => $query->where('full_name', 'like', $term)->orWhere('nik', 'like', $term)),
            'CHANGES' => $query->whereHas('resident', fn (Builder $query) => $query->where('full_name', 'like', $term)->orWhere('nik', 'like', $term)),
            'REGIONS' => $query->havingRaw("coalesce(hamlets.name, 'Belum ada dusun') like ?", [$term]),
            default => $query,
        };
    }

    public static function headers(string $type): array
    {
        return match ($type) {
            'RESIDENTS' => ['NIK', 'Nomor KK', 'Nama', 'L/P', 'Tanggal Lahir', 'Alamat', 'Dusun', 'RT/RW'],
            'FAMILY_CARDS' => ['Nomor KK', 'Kepala Keluarga', 'Alamat', 'Dusun', 'RT/RW', 'Jumlah Anggota'],
            'BIRTHS' => ['No. Registrasi', 'Nama Anak', 'Tanggal Lahir', 'L/P', 'Nomor KK', 'Ibu'],
            'DEATHS' => ['No. Registrasi', 'NIK', 'Nama', 'Tanggal Kematian', 'Tempat', 'Penyebab'],
            'MOVEMENTS' => ['No. Registrasi', 'Jenis', 'NIK', 'Nama', 'Tanggal', 'Asal', 'Tujuan'],
            'POVERTY' => ['Nomor KK', 'Kepala Keluarga', 'Klasifikasi', 'Tanggal Pendataan', 'Berlaku Sampai', 'Sumber'],
            'DISABILITY' => ['NIK', 'Nama', 'Jenis', 'Tingkat', 'Alat Bantu', 'Pendamping'],
            'ELDERLY' => ['NIK', 'Nomor KK', 'Nama', 'Tanggal Lahir', 'Umur', 'Alamat', 'Dusun'],
            'VOTERS' => ['NIK', 'Nomor KK', 'Nama', 'L/P', 'Tanggal Lahir', 'Status Perkawinan', 'Alamat'],
            'CHANGES' => ['NIK', 'Nama', 'Jenis', 'Kategori', 'Pengaju', 'Penyetuju', 'Tanggal Disetujui'],
            'REGIONS' => ['Dusun', 'RT', 'RW', 'Jumlah Penduduk', 'Laki-laki', 'Perempuan'],
            default => [],
        };
    }

    public static function row(string $type, mixed $record, string $referenceDate): array
    {
        return match ($type) {
            'RESIDENTS' => [$record->nik, $record->family_card_number, $record->full_name, self::gender($record->gender), $record->birth_date?->format('d/m/Y'), $record->current_address, $record->hamlet?->name, self::neighborhood($record)],
            'FAMILY_CARDS' => [$record->number, $record->head?->full_name, $record->address, $record->hamlet?->name, self::neighborhood($record), $record->members_count],
            'BIRTHS' => [$record->registration_number, $record->child_name, $record->birth_date?->format('d/m/Y'), self::gender($record->gender), $record->familyCard?->number, $record->mother_name ?: $record->mother?->full_name],
            'DEATHS' => [$record->registration_number, $record->resident?->nik, $record->resident?->full_name, $record->death_date?->format('d/m/Y'), $record->death_place, $record->death_cause],
            'MOVEMENTS' => [$record->registration_number, $record->movement_type === 'ARRIVAL' ? 'Datang' : 'Pindah Keluar', $record->nik, $record->full_name, $record->movement_date?->format('d/m/Y'), $record->originVillage?->name, $record->destinationVillage?->name],
            'POVERTY' => [$record->familyCard?->number, $record->familyCard?->head?->full_name, self::classification($record->classification), $record->assessed_at?->format('d/m/Y'), $record->valid_until?->format('d/m/Y'), $record->source],
            'DISABILITY' => [$record->resident?->nik, $record->resident?->full_name, self::classification($record->classification), self::severity($record->severity), $record->assistive_device, $record->needs_companion ? ($record->companion_name ?: 'Ya') : 'Tidak'],
            'ELDERLY' => [$record->nik, $record->family_card_number, $record->full_name, $record->birth_date?->format('d/m/Y'), $record->birth_date ? (int) floor($record->birth_date->diffInYears(Carbon::parse($referenceDate))) : null, $record->current_address, $record->hamlet?->name],
            'VOTERS' => [$record->nik, $record->family_card_number, $record->full_name, self::gender($record->gender), $record->birth_date?->format('d/m/Y'), self::marital($record->marital_status), $record->current_address],
            'CHANGES' => [$record->resident?->nik, $record->resident?->full_name, $record->type, $record->category ? str($record->category)->headline()->toString() : '-', $record->submitter?->name, $record->reviewer?->name, $record->reviewed_at?->format('d/m/Y H:i')],
            'REGIONS' => [$record->hamlet_name, $record->rt, $record->rw, $record->residents_count, $record->male_count, $record->female_count],
            default => [],
        };
    }

    private static function specialQuery(Builder $villageIds, string $category, string $referenceDate): Builder
    {
        return SpecialPopulationRecord::query()->where('category', $category)->where('status', 'APPROVED')
            ->whereDate('assessed_at', '<=', $referenceDate)
            ->where(fn (Builder $query) => $query->whereNull('valid_from')->orWhereDate('valid_from', '<=', $referenceDate))
            ->where(fn (Builder $query) => $query->whereNull('valid_until')->orWhereDate('valid_until', '>=', $referenceDate))
            ->where(function (Builder $query) use ($villageIds): void {
                $query->whereHas('resident', fn (Builder $query) => $query->where('life_status', 'ALIVE')->where('verification_status', 'VERIFIED')->whereIn('village_id', clone $villageIds))
                    ->orWhereHas('familyCard', fn (Builder $query) => $query->where('status', 'ACTIVE')->whereIn('village_id', clone $villageIds));
            });
    }

    private static function gender(?string $value): string
    {
        return $value === 'MALE' ? 'L' : ($value === 'FEMALE' ? 'P' : '-');
    }

    private static function neighborhood(mixed $record): string
    {
        return $record->neighborhoodUnit ? "RT {$record->neighborhoodUnit->rt} / RW {$record->neighborhoodUnit->rw}" : '-';
    }

    private static function classification(?string $value): string
    {
        return ['EXTREME_POOR' => 'Sangat Miskin', 'POOR' => 'Miskin', 'VULNERABLE' => 'Rentan Miskin', 'PHYSICAL' => 'Fisik', 'VISUAL' => 'Netra', 'HEARING' => 'Rungu', 'SPEECH' => 'Wicara', 'INTELLECTUAL' => 'Intelektual', 'MENTAL' => 'Mental/Psikososial', 'MULTIPLE' => 'Ganda'][$value] ?? str($value)->headline()->toString();
    }

    private static function severity(?string $value): string
    {
        return ['MILD' => 'Ringan', 'MODERATE' => 'Sedang', 'SEVERE' => 'Berat'][$value] ?? '-';
    }

    private static function marital(?string $value): string
    {
        return ['SINGLE' => 'Belum Kawin', 'MARRIED' => 'Kawin', 'DIVORCED' => 'Cerai Hidup', 'WIDOWED' => 'Cerai Mati'][$value] ?? '-';
    }
}
