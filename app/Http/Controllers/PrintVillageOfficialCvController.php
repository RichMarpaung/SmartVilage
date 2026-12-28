<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\VillageOfficialAssignment;
use App\Support\AdministrationScope;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

class PrintVillageOfficialCvController extends Controller
{
    public function __invoke(Request $request, string $uid, AdministrationScope $scope): Response
    {
        /** @var User|null $user */
        $user = $request->user();
        abort_unless($user instanceof User && ($user->hasPermission('pemerintah_desa.view') || $user->hasPermission('aparatur_pemerintah_desa.view')), 403);

        $assignment = VillageOfficialAssignment::query()
            ->with(['village.district.regency.province', 'resident.user', 'position'])
            ->where('uid', $uid)
            ->firstOrFail();

        abort_unless($scope->allowsVillage($user, $assignment->village_id), 403);

        $systemCareer = VillageOfficialAssignment::query()
            ->with('village:id,name')
            ->where('village_id', $assignment->village_id)
            ->whereNull('village_organization_id')
            ->where(function (Builder $q) use ($assignment): void {
                if ($assignment->resident_id) {
                    $q->where('resident_id', $assignment->resident_id);
                } else {
                    $q->where('official_name', $assignment->official_name);
                }
            })
            ->orderByDesc('started_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (VillageOfficialAssignment $item) => [
                'period' => ($item->started_at?->format('Y') ?? '—').' – '.($item->ended_at ? $item->ended_at->format('Y') : 'Sekarang'),
                'role_institution' => $item->position_name.' – Pemerintah Desa '.($item->village?->name ?? ''),
            ])
            ->all();

        $systemOrgs = VillageOfficialAssignment::query()
            ->with('organization:id,name,type')
            ->where('village_id', $assignment->village_id)
            ->whereNotNull('village_organization_id')
            ->where(function (Builder $q) use ($assignment): void {
                if ($assignment->resident_id) {
                    $q->where('resident_id', $assignment->resident_id);
                } else {
                    $q->where('official_name', $assignment->official_name);
                }
            })
            ->orderByDesc('started_at')
            ->get()
            ->map(fn (VillageOfficialAssignment $item) => [
                'period' => ($item->started_at?->format('Y') ?? '—').' – '.($item->ended_at ? $item->ended_at->format('Y') : 'Sekarang'),
                'role_organization' => $item->position_name.' – '.($item->organization?->name ?? 'Lembaga Desa'),
            ])
            ->all();

        $cv = $assignment->cv_profile ?? [];
        $careerRows = array_values(array_merge($systemCareer, $cv['career_history'] ?? []));
        $orgRows = array_values(array_merge($systemOrgs, $cv['organization_history'] ?? []));
        $educationRows = $cv['education_history'] ?? [];

        $photoDataUri = null;
        $photoPath = $assignment->photo_path ?: $assignment->resident?->photo_path;
        if ($photoPath) {
            $bytes = null;
            if (Storage::disk('local')->exists($photoPath)) {
                $bytes = Storage::disk('local')->get($photoPath);
            } elseif (Storage::disk('public')->exists($photoPath)) {
                $bytes = Storage::disk('public')->get($photoPath);
            }
            if ($bytes !== null) {
                $ext = strtolower(pathinfo($photoPath, PATHINFO_EXTENSION) ?: 'jpeg');
                $mime = match ($ext) {
                    'svg' => 'image/svg+xml',
                    'png' => 'image/png',
                    'webp' => 'image/webp',
                    default => 'image/jpeg',
                };
                $photoDataUri = 'data:'.$mime.';base64,'.base64_encode($bytes);
            }
        }

        return Pdf::loadView('village-officials.cv-print', [
            'village' => $assignment->village,
            'official' => $assignment,
            'cv' => $cv,
            'educationRows' => $educationRows,
            'careerRows' => $careerRows,
            'orgRows' => $orgRows,
            'photoDataUri' => $photoDataUri,
        ])->setPaper('a4', 'portrait')->stream('cv-aparatur-'.str($assignment->official_name)->slug().'.pdf');
    }
}
