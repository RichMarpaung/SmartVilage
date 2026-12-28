<?php

namespace App\Http\Controllers;

use App\Models\AgricultureAssistanceApplication;
use App\Models\User;
use App\Support\AgricultureScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ShowAgricultureApplicationDocumentController extends Controller
{
    public function __invoke(Request $request, string $uid, string $type, AgricultureScope $scope): BinaryFileResponse
    {
        /** @var User|null $user */
        $user = $request->user();
        abort_unless($user && $user->hasPermission('pertanian.view'), 403);
        abort_unless(in_array($type, ['proposal', 'supporting'], true), 404);

        $application = AgricultureAssistanceApplication::query()
            ->where('uid', $uid)
            ->whereHas('program', fn ($q) => $q->whereIn('village_id', $scope->villages($user)->select('villages.id')))
            ->firstOrFail();

        $path = $type === 'proposal' ? $application->proposal_document_path : $application->supporting_document_path;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        $filename = $type === 'proposal'
            ? ($application->proposal_document_name ?: basename($path))
            : ($application->supporting_document_name ?: basename($path));

        return response()->file(Storage::disk('local')->path($path), [
            'Content-Disposition' => 'inline; filename="'.addslashes($filename).'"',
        ]);
    }
}
