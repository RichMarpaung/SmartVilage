<?php

namespace App\Http\Controllers;

use App\Models\Resident;
use App\Models\User;
use App\Support\SafeCsv;
use App\Support\VoterDataQuery;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VoterDataReportController extends Controller
{
    public function print(Request $request): Response
    {
        [$user, $date] = $this->context($request);
        $residents = $this->query($user, $date, $request)->with(['village', 'hamlet', 'neighborhoodUnit'])->orderBy('full_name')->get();

        return Pdf::loadView('voter-data.print', compact('residents', 'date'))
            ->setPaper('a4', 'landscape')
            ->stream("data-pemilih-potensial-{$date->format('Y-m-d')}.pdf");
    }

    public function download(Request $request): StreamedResponse
    {
        [$user, $date] = $this->context($request);
        $fileName = 'data-pemilih-potensial-'.$date->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($user, $date, $request): void {
            $stream = fopen('php://output', 'w');
            fwrite($stream, "\xEF\xBB\xBF");
            SafeCsv::write($stream, ['No', 'NIK', 'Nomor KK', 'Nama', 'Jenis Kelamin', 'Tanggal Lahir', 'Usia', 'Status Perkawinan', 'Alamat', 'Desa/Kelurahan', 'Dusun', 'RT', 'RW', 'Dasar Potensial']);
            $number = 0;
            $this->query($user, $date, $request)->with(['village', 'hamlet', 'neighborhoodUnit'])->orderBy('full_name')->chunk(500, function ($residents) use ($stream, $date, &$number): void {
                foreach ($residents as $resident) {
                    $number++;
                    SafeCsv::write($stream, [$number, $resident->nik, $resident->family_card_number, $resident->full_name, $resident->gender === 'MALE' ? 'Laki-laki' : 'Perempuan', $resident->birth_date?->format('d/m/Y'), $resident->birth_date?->diffInYears($date), $this->maritalLabel($resident->marital_status), $resident->current_address, $resident->village?->name, $resident->hamlet?->name, $resident->neighborhoodUnit?->rt, $resident->neighborhoodUnit?->rw, $this->eligibilityBasis($resident, $date)]);
                }
            });
            fclose($stream);
        }, $fileName, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function context(Request $request): array
    {
        /** @var User $user */
        $user = auth()->user() ?? abort(403);
        abort_unless($user->hasPermission('population.view') && $user->hasPermission('laporan.view') && $user->hasPermission('laporan.export'), 403);
        $validated = $request->validate([
            'election_date' => ['required', 'date'],
            'search' => ['nullable', 'string', 'max:100'],
            'gender' => ['nullable', 'in:MALE,FEMALE'],
            'basis' => ['nullable', 'in:AGE,MARRIAGE'],
        ]);

        return [$user, Carbon::parse($validated['election_date'])->startOfDay()];
    }

    private function query(User $user, Carbon $date, Request $request): Builder
    {
        $query = VoterDataQuery::make($user, $date);
        $query->when($request->string('search')->trim()->value(), function (Builder $query, string $search): void {
            $term = '%'.$search.'%';
            $query->where(fn (Builder $query) => $query->where('full_name', 'like', $term)->orWhere('nik', 'like', $term)->orWhere('family_card_number', 'like', $term));
        });
        $query->when($request->string('gender')->value(), fn (Builder $query, string $gender) => $query->where('gender', $gender));
        $cutoff = $date->copy()->subYears(17)->toDateString();
        if ($request->string('basis')->value() === 'AGE') {
            $query->whereDate('birth_date', '<=', $cutoff);
        }
        if ($request->string('basis')->value() === 'MARRIAGE') {
            $query->whereDate('birth_date', '>', $cutoff)->whereIn('marital_status', ['MARRIED', 'DIVORCED', 'WIDOWED']);
        }

        return $query;
    }

    private function eligibilityBasis(Resident $resident, Carbon $date): string
    {
        return $resident->birth_date && $resident->birth_date->lte($date->copy()->subYears(17)) ? 'Usia 17 tahun atau lebih' : 'Sudah/pernah kawin';
    }

    private function maritalLabel(?string $status): string
    {
        return ['SINGLE' => 'Belum Kawin', 'MARRIED' => 'Kawin', 'DIVORCED' => 'Cerai Hidup', 'WIDOWED' => 'Cerai Mati'][$status] ?? '-';
    }
}
