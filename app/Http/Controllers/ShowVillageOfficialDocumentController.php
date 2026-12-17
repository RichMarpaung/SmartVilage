<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\VillageOfficialAssignment;
use App\Support\AdministrationScope;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ShowVillageOfficialDocumentController extends Controller
{
    public function __invoke(string $uid, string $type, AdministrationScope $scope): StreamedResponse
    {
        /** @var User|null $user */
        $user = auth()->user();
        abort_unless(
            $user && ($user->hasPermission('pemerintah_desa.view') || $user->hasPermission('aparatur_pemerintah_desa.view')),
            403
        );
        abort_unless(in_array($type, ['appointment', 'dismissal'], true), 404);

        $assignment = VillageOfficialAssignment::query()->where('uid', $uid)->firstOrFail();
        abort_unless($scope->allowsVillage($user, (int) $assignment->village_id), 403);

        $path = $type === 'appointment'
            ? $assignment->appointment_document_path
            : $assignment->dismissal_document_path;

        abort_unless($path && Storage::disk('local')->exists($path), 404);

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $contentType = match ($extension) {
            'pdf' => 'application/pdf',
            'webp' => 'image/webp',
            'png' => 'image/png',
            'avif' => 'image/avif',
            default => 'image/jpeg',
        };

        return Storage::disk('local')->response($path, basename($path), [
            'Content-Type' => $contentType,
            'Cache-Control' => 'private, max-age=86400, stale-while-revalidate=3600',
            'Content-Disposition' => 'inline',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
