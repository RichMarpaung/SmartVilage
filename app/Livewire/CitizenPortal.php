<?php

namespace App\Livewire;

use App\Models\BirthRegistration;
use App\Models\DeathRegistration;
use App\Models\MovementRegistration;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Component;

class CitizenPortal extends Component
{
    public string $section = 'apply';

    public string $statusFilter = '';

    public function mount(string $section = 'apply'): void
    {
        abort_unless(in_array($section, ['apply', 'status', 'profile', 'help'], true), 404);
        abort_unless($this->user()->isCitizen() && $this->user()->hasPermission('pelayanan_publik.view'), 403);
        $this->section = $section;
    }

    public function render(): View
    {
        $user = $this->user()->load(['resident.village.district.regency.province', 'resident.hamlet', 'resident.neighborhoodUnit', 'resident.familyCard.head', 'resident.specialPopulationRecords' => fn ($query) => $query->activeDisability()->orderBy('classification')]);
        $resident = $user->resident;
        [$profileCompletion, $missingProfileFields] = $this->profileCompleteness($resident);

        return view('livewire.citizen-portal', [
            'account' => $user,
            'resident' => $resident,
            'familyMembers' => $resident ? $resident->newQuery()->where('family_card_number', $resident->family_card_number)->where('verification_status', 'VERIFIED')->orderByRaw("CASE WHEN family_relationship = 'HEAD' THEN 0 ELSE 1 END")->orderBy('birth_date')->get() : collect(),
            'profileCompletion' => $profileCompletion,
            'missingProfileFields' => $missingProfileFields,
            'profilePhotoUrl' => $resident?->photo_path ? route('residents.photo', $resident->uid) : null,
            'submissions' => $this->submissions(),
            'counts' => $this->counts(),
        ]);
    }

    private function profileCompleteness(mixed $resident): array
    {
        if (! $resident) {
            return [0, []];
        }

        $fields = [
            'nik' => 'NIK', 'family_card_number' => 'Nomor KK', 'full_name' => 'Nama lengkap',
            'gender' => 'Jenis kelamin', 'blood_type' => 'Golongan darah', 'birth_place' => 'Tempat lahir',
            'birth_date' => 'Tanggal lahir', 'religion' => 'Agama/kepercayaan', 'citizenship' => 'Kewarganegaraan',
            'marital_status' => 'Status perkawinan', 'family_relationship' => 'Hubungan keluarga',
            'occupation' => 'Pekerjaan', 'education' => 'Pendidikan', 'current_address' => 'Alamat',
            'village_id' => 'Desa/kelurahan', 'hamlet_id' => 'Dusun', 'neighborhood_unit_id' => 'RT/RW',
            'father_name' => 'Nama ayah', 'mother_name' => 'Nama ibu',
        ];
        $missing = collect($fields)->filter(fn (string $label, string $field) => blank($resident->{$field}))->values()->all();
        $completion = (int) round(((count($fields) - count($missing)) / count($fields)) * 100);

        return [$completion, $missing];
    }

    private function submissions(): Collection
    {
        if ($this->section !== 'status') {
            return collect();
        }

        $userId = $this->user()->id;
        $births = BirthRegistration::query()->where('submitted_by', $userId)->get()->map(fn (BirthRegistration $item) => [
            'type' => 'Kelahiran', 'number' => $item->registration_number, 'subject' => $item->child_name,
            'status' => $item->status, 'note' => $item->review_note, 'date' => $item->created_at,
            'page' => 'citizen_births',
        ]);
        $deaths = DeathRegistration::query()->where('submitted_by', $userId)->with('resident')->get()->map(fn (DeathRegistration $item) => [
            'type' => 'Kematian', 'number' => $item->registration_number, 'subject' => $item->resident?->full_name ?? 'Penduduk',
            'status' => $item->status, 'note' => $item->review_note, 'date' => $item->created_at,
            'page' => 'citizen_deaths',
        ]);
        $movements = MovementRegistration::query()->where('submitted_by', $userId)->get()->map(fn (MovementRegistration $item) => [
            'type' => 'Pindah Keluar', 'number' => $item->registration_number, 'subject' => $item->full_name,
            'status' => $item->status, 'note' => $item->review_note, 'date' => $item->created_at,
            'page' => 'citizen_movements',
        ]);

        return $births->concat($deaths)->concat($movements)
            ->when($this->statusFilter, fn (Collection $items) => $items->where('status', $this->statusFilter))
            ->sortByDesc('date')->values();
    }

    private function counts(): array
    {
        $userId = $this->user()->id;
        $queries = [BirthRegistration::query(), DeathRegistration::query(), MovementRegistration::query()];

        return [
            'total' => collect($queries)->sum(fn ($query) => (clone $query)->where('submitted_by', $userId)->count()),
            'pending' => collect($queries)->sum(fn ($query) => (clone $query)->where('submitted_by', $userId)->whereIn('status', ['PENDING', 'VERIFIED'])->count()),
            'approved' => collect($queries)->sum(fn ($query) => (clone $query)->where('submitted_by', $userId)->where('status', 'APPROVED')->count()),
            'rejected' => collect($queries)->sum(fn ($query) => (clone $query)->where('submitted_by', $userId)->where('status', 'REJECTED')->count()),
        ];
    }

    private function user(): User
    {
        return auth()->user() ?? abort(403);
    }
}
