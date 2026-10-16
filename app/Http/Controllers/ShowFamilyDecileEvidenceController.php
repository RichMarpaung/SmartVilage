<?php

namespace App\Http\Controllers;

use App\Actions\RecordUserActivity;
use App\Models\FamilyDecileRecord;
use App\Models\User;
use App\Support\PopulationScope;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ShowFamilyDecileEvidenceController extends Controller
{
    public function __invoke(string $uid): StreamedResponse
    {
        /** @var User|null $user */
        $user = auth()->user();
        abort_unless($user?->hasPermission('population.view'), 403);

        $record = FamilyDecileRecord::query()->with('familyCard')->where('uid', $uid)->firstOrFail();
        abort_unless(app(PopulationScope::class)->allowsFamilyCard($user, $record->familyCard), 403);
        abort_unless(Storage::disk('local')->exists($record->evidence_path), 404);

        app(RecordUserActivity::class)->handle($user, 'FAMILY_DECILE_EVIDENCE_OPENED', 'Bukti desil keluarga dibuka.', $record, villageId: $record->familyCard->village_id);

        return Storage::disk('local')->response(
            $record->evidence_path,
            'bukti-desil-'.$record->uid.'.pdf',
            ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline', 'Cache-Control' => 'private, no-store'],
        );
    }
}
