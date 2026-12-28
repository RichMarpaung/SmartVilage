<?php

namespace App\Http\Controllers;

use App\Actions\RecordUserActivity;
use App\Models\CustomaryLeader;
use App\Models\PoliticalParty;
use App\Models\PoliticalPartyCadre;
use App\Models\User;
use App\Models\Village;
use App\Support\AdministrationScope;
use App\Support\LocalTime;
use App\Support\SafeCsv;
use App\Support\SensitiveData;
use App\Support\VillageOfficerIdentity;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PoliticsAndCustomsReportController extends Controller
{
    public function print(Request $request, AdministrationScope $scope, RecordUserActivity $activity): Response
    {
        [$user, $village, $filters] = $this->resolveContext($request, $scope);

        $parties = collect();
        $cadres = collect();
        $customLeaders = collect();
        $selectedParty = null;

        if (in_array($filters['section'], ['all', 'politics'], true)) {
            $partiesQuery = $this->partiesQuery($user, $village->id, $filters, $scope);
            $parties = $partiesQuery->get();

            if ($filters['party_id']) {
                $selectedParty = $parties->firstWhere('id', $filters['party_id']);
            }

            $cadresQuery = $this->cadresQuery($user, $village->id, $filters, $scope);
            $cadres = $cadresQuery->get();
        }

        if (in_array($filters['section'], ['all', 'customs'], true)) {
            $customLeaders = $this->customsQuery($user, $village->id, $filters, $scope)->get();
        }

        if (($parties->count() + $cadres->count() + $customLeaders->count()) > 1500) {
            abort(422, 'Laporan PDF melebihi 1.500 baris. Gunakan filter atau unduh dalam format CSV.');
        }

        $head = VillageOfficerIdentity::forRole($village->id, 'kepala_desa');
        $secretary = VillageOfficerIdentity::forRole($village->id, 'sekretaris_desa');

        $summary = [
            'parties_total' => $parties->count(),
            'parties_active' => $parties->where('status', 'ACTIVE')->count(),
            'cadres_total' => $cadres->count(),
            'cadres_active' => $cadres->where('status', 'ACTIVE')->count(),
            'customs_total' => $customLeaders->count(),
            'customs_active' => $customLeaders->where('status', 'ACTIVE')->count(),
            'institutions_total' => $customLeaders->pluck('customary_institution')->filter()->unique()->count(),
        ];

        $activity->handle(
            $user,
            'POLITICS_CUSTOMS_REPORT_PRINTED',
            'Laporan politik dan adat dicetak.',
            $village,
            null,
            ['section' => $filters['section'], 'party_id' => $filters['party_id']],
            $village->id,
        );

        $slug = str($village->name)->slug();
        $filename = match ($filters['section']) {
            'politics' => $selectedParty
                ? 'laporan-kader-'.str($selectedParty->name)->slug().'-'.$slug.'.pdf'
                : 'laporan-partai-politik-'.$slug.'.pdf',
            'customs' => 'laporan-ketua-pemangku-adat-'.$slug.'.pdf',
            default => 'laporan-politik-dan-adat-'.$slug.'.pdf',
        };

        return Pdf::loadView('politics-and-customs.print', [
            'village' => $village,
            'section' => $filters['section'],
            'selectedParty' => $selectedParty,
            'parties' => $parties,
            'cadres' => $cadres,
            'customLeaders' => $customLeaders,
            'summary' => $summary,
            'filters' => $filters,
            'head' => $head,
            'secretary' => $secretary,
            'printedAt' => LocalTime::format(now()),
        ])->setPaper('a4', 'landscape')->stream($filename);
    }

    public function download(Request $request, AdministrationScope $scope, RecordUserActivity $activity): StreamedResponse
    {
        [$user, $village, $filters] = $this->resolveContext($request, $scope);

        $activity->handle(
            $user,
            'POLITICS_CUSTOMS_REPORT_EXPORTED',
            'Laporan politik dan adat diekspor ke CSV.',
            $village,
            null,
            ['section' => $filters['section'], 'party_id' => $filters['party_id']],
            $village->id,
        );

        $slug = str($village->name)->slug();
        $filename = match ($filters['section']) {
            'politics' => 'laporan-partai-politik-'.$slug.'.csv',
            'customs' => 'laporan-ketua-pemangku-adat-'.$slug.'.csv',
            default => 'laporan-politik-dan-adat-'.$slug.'.csv',
        };

        return response()->streamDownload(function () use ($user, $village, $filters, $scope): void {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM so Microsoft Excel detects UTF-8 automatically.
            fwrite($out, "\xEF\xBB\xBF");

            if (in_array($filters['section'], ['all', 'politics'], true)) {
                SafeCsv::write($out, ['=== PARTAI POLITIK ===']);
                SafeCsv::write($out, [
                    'No',
                    'Nama Partai Politik',
                    'Singkatan',
                    'No. SK / Registrasi',
                    'Ketua DPC / Ranting',
                    'Alamat Sekretariat',
                    'Jumlah Kader',
                    'Status',
                    'Catatan',
                ]);

                $partyIndex = 1;
                foreach ($this->partiesQuery($user, $village->id, $filters, $scope)->get() as $party) {
                    SafeCsv::write($out, [
                        $partyIndex++,
                        $party->name,
                        $party->abbreviation ?? '',
                        $party->registration_number ?? '',
                        $party->chairperson_name ?? '',
                        $party->secretariat_address ?? '',
                        $party->cadres_count,
                        PoliticalParty::STATUSES[$party->status] ?? $party->status,
                        $party->notes ?? '',
                    ]);
                }

                SafeCsv::write($out, []);
                SafeCsv::write($out, ['=== KADER & PENGURUS PARTAI POLITIK ===']);
                SafeCsv::write($out, [
                    'No',
                    'Partai Politik',
                    'Nama Kader',
                    'NIK (Disamarkan)',
                    'Sumber Data',
                    'Jabatan / Peran',
                    'No. KTA',
                    'Tanggal Bergabung',
                    'Dokumen SK',
                    'Status',
                    'Catatan',
                ]);

                $cadreIndex = 1;
                foreach ($this->cadresQuery($user, $village->id, $filters, $scope)->get() as $cadre) {
                    $nik = $cadre->displayNik();
                    SafeCsv::write($out, [
                        $cadreIndex++,
                        $cadre->party?->name ?? '-',
                        $cadre->displayName(),
                        $nik ? SensitiveData::maskIdentifier($nik) : '',
                        $cadre->is_manual_entry ? 'Input Manual' : 'Data Penduduk',
                        PoliticalPartyCadre::ROLES[$cadre->role] ?? $cadre->role,
                        $cadre->kta_number ?? '',
                        $cadre->joined_at?->format('Y-m-d') ?? '',
                        $cadre->sk_document_path ? 'Tersedia' : 'Belum Ada',
                        PoliticalPartyCadre::STATUSES[$cadre->status] ?? $cadre->status,
                        $cadre->notes ?? '',
                    ]);
                }
            }

            if ($filters['section'] === 'all') {
                SafeCsv::write($out, []);
            }

            if (in_array($filters['section'], ['all', 'customs'], true)) {
                SafeCsv::write($out, ['=== KETUA ADAT & PEMANGKU ADAT ===']);
                SafeCsv::write($out, [
                    'No',
                    'Nama',
                    'NIK (Disamarkan)',
                    'Sumber Data',
                    'Jabatan Adat',
                    'Lembaga / Suku Adat',
                    'No. SK Pengukuhan',
                    'Tanggal Pengukuhan',
                    'Akhir Masa Bakti',
                    'Status',
                    'Catatan',
                ]);

                $customIndex = 1;
                foreach ($this->customsQuery($user, $village->id, $filters, $scope)->get() as $leader) {
                    $nik = $leader->displayNik();
                    SafeCsv::write($out, [
                        $customIndex++,
                        $leader->displayName(),
                        $nik ? SensitiveData::maskIdentifier($nik) : '',
                        $leader->is_manual_entry ? 'Input Manual' : 'Data Penduduk',
                        $leader->positionLabel(),
                        $leader->customary_institution,
                        $leader->decree_number ?? '',
                        $leader->appointed_at?->format('Y-m-d') ?? '',
                        $leader->term_end_at?->format('Y-m-d') ?? '',
                        CustomaryLeader::STATUSES[$leader->status] ?? $leader->status,
                        $leader->notes ?? '',
                    ]);
                }
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @return array{0: User, 1: Village, 2: array<string, mixed>}
     */
    private function resolveContext(Request $request, AdministrationScope $scope): array
    {
        /** @var User|null $user */
        $user = $request->user();
        abort_unless($user instanceof User && ! $user->isCitizen(), 403);

        $validated = $request->validate([
            'village_id' => ['nullable', 'integer', 'exists:villages,id'],
            'section' => ['nullable', 'in:all,politics,customs'],
            'party_id' => ['nullable', 'integer'],
            'status' => ['nullable', 'in:ACTIVE,INACTIVE'],
            'position' => ['nullable', 'in:'.implode(',', array_keys(CustomaryLeader::POSITIONS))],
            'search' => ['nullable', 'string', 'max:120'],
        ]);

        $villageId = isset($validated['village_id'])
            ? (int) $validated['village_id']
            : ($user->scope_type === 'village' && $user->scope_id ? (int) $user->scope_id : 0);

        if ($villageId > 0) {
            abort_unless($scope->allowsVillage($user, $villageId), 403);
            $village = Village::with('district.regency.province')->findOrFail($villageId);
        } else {
            $village = $scope->apply($user, Village::query()->with('district.regency.province'), 'id')->first();
            abort_unless($village instanceof Village, 422, 'Cakupan desa tidak ditemukan.');
        }

        return [$user, $village, [
            'section' => $validated['section'] ?? 'all',
            'party_id' => isset($validated['party_id']) ? (int) $validated['party_id'] : null,
            'status' => $validated['status'] ?? '',
            'position' => $validated['position'] ?? '',
            'search' => trim((string) ($validated['search'] ?? '')),
        ]];
    }

    private function partiesQuery(User $user, int $villageId, array $filters, AdministrationScope $scope): Builder
    {
        return $scope->apply($user, PoliticalParty::query(), 'village_id')
            ->where('village_id', $villageId)
            ->withCount('cadres')
            ->when($filters['party_id'], fn (Builder $q) => $q->whereKey($filters['party_id']))
            ->when($filters['section'] === 'politics' && $filters['status'] !== '', fn (Builder $q) => $q->where('status', $filters['status']))
            ->when($filters['section'] === 'politics' && $filters['search'] !== '', function (Builder $q) use ($filters): void {
                $term = '%'.$filters['search'].'%';
                $q->where(function (Builder $sub) use ($term): void {
                    $sub->where('name', 'like', $term)
                        ->orWhere('abbreviation', 'like', $term)
                        ->orWhere('chairperson_name', 'like', $term)
                        ->orWhere('secretariat_address', 'like', $term);
                });
            })
            ->orderByDesc('cadres_count')
            ->orderBy('name');
    }

    private function cadresQuery(User $user, int $villageId, array $filters, AdministrationScope $scope): Builder
    {
        return $scope->apply($user, PoliticalPartyCadre::query(), 'village_id')
            ->where('village_id', $villageId)
            ->with(['party:id,name,abbreviation,status', 'resident:id,full_name,nik'])
            ->when($filters['party_id'], fn (Builder $q) => $q->where('political_party_id', $filters['party_id']))
            ->when($filters['section'] === 'politics' && $filters['status'] !== '', fn (Builder $q) => $q->where('status', $filters['status']))
            ->when($filters['section'] === 'politics' && $filters['search'] !== '' && ! $filters['party_id'], function (Builder $q) use ($filters): void {
                $term = '%'.$filters['search'].'%';
                $q->whereHas('party', function (Builder $sub) use ($term): void {
                    $sub->where('name', 'like', $term)
                        ->orWhere('abbreviation', 'like', $term)
                        ->orWhere('chairperson_name', 'like', $term)
                        ->orWhere('secretariat_address', 'like', $term);
                });
            })
            ->orderBy('political_party_id')
            ->orderBy('id');
    }

    private function customsQuery(User $user, int $villageId, array $filters, AdministrationScope $scope): Builder
    {
        return $scope->apply($user, CustomaryLeader::query(), 'village_id')
            ->where('village_id', $villageId)
            ->with('resident:id,full_name,nik')
            ->when($filters['section'] === 'customs' && $filters['position'] !== '', fn (Builder $q) => $q->where('position', $filters['position']))
            ->when($filters['section'] === 'customs' && $filters['status'] !== '', fn (Builder $q) => $q->where('status', $filters['status']))
            ->when($filters['section'] === 'customs' && $filters['search'] !== '', function (Builder $q) use ($filters): void {
                $term = '%'.$filters['search'].'%';
                $q->where(function (Builder $sub) use ($term): void {
                    $sub->where('customary_institution', 'like', $term)
                        ->orWhere('decree_number', 'like', $term)
                        ->orWhere('manual_name', 'like', $term)
                        ->orWhere('custom_position', 'like', $term)
                        ->orWhereHas('resident', fn (Builder $r) => $r->where('full_name', 'like', $term)->orWhere('nik', 'like', $term));
                });
            })
            ->orderBy('customary_institution')
            ->orderBy('position')
            ->orderBy('id');
    }
}
