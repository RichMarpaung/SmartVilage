<?php

namespace App\Http\Controllers;

use App\Actions\RecordUserActivity;
use App\Models\FamilyCardDocument;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ShowFamilyCardDocumentController extends Controller
{
    public function __invoke(string $uid): StreamedResponse
    {
        /** @var User|null $user */
        $user = auth()->user();
        abort_unless($user?->hasPermission('population.view'), 403);

        $query = FamilyCardDocument::query()
            ->with('familyCard')
            ->where('uid', $uid)
            ->where('verification_status', 'VERIFIED');

        if ($user->activeRoleCode() !== 'super_admin') {
            $query->whereHas('familyCard', function (Builder $query) use ($user): void {
                match ($user->scope_type) {
                    'village' => $query->where('village_id', $user->scope_id),
                    'district' => $query->whereHas('village', fn (Builder $query) => $query->where('district_id', $user->scope_id)),
                    'regency' => $query->whereHas('village.district', fn (Builder $query) => $query->where('regency_id', $user->scope_id)),
                    default => $query->whereRaw('1 = 0'),
                };
            });
        }

        $document = $query->firstOrFail();
        abort_unless(Storage::disk('local')->exists($document->pdf_path), 404);
        app(RecordUserActivity::class)->handle($user, 'FAMILY_CARD_DOCUMENT_OPENED', 'Dokumen KK privat dibuka.', $document, villageId: $document->familyCard->village_id);

        return Storage::disk('local')->response(
            $document->pdf_path,
            'KK-'.$document->familyCard->number.'.pdf',
            ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline', 'Cache-Control' => 'private, no-store'],
        );
    }
}
