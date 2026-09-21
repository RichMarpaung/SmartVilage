<?php

namespace App\Http\Controllers;

use App\Models\SocialAssistanceApplication;
use App\Models\User;
use App\Models\Village;
use App\Support\SafeCsv;
use App\Support\SocialAssistanceCatalog;
use App\Support\SocialAssistanceScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SocialAssistanceReportController extends Controller
{
    public function print(Request $request, SocialAssistanceScope $scope)
    {
        [$village, $rows] = $this->data($request, $scope);

        return view('social-assistance.print', ['village' => $village, 'rows' => $rows, 'catalog' => SocialAssistanceCatalog::all(), 'generatedAt' => now()]);
    }

    public function csv(Request $request, SocialAssistanceScope $scope): StreamedResponse
    {
        [$village, $rows] = $this->data($request, $scope);

        return response()->streamDownload(function () use ($rows): void {
            $out = fopen('php://output', 'wb');
            SafeCsv::write($out, ['Program', 'Periode', 'Nomor KK', 'Penerima', 'Jenis', 'Status', 'Nilai Diajukan', 'Nilai Disetujui', 'Nilai Disalurkan']);
            foreach ($rows as $row) {
                SafeCsv::write($out, [$row->program->name, $row->program->period_label, $row->familyCard->number, $row->resident?->full_name ?? $row->familyCard->head?->full_name, $row->recipient_type, SocialAssistanceCatalog::APPLICATION_STATUSES[$row->status] ?? $row->status, $row->requested_value, $row->approved_value, $row->distributed_value ?? 0]);
            }
            fclose($out);
        }, 'laporan-bansos-'.$village->uid.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function data(Request $request, SocialAssistanceScope $scope): array
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->hasPermission('bansos.export'), 403);
        $villageId = (int) $request->validate(['village_id' => ['required', 'integer', 'exists:villages,id']])['village_id'];
        abort_unless($scope->allowsVillage($user, $villageId), 403);
        $village = Village::query()->findOrFail($villageId);
        $rows = $scope->apply($user, SocialAssistanceApplication::query())
            ->whereHas('program', fn (Builder $query) => $query->where('village_id', $villageId))
            ->with(['program', 'familyCard.head', 'resident'])->withSum('activeDistributions as distributed_value', 'value')
            ->orderBy('social_assistance_program_id')->orderBy('id')->get();

        return [$village, $rows];
    }
}
