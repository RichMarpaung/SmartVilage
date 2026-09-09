<?php

namespace App\Actions;

use App\Models\Hamlet;
use App\Models\PopulationMonthlyRecap;
use App\Models\PopulationMonthlyRecapRow;
use App\Models\PopulationRegisterEvent;
use App\Models\Resident;
use App\Models\User;
use App\Support\PopulationAdministrationBookData;
use App\Support\PopulationScope;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ManagePopulationMonthlyRecap
{
    private const DEMOGRAPHIC_FIELDS = ['wna_male', 'wna_female', 'wni_male', 'wni_female'];

    public function prepare(User $actor, int $villageId, int $year, int $month): PopulationMonthlyRecap
    {
        abort_unless(PopulationAdministrationBookData::supportsVillageWideAccess($actor) && $actor->hasPermission('administrasi_penduduk.manage') && app(PopulationScope::class)->allowsVillage($actor, $villageId), 403);
        $this->validatePeriod($year, $month);

        return DB::transaction(function () use ($actor, $villageId, $year, $month): PopulationMonthlyRecap {
            $existing = PopulationMonthlyRecap::query()->where('village_id', $villageId)->where('year', $year)->where('month', $month)->lockForUpdate()->first();
            if ($existing?->status === 'FINALIZED') {
                return $existing->load('rows');
            }

            $previousPeriod = Carbon::create($year, $month, 1)->subMonth();
            $previous = PopulationMonthlyRecap::query()->with('rows')->where('village_id', $villageId)
                ->where('status', 'FINALIZED')->where('year', $previousPeriod->year)->where('month', $previousPeriod->month)->first();
            $recap = $existing ?: PopulationMonthlyRecap::query()->create([
                'village_id' => $villageId, 'year' => $year, 'month' => $month, 'status' => 'DRAFT',
                'is_initial_baseline' => ! $previous, 'prepared_by' => $actor->id, 'prepared_at' => now(),
            ]);
            if ($existing) {
                $recap->rows()->delete();
                $recap->update([
                    'is_initial_baseline' => ! $previous,
                    'prepared_by' => $actor->id,
                    'prepared_at' => now(),
                ]);
            }

            $hamlets = Hamlet::query()->where('village_id', $villageId)->orderBy('name')->get(['id', 'name']);
            $needsUnmapped = Resident::query()->where('village_id', $villageId)->whereNull('hamlet_id')->exists()
                || PopulationRegisterEvent::query()->where('village_id', $villageId)->where('year', $year)->where('month', $month)->whereNull('hamlet_id')->exists();
            $areas = $hamlets->map(fn (Hamlet $hamlet) => ['id' => $hamlet->id, 'name' => $hamlet->name]);
            if ($needsUnmapped || $areas->isEmpty()) {
                $areas->push(['id' => null, 'name' => 'Belum dipetakan']);
            }

            foreach ($areas as $area) {
                $currentClosing = $this->residentCounts($villageId, $area['id']);
                $events = $this->eventCounts($villageId, $area['id'], $year, $month);
                $opening = $previous
                    ? $this->previousClosing($previous, $area['id'])
                    : $this->reverseOpening($currentClosing, $events);
                $closing = $previous
                    ? $this->forwardClosing($opening, $events)
                    : $currentClosing;
                $persistedEvents = collect($events)->only(collect(['birth', 'arrival', 'death', 'departure'])
                    ->flatMap(fn (string $event) => collect(self::DEMOGRAPHIC_FIELDS)->map(fn (string $field) => $event.'_'.$field))
                    ->all())->all();
                PopulationMonthlyRecapRow::query()->create([
                    'population_monthly_recap_id' => $recap->id, 'hamlet_id' => $area['id'],
                    'area_name_snapshot' => $area['name'], ...$opening, ...$persistedEvents, ...$closing,
                ]);
            }

            app(RecordUserActivity::class)->handle($actor, $existing ? 'POPULATION_MONTHLY_RECAP_REFRESHED' : 'POPULATION_MONTHLY_RECAP_PREPARED', $existing ? 'Draft Buku Rekapitulasi Jumlah Penduduk diperbarui.' : 'Draft Buku Rekapitulasi Jumlah Penduduk disiapkan.', $recap, after: ['year' => $year, 'month' => $month], villageId: $villageId);

            return $recap->load('rows');
        });
    }

    public function finalize(User $actor, PopulationMonthlyRecap $recap): void
    {
        abort_unless(PopulationAdministrationBookData::supportsVillageWideAccess($actor) && $actor->hasPermission('administrasi_penduduk.finalize') && app(PopulationScope::class)->allowsVillage($actor, (int) $recap->village_id), 403);
        if ($recap->status !== 'DRAFT') {
            throw ValidationException::withMessages(['recap' => 'Rekap bulan ini sudah difinalisasi.']);
        }
        $periodEnd = Carbon::create($recap->year, $recap->month, 1)->endOfMonth();
        if ($periodEnd->isFuture()) {
            throw ValidationException::withMessages(['recap' => 'Rekap hanya dapat difinalisasi setelah bulan berakhir.']);
        }

        $events = PopulationRegisterEvent::query()->with('source.reconciliation')
            ->where('village_id', $recap->village_id)->where('year', $recap->year)->where('month', $recap->month)->get();
        $unreconciled = $events->filter(fn ($event) => $event->source?->reconciliation?->status !== 'RECONCILED')->count();
        if ($unreconciled) {
            throw ValidationException::withMessages(['recap' => "Masih ada {$unreconciled} peristiwa yang belum direkonsiliasi."]);
        }

        $recap->update(['status' => 'FINALIZED', 'finalized_by' => $actor->id, 'finalized_at' => now()]);
        app(RecordUserActivity::class)->handle($actor, 'POPULATION_MONTHLY_RECAP_FINALIZED', 'Buku Rekapitulasi Jumlah Penduduk difinalisasi.', $recap, after: ['year' => $recap->year, 'month' => $recap->month], villageId: (int) $recap->village_id);
    }

    private function residentCounts(int $villageId, ?int $hamletId): array
    {
        $rows = Resident::query()->where('village_id', $villageId)->where('verification_status', 'VERIFIED')->where('life_status', 'ALIVE')
            ->when($hamletId, fn ($q) => $q->where('hamlet_id', $hamletId), fn ($q) => $q->whereNull('hamlet_id'))->get();
        $counts = collect(self::DEMOGRAPHIC_FIELDS)->mapWithKeys(fn ($field) => ['closing_'.$field => 0])->all();
        $counts['closing_family_heads'] = 0;
        $counts['closing_family_members'] = 0;
        foreach ($rows as $resident) {
            $prefix = $resident->citizenship === 'FOREIGN_CITIZEN' ? 'wna' : 'wni';
            $gender = $resident->gender === 'FEMALE' ? 'female' : 'male';
            $counts['closing_'.$prefix.'_'.$gender]++;
            $counts[$resident->family_relationship === 'HEAD' ? 'closing_family_heads' : 'closing_family_members']++;
        }

        return $counts;
    }

    private function eventCounts(int $villageId, ?int $hamletId, int $year, int $month): array
    {
        $counts = [];
        foreach (['birth', 'arrival', 'death', 'departure'] as $event) {
            foreach (self::DEMOGRAPHIC_FIELDS as $field) {
                $counts[$event.'_'.$field] = 0;
            }
            $counts[$event.'_family_heads'] = 0;
            $counts[$event.'_family_members'] = 0;
        }
        $events = PopulationRegisterEvent::query()->where('village_id', $villageId)->where('year', $year)->where('month', $month)
            ->when($hamletId, fn ($q) => $q->where('hamlet_id', $hamletId), fn ($q) => $q->whereNull('hamlet_id'))->get();
        foreach ($events as $event) {
            $nationality = $event->citizenship === 'FOREIGN_CITIZEN' ? 'wna' : 'wni';
            $gender = $event->gender === 'FEMALE' ? 'female' : 'male';
            $counts[strtolower($event->event_type).'_'.$nationality.'_'.$gender]++;
            $familyGroup = $event->family_relationship === 'HEAD' ? 'family_heads' : 'family_members';
            $counts[strtolower($event->event_type).'_'.$familyGroup]++;
        }

        return $counts;
    }

    private function reverseOpening(array $closing, array $events): array
    {
        $opening = [];
        foreach (self::DEMOGRAPHIC_FIELDS as $field) {
            $opening['opening_'.$field] = max(0, $closing['closing_'.$field] - $events['birth_'.$field] - $events['arrival_'.$field] + $events['death_'.$field] + $events['departure_'.$field]);
        }
        foreach (['family_heads', 'family_members'] as $field) {
            $opening['opening_'.$field] = max(0,
                $closing['closing_'.$field]
                - $events['birth_'.$field]
                - $events['arrival_'.$field]
                + $events['death_'.$field]
                + $events['departure_'.$field]
            );
        }

        return $opening;
    }

    private function previousClosing(PopulationMonthlyRecap $previous, ?int $hamletId): array
    {
        $row = $previous->rows->first(fn ($row) => (int) $row->hamlet_id === (int) $hamletId);
        $opening = [];
        foreach ([...self::DEMOGRAPHIC_FIELDS, 'family_heads', 'family_members'] as $field) {
            $opening['opening_'.$field] = (int) ($row?->{'closing_'.$field} ?? 0);
        }

        return $opening;
    }

    private function forwardClosing(array $opening, array $events): array
    {
        $closing = [];
        foreach ([...self::DEMOGRAPHIC_FIELDS, 'family_heads', 'family_members'] as $field) {
            $closing['closing_'.$field] = max(0,
                $opening['opening_'.$field]
                + $events['birth_'.$field]
                + $events['arrival_'.$field]
                - $events['death_'.$field]
                - $events['departure_'.$field]
            );
        }

        return $closing;
    }

    private function validatePeriod(int $year, int $month): void
    {
        if ($year < 1900 || $year > 2100 || $month < 1 || $month > 12) {
            throw ValidationException::withMessages(['recap' => 'Periode rekap tidak valid.']);
        }
    }
}
