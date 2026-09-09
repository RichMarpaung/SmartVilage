<?php

namespace App\Http\Controllers;

use App\Actions\RecordUserActivity;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageOfficialAssignment;
use App\Support\AdministrationScope;
use App\Support\PopulationAdministrationBookData;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class PrintPopulationAdministrationBookController extends Controller
{
    private const BOOKS = [
        'induk' => 'Buku Induk Penduduk',
        'mutasi' => 'Buku Mutasi Penduduk Desa',
        'rekap' => 'Buku Rekapitulasi Jumlah Penduduk',
        'sementara' => 'Buku Penduduk Sementara',
        'ktp_kk' => 'Buku KTP dan KK',
    ];

    public function __invoke(Request $request, string $book, AdministrationScope $scope, RecordUserActivity $activity): Response
    {
        /** @var User|null $user */
        $user = $request->user();
        abort_unless(
            isset(self::BOOKS[$book])
            && $user
            && PopulationAdministrationBookData::supportsVillageWideAccess($user)
            && $user->hasPermission('administrasi_penduduk.export'),
            403,
        );

        $filters = $request->validate([
            'village_id' => ['required', 'integer', 'exists:villages,id'],
            'year' => ['required', 'integer', 'between:1900,2100'],
            'month' => ['required', 'integer', 'between:1,12'],
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(['ACTIVE', 'DEPARTED', 'CANCELLED'])],
        ]);
        $villageId = (int) $filters['village_id'];
        abort_unless($scope->allowsVillage($user, $villageId), 403);

        $village = Village::query()->with('district.regency.province')->findOrFail($villageId);
        $year = (int) $filters['year'];
        $month = (int) $filters['month'];
        $search = trim((string) ($filters['search'] ?? ''));
        $records = match ($book) {
            'mutasi' => PopulationAdministrationBookData::mutations($user, $villageId, $year, $month, $search)->get(),
            'rekap' => PopulationAdministrationBookData::recap($user, $villageId, $year, $month)?->rows ?? collect(),
            'sementara' => PopulationAdministrationBookData::visits($user, $villageId, $year, (string) ($filters['status'] ?? ''), $search)->get(),
            default => PopulationAdministrationBookData::residents($user, $villageId, $search)->get(),
        };
        if ($book === 'rekap') {
            abort_unless(PopulationAdministrationBookData::recap($user, $villageId, $year, $month), 404);
        }

        $officials = VillageOfficialAssignment::query()->with('position')
            ->where('village_id', $villageId)->where('status', 'ACTIVE')->get();
        $head = $officials->first(fn (VillageOfficialAssignment $item) => $item->position?->code === 'kepala_desa');
        $secretary = $officials->first(fn (VillageOfficialAssignment $item) => $item->position?->code === 'sekretaris_desa');

        $activity->handle($user, 'POPULATION_ADMINISTRATION_BOOK_PRINTED', self::BOOKS[$book].' dicetak.', null, null, [
            'book' => $book, 'village_id' => $villageId, 'year' => $year, 'month' => $month, 'row_count' => $records->count(),
        ], $villageId);

        $paper = $book === 'rekap' ? 'a3' : 'a4';

        return Pdf::loadView('population-administration-books.print', compact(
            'book', 'records', 'village', 'year', 'month', 'head', 'secretary'
        ))->setPaper($paper, 'landscape')->stream(str(self::BOOKS[$book].'-'.$village->name.'-'.$year)->slug().'.pdf');
    }
}
