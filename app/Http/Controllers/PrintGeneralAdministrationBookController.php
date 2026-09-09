<?php

namespace App\Http\Controllers;

use App\Actions\RecordUserActivity;
use App\Models\ExpeditionRegisterEntry;
use App\Models\GeneralAgendaEntry;
use App\Models\PromulgationRegisterEntry;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageOfficialAssignment;
use App\Support\AdministrationScope;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PrintGeneralAdministrationBookController extends Controller
{
    public function __invoke(Request $request, string $book, AdministrationScope $scope, RecordUserActivity $activity): Response
    {
        /** @var User|null $user */ $user = $request->user();
        $permissions = ['agenda' => 'buku_agenda.export', 'expedition' => 'buku_ekspedisi.export', 'promulgation' => 'buku_lembaran_berita.export'];
        abort_unless(isset($permissions[$book]) && $user?->hasPermission($permissions[$book]), 403);
        $filters = $request->validate([
            'village_id' => ['required', 'integer', 'exists:villages,id'],
            'year' => ['required', 'integer', 'between:1900,2100'],
            'search' => ['nullable', 'string', 'max:255'],
        ]);
        $villageId = (int) $filters['village_id'];
        abort_unless($scope->allowsVillage($user, $villageId), 403);
        $village = Village::with('district.regency.province')->findOrFail($villageId);
        $term = '%'.trim((string) ($filters['search'] ?? '')).'%';
        $year = (int) $filters['year'];

        $records = match ($book) {
            'agenda' => $scope->apply($user, GeneralAgendaEntry::query(), 'general_agenda_entries.village_id')
                ->with(['incomingLetter', 'outgoingLetter'])->where('village_id', $villageId)->where('year', $year)
                ->when($filters['search'] ?? null, fn (Builder $q) => $q->where(fn (Builder $nested) => $nested
                    ->whereHas('incomingLetter', fn (Builder $letter) => $letter->where(fn (Builder $search) => $search->where('letter_number', 'like', $term)->orWhere('subject', 'like', $term)->orWhere('sender_name', 'like', $term)->orWhere('sender_institution', 'like', $term)))
                    ->orWhereHas('outgoingLetter', fn (Builder $letter) => $letter->where(fn (Builder $search) => $search->where('letter_number', 'like', $term)->orWhere('subject', 'like', $term)->orWhere('recipient_name', 'like', $term)->orWhere('recipient_institution', 'like', $term)))))
                ->orderBy('sequence')->get(),
            'expedition' => $scope->apply($user, ExpeditionRegisterEntry::query(), 'expedition_register_entries.village_id')
                ->with('distribution.outgoingLetter')->where('village_id', $villageId)->where('year', $year)
                ->when($filters['search'] ?? null, fn (Builder $q) => $q->whereHas('distribution.outgoingLetter', fn (Builder $letter) => $letter->where(fn (Builder $search) => $search->where('letter_number', 'like', $term)->orWhere('subject', 'like', $term)->orWhere('recipient_name', 'like', $term)->orWhere('recipient_institution', 'like', $term))))
                ->orderBy('sequence')->get(),
            'promulgation' => $scope->apply($user, PromulgationRegisterEntry::query(), 'promulgation_register_entries.village_id')
                ->with('regulation')->where('village_id', $villageId)->where('year', $year)
                ->when($filters['search'] ?? null, fn (Builder $q) => $q->whereHas('regulation', fn (Builder $regulation) => $regulation->where(fn (Builder $search) => $search->where('regulation_number', 'like', $term)->orWhere('title', 'like', $term))))
                ->orderBy('sequence')->get(),
        };

        $officials = VillageOfficialAssignment::with('position')->where('village_id', $villageId)->where('status', 'ACTIVE')->get();
        $head = $officials->first(fn ($item) => $item->position?->code === 'kepala_desa');
        $secretary = $officials->first(fn ($item) => $item->position?->code === 'sekretaris_desa');
        $labels = ['agenda' => 'Buku Agenda', 'expedition' => 'Buku Ekspedisi', 'promulgation' => 'Buku Lembaran Desa dan Berita Desa'];
        $activity->handle($user, 'GENERAL_ADMINISTRATION_BOOK_PRINTED', $labels[$book].' dicetak.', null, null, ['book' => $book, 'village_id' => $villageId, 'year' => $year, 'row_count' => $records->count()], $villageId);

        return Pdf::loadView('general-administration-books.print', compact('book', 'records', 'village', 'year', 'head', 'secretary'))
            ->setPaper('a4', 'landscape')->stream(str($labels[$book].'-'.$village->name.'-'.$year)->slug().'.pdf');
    }
}
