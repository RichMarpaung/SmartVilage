<?php

namespace App\Http\Controllers;

use App\Actions\RecordUserActivity;
use App\Models\Hamlet;
use App\Models\OutOfSchoolChild;
use App\Models\Resident;
use App\Models\User;
use App\Models\Village;
use App\Support\LocalTime;
use App\Support\PopulationScope;
use App\Support\SafeCsv;
use App\Support\SensitiveData;
use App\Support\VillageOfficerIdentity;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OutOfSchoolChildrenReportController extends Controller
{
    public function print(Request $request, PopulationScope $scope, RecordUserActivity $activity): Response
    {
        [$user, $village, $filters] = $this->resolveContext($request, $scope);

        $atsRecords = collect();
        $radarRows = collect();

        $includeAts = in_array($filters['section'], ['all', 'ats_records', 'ats_followups'], true);
        $includeRadar = $filters['section'] === 'radar';

        if ($includeAts) {
            $atsRecords = $this->recordsQuery($user, $village->id, $filters, $scope)->get();
        }

        if ($includeRadar) {
            $radarRows = $this->radarCollection($user, $village->id, $filters, $scope);
        }

        if (($atsRecords->count() + $radarRows->count()) > 1500) {
            abort(422, 'Laporan PDF melebihi 1.500 baris. Gunakan filter atau unduh dalam format CSV.');
        }

        $summary = $this->buildSummary($user, $village->id, $filters, $scope, $atsRecords);
        $head = VillageOfficerIdentity::forRole($village->id, 'kepala_desa');
        $secretary = VillageOfficerIdentity::forRole($village->id, 'sekretaris_desa');

        $selectedHamletName = $filters['hamlet_id']
            ? Hamlet::query()->whereKey($filters['hamlet_id'])->value('name')
            : null;

        $activity->handle(
            $user,
            'ATS_REPORT_PRINTED',
            'Laporan Anak Tidak Sekolah (ATS) dicetak.',
            $village,
            null,
            ['section' => $filters['section'], 'category' => $filters['category'], 'education_level' => $filters['education_level']],
            $village->id,
        );

        $slug = str($village->name)->slug();
        $filename = match ($filters['section']) {
            'ats_followups' => 'laporan-tindak-lanjut-ats-'.$slug.'.pdf',
            'radar' => 'laporan-radar-usia-sekolah-'.$slug.'.pdf',
            'ats_records' => 'laporan-data-ats-'.$slug.'.pdf',
            default => 'laporan-lengkap-ats-'.$slug.'.pdf',
        };

        return Pdf::loadView('out-of-school-children.print', [
            'village' => $village,
            'section' => $filters['section'],
            'filters' => $filters,
            'selectedHamletName' => $selectedHamletName,
            'summary' => $summary,
            'records' => $atsRecords,
            'radarRows' => $radarRows,
            'head' => $head,
            'secretary' => $secretary,
            'printedAt' => LocalTime::format(now()),
        ])->setPaper('a4', 'landscape')->stream($filename);
    }

    public function download(Request $request, PopulationScope $scope, RecordUserActivity $activity): StreamedResponse
    {
        [$user, $village, $filters] = $this->resolveContext($request, $scope);

        $activity->handle(
            $user,
            'ATS_REPORT_EXPORTED',
            'Laporan Anak Tidak Sekolah (ATS) diekspor ke CSV.',
            $village,
            null,
            ['section' => $filters['section'], 'category' => $filters['category'], 'education_level' => $filters['education_level']],
            $village->id,
        );

        $slug = str($village->name)->slug();
        $filename = match ($filters['section']) {
            'ats_followups' => 'laporan-tindak-lanjut-ats-'.$slug.'.csv',
            'radar' => 'laporan-radar-usia-sekolah-'.$slug.'.csv',
            'ats_records' => 'laporan-data-ats-'.$slug.'.csv',
            default => 'laporan-lengkap-ats-'.$slug.'.csv',
        };

        return response()->streamDownload(function () use ($user, $village, $filters, $scope): void {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM agar Excel langsung membaca karakter UTF-8 dengan benar.
            fwrite($out, "\xEF\xBB\xBF");

            if ($filters['section'] === 'radar') {
                SafeCsv::write($out, ['=== RADAR DETEKSI USIA SEKOLAH (5-18 TAHUN) ===']);
                SafeCsv::write($out, [
                    'No',
                    'Nama Anak',
                    'NIK (Disamarkan)',
                    'Jenis Kelamin',
                    'Usia (Thn)',
                    'Dusun',
                    'Pendidikan di DDK',
                    'Jenjang Seharusnya',
                    'Status Deteksi',
                    'Keterangan Radar',
                ]);

                $idx = 1;
                foreach ($this->radarCollection($user, $village->id, $filters, $scope) as $row) {
                    $resident = $row['resident'];
                    $analysis = $row['analysis'];
                    $record = $row['record'];
                    SafeCsv::write($out, [
                        $idx++,
                        $resident->full_name,
                        $resident->nik ? SensitiveData::maskIdentifier($resident->nik) : '',
                        $resident->gender === 'FEMALE' ? 'Perempuan' : 'Laki-laki',
                        $analysis['age'],
                        $resident->hamlet?->name ?? 'Belum Memiliki Dusun',
                        $analysis['recorded_education_label'],
                        $analysis['expected_level_label'],
                        $record ? (OutOfSchoolChild::CATEGORIES[$record->category] ?? $record->category) : 'Belum Dikonfirmasi',
                        $analysis['summary'],
                    ]);
                }

                fclose($out);

                return;
            }

            SafeCsv::write($out, ['=== DATA ANAK TIDAK SEKOLAH (ATS) ===']);
            SafeCsv::write($out, [
                'No',
                'Nama Anak',
                'NIK (Disamarkan)',
                'No. KK (Disamarkan)',
                'Jenis Kelamin',
                'Usia (Thn)',
                'Dusun',
                'Kategori ATS',
                'Jenjang',
                'Kelas / Pendidikan Terakhir',
                'Sekolah Terakhir',
                'Tahun Putus',
                'Alasan Utama',
                'Catatan Alasan',
                'Status Tindak Lanjut',
                'Rencana Tindak Lanjut',
                'Sekolah / PKBM Tujuan',
                'Catatan Tindak Lanjut',
                'Tanggal Pendataan',
            ]);

            $idx = 1;
            foreach ($this->recordsQuery($user, $village->id, $filters, $scope)->get() as $record) {
                $resident = $record->resident;
                $nik = $resident?->nik;
                $kk = $resident?->family_card_number;

                SafeCsv::write($out, [
                    $idx++,
                    $resident?->full_name ?? '-',
                    $nik ? SensitiveData::maskIdentifier($nik) : '',
                    $kk ? SensitiveData::maskIdentifier($kk) : '',
                    $resident?->gender === 'FEMALE' ? 'Perempuan' : 'Laki-laki',
                    $resident?->birth_date?->age ?? '',
                    $resident?->hamlet?->name ?? 'Belum Memiliki Dusun',
                    OutOfSchoolChild::CATEGORIES[$record->category] ?? $record->category,
                    OutOfSchoolChild::EDUCATION_LEVELS[$record->education_level] ?? $record->education_level,
                    $record->last_grade ?? '',
                    $record->last_school_name ?? '',
                    $record->dropout_year ?? '',
                    $record->reason ? (OutOfSchoolChild::REASONS[$record->reason] ?? $record->reason) : '',
                    $record->reason_notes ?? '',
                    OutOfSchoolChild::FOLLOW_UP_STATUSES[$record->follow_up_status] ?? $record->follow_up_status,
                    $record->follow_up_plan ? (OutOfSchoolChild::FOLLOW_UP_PLANS[$record->follow_up_plan] ?? $record->follow_up_plan) : '',
                    $record->target_institution_name ?? '',
                    $record->follow_up_notes ?? '',
                    $record->assessed_at?->format('Y-m-d') ?? '',
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @return array{0: User, 1: Village, 2: array<string, mixed>}
     */
    private function resolveContext(Request $request, PopulationScope $scope): array
    {
        /** @var User|null $user */
        $user = $request->user();
        abort_unless($user instanceof User && ! $user->isCitizen() && (
            $user->hasPermission('population.view')
            || $user->hasPermission('administrasi_penduduk.view')
            || $user->hasPermission('bansos.view')
            || $user->hasPermission('stunting.view')
        ), 403);

        $validated = $request->validate([
            'village_id' => ['nullable', 'integer', 'exists:villages,id'],
            'section' => ['nullable', 'in:all,ats_records,ats_followups,radar'],
            'hamlet_id' => ['nullable', 'integer'],
            'category' => ['nullable', 'in:'.implode(',', array_keys(OutOfSchoolChild::CATEGORIES))],
            'education_level' => ['nullable', 'in:'.implode(',', array_keys(OutOfSchoolChild::EDUCATION_LEVELS))],
            'follow_up_status' => ['nullable', 'in:'.implode(',', array_keys(OutOfSchoolChild::FOLLOW_UP_STATUSES))],
            'follow_up_plan' => ['nullable', 'in:'.implode(',', array_keys(OutOfSchoolChild::FOLLOW_UP_PLANS))],
            'search' => ['nullable', 'string', 'max:120'],
        ]);

        $villageId = isset($validated['village_id'])
            ? (int) $validated['village_id']
            : ($user->scope_type === 'village' && $user->scope_id ? (int) $user->scope_id : 0);

        if ($villageId > 0) {
            abort_unless(
                $scope->applyResidents($user, Resident::query()->where('village_id', $villageId))->exists()
                || ($user->scope_type === 'village' && (int) $user->scope_id === $villageId)
                || $user->activeRoleCode() === 'super_admin'
                || $this->userAllowsVillage($user, $villageId),
                403
            );
            $village = Village::with('district.regency.province')->findOrFail($villageId);
        } else {
            $village = $this->firstScopedVillage($user);
            abort_unless($village instanceof Village, 422, 'Cakupan desa tidak ditemukan.');
        }

        return [$user, $village, [
            'section' => $validated['section'] ?? 'all',
            'hamlet_id' => isset($validated['hamlet_id']) ? (int) $validated['hamlet_id'] : null,
            'category' => $validated['category'] ?? '',
            'education_level' => $validated['education_level'] ?? '',
            'follow_up_status' => $validated['follow_up_status'] ?? '',
            'follow_up_plan' => $validated['follow_up_plan'] ?? '',
            'search' => trim((string) ($validated['search'] ?? '')),
        ]];
    }

    private function userAllowsVillage(User $user, int $villageId): bool
    {
        return match ($user->scope_type) {
            'national' => true,
            'village' => (int) $user->scope_id === $villageId,
            'district' => Village::query()->whereKey($villageId)->where('district_id', $user->scope_id)->exists(),
            'regency' => Village::query()->whereKey($villageId)->whereHas('district', fn (Builder $q) => $q->where('regency_id', $user->scope_id))->exists(),
            'province' => Village::query()->whereKey($villageId)->whereHas('district.regency', fn (Builder $q) => $q->where('province_id', $user->scope_id))->exists(),
            default => false,
        };
    }

    private function firstScopedVillage(User $user): ?Village
    {
        return Village::query()
            ->with('district.regency.province')
            ->when($user->scope_type === 'village' && $user->scope_id, fn (Builder $q) => $q->whereKey($user->scope_id))
            ->when($user->scope_type === 'district' && $user->scope_id, fn (Builder $q) => $q->where('district_id', $user->scope_id))
            ->when($user->scope_type === 'regency' && $user->scope_id, fn (Builder $q) => $q->whereHas('district', fn (Builder $d) => $d->where('regency_id', $user->scope_id)))
            ->when($user->scope_type === 'province' && $user->scope_id, fn (Builder $q) => $q->whereHas('district.regency', fn (Builder $r) => $r->where('province_id', $user->scope_id)))
            ->orderBy('name')
            ->first();
    }

    private function recordsQuery(User $user, int $villageId, array $filters, PopulationScope $scope): Builder
    {
        return OutOfSchoolChild::query()
            ->with(['resident.hamlet', 'resident.neighborhoodUnit'])
            ->where('out_of_school_children.village_id', $villageId)
            ->whereHas('resident', function (Builder $residentQuery) use ($user, $villageId, $filters, $scope): void {
                $residentQuery->where('life_status', 'ALIVE')->where('village_id', $villageId);
                $scope->applyResidents($user, $residentQuery);

                if ($filters['hamlet_id']) {
                    $residentQuery->where('hamlet_id', $filters['hamlet_id']);
                }

                if ($filters['search'] !== '') {
                    $term = '%'.$filters['search'].'%';
                    $residentQuery->where(function (Builder $sub) use ($term): void {
                        $sub->where('full_name', 'like', $term)
                            ->orWhere('nik', 'like', $term)
                            ->orWhere('family_card_number', 'like', $term);
                    });
                }
            })
            ->when($filters['category'] !== '', fn (Builder $q) => $q->where('category', $filters['category']))
            ->when($filters['category'] === '' && $filters['section'] === 'ats_records', fn (Builder $q) => $q->where('category', '!=', 'ACTIVE_SCHOOL'))
            ->when($filters['education_level'] !== '', fn (Builder $q) => $q->where('education_level', $filters['education_level']))
            ->when($filters['follow_up_status'] !== '', fn (Builder $q) => $q->where('follow_up_status', $filters['follow_up_status']))
            ->when($filters['follow_up_plan'] !== '', fn (Builder $q) => $q->where('follow_up_plan', $filters['follow_up_plan']))
            ->orderBy('education_level')
            ->orderBy('category')
            ->orderByDesc('assessed_at');
    }

    private function radarCollection(User $user, int $villageId, array $filters, PopulationScope $scope): Collection
    {
        $minBirthDate = today()->subYears(19)->addDay()->format('Y-m-d');
        $maxBirthDate = today()->subYears(5)->format('Y-m-d');

        $query = Resident::query()
            ->with(['hamlet', 'outOfSchoolChild'])
            ->where('village_id', $villageId)
            ->where('life_status', 'ALIVE')
            ->whereNotNull('birth_date')
            ->whereBetween('birth_date', [$minBirthDate, $maxBirthDate])
            ->when($filters['hamlet_id'], fn (Builder $q) => $q->where('hamlet_id', $filters['hamlet_id']))
            ->when($filters['search'] !== '', function (Builder $q) use ($filters): void {
                $term = '%'.$filters['search'].'%';
                $q->where(function (Builder $sub) use ($term): void {
                    $sub->where('full_name', 'like', $term)->orWhere('nik', 'like', $term);
                });
            });

        $scope->applyResidents($user, $query);

        return $query->orderBy('full_name')->get()
            ->map(function (Resident $resident): array {
                $record = $resident->outOfSchoolChild;
                $analysis = OutOfSchoolChild::analyzeResident($resident, $record);

                return [
                    'resident' => $resident,
                    'record' => $record,
                    'analysis' => $analysis,
                ];
            })
            ->filter(function (array $row) use ($filters): bool {
                $record = $row['record'];
                $analysis = $row['analysis'];
                $isRecordedAts = $record && $record->category !== 'ACTIVE_SCHOOL';
                $isConfirmedActive = $record && ($record->category === 'ACTIVE_SCHOOL' || $record->follow_up_status === 'RESOLVED');

                if (! (($analysis['is_mismatch'] && ! $isConfirmedActive) || $isRecordedAts)) {
                    return false;
                }

                if ($filters['education_level'] !== '' && $analysis['expected_level'] !== $filters['education_level']) {
                    return false;
                }

                return true;
            })
            ->values();
    }

    private function buildSummary(User $user, int $villageId, array $filters, PopulationScope $scope, Collection $records): array
    {
        $minBirthDate = today()->subYears(19)->addDay()->format('Y-m-d');
        $maxBirthDate = today()->subYears(5)->format('Y-m-d');

        $residentQuery = Resident::query()
            ->with(['outOfSchoolChild', 'hamlet'])
            ->where('village_id', $villageId)
            ->where('life_status', 'ALIVE')
            ->whereNotNull('birth_date')
            ->whereBetween('birth_date', [$minBirthDate, $maxBirthDate])
            ->when($filters['hamlet_id'], fn (Builder $q) => $q->where('hamlet_id', $filters['hamlet_id']));

        $scope->applyResidents($user, $residentQuery);
        $schoolAgeResidents = $residentQuery->get();

        $byLevel = [
            'PAUD' => ['label' => 'PAUD / TK', 'age_range' => '5 Tahun', 'total_age' => 0, 'radar_mismatch' => 0, 'recorded_ats' => 0],
            'SD' => ['label' => 'SD / Sederajat', 'age_range' => '6–12 Tahun', 'total_age' => 0, 'radar_mismatch' => 0, 'recorded_ats' => 0],
            'SMP' => ['label' => 'SMP / Sederajat', 'age_range' => '13–15 Tahun', 'total_age' => 0, 'radar_mismatch' => 0, 'recorded_ats' => 0],
            'SMA_SMK' => ['label' => 'SMA / SMK', 'age_range' => '16–18 Tahun', 'total_age' => 0, 'radar_mismatch' => 0, 'recorded_ats' => 0],
        ];

        $detectedTotal = 0;

        foreach ($schoolAgeResidents as $resident) {
            $record = $resident->outOfSchoolChild;
            $analysis = OutOfSchoolChild::analyzeResident($resident, $record);
            $level = $analysis['expected_level'];

            if (isset($byLevel[$level])) {
                $byLevel[$level]['total_age']++;
            }

            $isRecordedAts = $record && $record->category !== 'ACTIVE_SCHOOL';
            $isConfirmedActive = $record && ($record->category === 'ACTIVE_SCHOOL' || $record->follow_up_status === 'RESOLVED');

            if (($analysis['is_mismatch'] && ! $isConfirmedActive) || $isRecordedAts) {
                $detectedTotal++;
                if (isset($byLevel[$level])) {
                    $byLevel[$level]['radar_mismatch']++;
                }
            }
        }

        $atsOnly = $records->where('category', '!=', 'ACTIVE_SCHOOL');

        foreach ($atsOnly as $atsRecord) {
            if (isset($byLevel[$atsRecord->education_level])) {
                $byLevel[$atsRecord->education_level]['recorded_ats']++;
            }
        }

        $hamletRecap = $atsOnly
            ->groupBy(fn (OutOfSchoolChild $item) => $item->resident?->hamlet?->name ?? 'Belum Memiliki Dusun')
            ->map(fn (Collection $group, string $hamletName) => [
                'hamlet' => $hamletName,
                'total' => $group->count(),
                'never_schooled' => $group->where('category', 'NEVER_SCHOOLED')->count(),
                'dropped_out' => $group->where('category', 'DROPPED_OUT')->count(),
                'not_continuing' => $group->where('category', 'NOT_CONTINUING')->count(),
                'followed_up' => $group->whereIn('follow_up_status', ['HOME_VISIT', 'REFERRED_PKBM', 'RETURNED_FORMAL', 'RESOLVED'])->count(),
            ])
            ->sortByDesc('total')
            ->values()
            ->all();

        return [
            'school_age_total' => $schoolAgeResidents->count(),
            'detected_total' => $detectedTotal,
            'ats_total' => $atsOnly->count(),
            'never_schooled' => $atsOnly->where('category', 'NEVER_SCHOOLED')->count(),
            'dropped_out' => $atsOnly->where('category', 'DROPPED_OUT')->count(),
            'not_continuing' => $atsOnly->where('category', 'NOT_CONTINUING')->count(),
            'followed_up' => $atsOnly->whereIn('follow_up_status', ['HOME_VISIT', 'REFERRED_PKBM', 'RETURNED_FORMAL', 'RESOLVED'])->count(),
            'by_level' => $byLevel,
            'hamlet_recap' => $hamletRecap,
        ];
    }
}
