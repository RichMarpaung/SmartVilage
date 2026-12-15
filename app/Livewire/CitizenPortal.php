<?php

namespace App\Livewire;

use App\Actions\ManageOutgoingLetter;
use App\Livewire\Concerns\ManagesCitizenAccountSettings;
use App\Models\BirthRegistration;
use App\Models\DeathRegistration;
use App\Models\MovementRegistration;
use App\Models\OutgoingLetter;
use App\Models\Resident;
use App\Models\User;
use App\Support\LocalTime;
use App\Support\PopulationData;
use App\Support\PublicServiceCatalog;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class CitizenPortal extends Component
{
    use ManagesCitizenAccountSettings;

    public string $section = 'services';

    public string $statusFilter = '';

    public bool $orderModalOpen = false;

    public ?string $orderServiceCode = null;

    public ?int $orderResidentId = null;

    public string $orderPurpose = '';

    public string $orderNotes = '';

    public array $orderSpecific = [];

    public bool $detailModalOpen = false;

    public ?array $detailItem = null;

    public ?string $serviceNotice = null;

    public ?string $serviceError = null;

    public function mount(string $section = 'services'): void
    {
        abort_unless(in_array($section, ['services', 'apply', 'status', 'profile', 'help'], true), 404);
        abort_unless($this->user()->isCitizen() && $this->user()->hasPermission('pelayanan_publik.view'), 403);
        $this->section = $section;
        $this->initAccountSettings();

        if (session()->has('citizen_service_notice')) {
            $this->serviceNotice = (string) session('citizen_service_notice');
        }
    }

    public function render(): View
    {
        $user = $this->user()->load(['resident.village.district.regency.province', 'resident.hamlet', 'resident.neighborhoodUnit', 'resident.familyCard.head', 'resident.specialPopulationRecords' => fn ($query) => $query->activeDisability()->orderBy('classification')]);
        $resident = $user->resident;
        [$profileCompletion, $missingProfileFields] = PopulationData::profileCompleteness($resident);

        return view('livewire.citizen-portal', [
            'account' => $user,
            'resident' => $resident,
            'familyMembers' => $resident ? $resident->newQuery()->where('family_card_number', $resident->family_card_number)->where('verification_status', 'VERIFIED')->orderByRaw("CASE family_relationship WHEN 'HEAD' THEN 0 WHEN 'HUSBAND' THEN 1 WHEN 'WIFE' THEN 2 WHEN 'CHILD' THEN 3 WHEN 'ADOPTED_CHILD' THEN 4 ELSE 5 END")->orderBy('birth_date')->get() : collect(),
            'profileCompletion' => $profileCompletion,
            'missingProfileFields' => $missingProfileFields,
            'profilePhotoUrl' => $resident?->photo_path ? route('residents.photo', $resident->uid) : null,
            'submissions' => $this->submissions(),
            'counts' => $this->counts(),
            'availableServices' => $this->availableServices(),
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
        if (! in_array($this->section, ['status', 'services', 'apply'], true)) {
            return collect();
        }

        $userId = $this->user()->id;
        $residentId = $this->user()->resident_id;

        $births = BirthRegistration::query()->where('submitted_by', $userId)->get()->map(fn (BirthRegistration $item) => [
            'uid' => $item->uid, 'kind' => 'CIVIL',
            'type' => 'Kelahiran', 'number' => $item->registration_number, 'subject' => $item->child_name,
            'status' => $item->status, 'note' => $item->review_note, 'date' => $item->created_at,
            'page' => 'citizen_births',
        ]);
        $deaths = DeathRegistration::query()->where('submitted_by', $userId)->with('resident')->get()->map(fn (DeathRegistration $item) => [
            'uid' => $item->uid, 'kind' => 'CIVIL',
            'type' => 'Kematian', 'number' => $item->registration_number, 'subject' => $item->resident?->full_name ?? 'Penduduk',
            'status' => $item->status, 'note' => $item->review_note, 'date' => $item->created_at,
            'page' => 'citizen_deaths',
        ]);
        $movements = MovementRegistration::query()->where('submitted_by', $userId)->get()->map(fn (MovementRegistration $item) => [
            'uid' => $item->uid, 'kind' => 'CIVIL',
            'type' => 'Pindah Keluar', 'number' => $item->registration_number, 'subject' => $item->full_name,
            'status' => $item->status, 'note' => $item->review_note, 'date' => $item->created_at,
            'page' => 'citizen_movements',
        ]);

        $letterTypes = array_unique(array_merge(['SKTM', 'DOMICILE', 'KTP_REQUEST', 'KK_REQUEST', 'BUSINESS', 'HEIR', 'MARRIAGE_INTRO'], PublicServiceCatalog::codes()));

        $letters = OutgoingLetter::query()
            ->where(function ($q) use ($userId, $residentId) {
                $q->where('created_by', $userId)
                    ->when($residentId, fn ($sub) => $sub->orWhere('resident_id', $residentId));
            })
            ->whereIn('letter_type', $letterTypes)
            ->get()
            ->map(fn (OutgoingLetter $item) => [
                'uid' => $item->uid,
                'kind' => 'OUTGOING',
                'type' => PublicServiceCatalog::nameFor($item->letter_type),
                'number' => $item->letter_number ?: 'Menunggu nomor resmi',
                'subject' => $item->recipient_name,
                'status' => $item->serviceStatus(),
                'raw_status' => $item->status,
                'note' => $item->revision_note,
                'date' => $item->created_at,
                'page' => PublicServiceCatalog::find($item->letter_type)['citizen_page'] ?? 'citizen_sktm',
                'print_url' => route('outgoing-letters.print', $item->uid),
            ]);

        return $births->concat($deaths)->concat($movements)->concat($letters)
            ->when($this->statusFilter, fn (Collection $items) => $items->where('status', $this->statusFilter))
            ->sortByDesc('date')->values();
    }

    private function counts(): array
    {
        $userId = $this->user()->id;
        $residentId = $this->user()->resident_id;

        $registrations = [BirthRegistration::query(), DeathRegistration::query(), MovementRegistration::query()];
        $regTotal = collect($registrations)->sum(fn ($query) => (clone $query)->where('submitted_by', $userId)->count());
        $regPending = collect($registrations)->sum(fn ($query) => (clone $query)->where('submitted_by', $userId)->whereIn('status', ['PENDING', 'VERIFIED'])->count());
        $regApproved = collect($registrations)->sum(fn ($query) => (clone $query)->where('submitted_by', $userId)->where('status', 'APPROVED')->count());
        $regRejected = collect($registrations)->sum(fn ($query) => (clone $query)->where('submitted_by', $userId)->where('status', 'REJECTED')->count());

        $letterTypes = array_unique(array_merge(['SKTM', 'DOMICILE', 'KTP_REQUEST', 'KK_REQUEST', 'BUSINESS', 'HEIR', 'MARRIAGE_INTRO'], PublicServiceCatalog::codes()));

        $letters = OutgoingLetter::query()
            ->where(function ($q) use ($userId, $residentId) {
                $q->where('created_by', $userId)
                    ->when($residentId, fn ($sub) => $sub->orWhere('resident_id', $residentId));
            })
            ->whereIn('letter_type', $letterTypes)
            ->get();

        $letterPending = $letters->filter(fn ($l) => in_array($l->serviceStatus(), ['PENDING', 'VERIFIED'], true))->count();
        $letterApproved = $letters->filter(fn ($l) => $l->serviceStatus() === 'APPROVED')->count();
        $letterRejected = $letters->filter(fn ($l) => $l->serviceStatus() === 'REJECTED')->count();

        return [
            'total' => $regTotal + $letters->count(),
            'pending' => $regPending + $letterPending,
            'approved' => $regApproved + $letterApproved,
            'rejected' => $regRejected + $letterRejected,
        ];
    }

    public function availableServices(): array
    {
        $services = [];
        $civil = [
            ['code' => 'BIRTH', 'page' => 'citizen_births', 'title' => 'Surat Kelahiran', 'category' => 'Pencatatan Sipil', 'category_key' => 'pencatatan_sipil', 'desc' => 'Pelaporan kelahiran anak dan penerbitan surat keterangan kelahiran resmi.', 'icon' => 'spark', 'tone' => 'bg-emerald-50 text-emerald-600'],
            ['code' => 'DEATH', 'page' => 'citizen_deaths', 'title' => 'Surat Kematian', 'category' => 'Pencatatan Sipil', 'category_key' => 'pencatatan_sipil', 'desc' => 'Pelaporan peristiwa kematian anggota keluarga dalam KK dan akta kematian.', 'icon' => 'file', 'tone' => 'bg-rose-50 text-rose-600'],
            ['code' => 'MOVEMENT', 'page' => 'citizen_movements', 'title' => 'Surat Pindah Keluar', 'category' => 'Pencatatan Sipil', 'category_key' => 'pencatatan_sipil', 'desc' => 'Permohonan surat keterangan pindah WNI domisili antar wilayah.', 'icon' => 'arrow-right', 'tone' => 'bg-sky-50 text-sky-600'],
        ];

        foreach (PublicServiceCatalog::all() as $item) {
            $services[] = [
                'number' => $item['number'],
                'code' => $item['code'],
                'page' => $item['citizen_page'],
                'title' => $item['name'],
                'category' => $item['category'],
                'category_key' => $item['category_key'],
                'desc' => $item['description'],
                'icon' => $item['icon'],
                'tone' => match($item['category_key']) {
                    'keterangan' => 'bg-emerald-50 text-emerald-600',
                    'pengantar' => 'bg-sky-50 text-sky-600',
                    'pernyataan' => 'bg-amber-50 text-amber-600',
                    'kuasa' => 'bg-purple-50 text-purple-600',
                    default => 'bg-stone-50 text-stone-600',
                },
            ];
        }

        return array_merge($civil, $services);
    }

    public function openOrderModal(string $serviceCode): void
    {
        abort_unless($this->user()->isCitizen() && $this->user()->hasPermission('pelayanan_publik.create'), 403);
        abort_unless(PublicServiceCatalog::find($serviceCode), 404);

        $resident = $this->user()->resident;
        if (! $resident) {
            $this->serviceError = 'Akun belum terhubung dengan Data Penduduk. Hubungi operator desa terlebih dahulu.';

            return;
        }

        $this->orderServiceCode = $serviceCode;
        $this->orderResidentId = $resident->id;
        $this->orderPurpose = '';
        $this->orderNotes = '';
        $this->orderSpecific = [];
        $this->serviceError = null;
        $this->resetValidation();
        $this->orderModalOpen = true;
    }

    public function closeOrderModal(): void
    {
        $this->orderModalOpen = false;
        $this->orderServiceCode = null;
        $this->serviceError = null;
        $this->resetValidation();
    }

    public function submitCitizenOrder(ManageOutgoingLetter $action): void
    {
        abort_unless($this->user()->isCitizen() && $this->user()->hasPermission('pelayanan_publik.create'), 403);

        $citizenResident = $this->user()->resident;
        if (! $citizenResident) {
            $this->serviceError = 'Akun belum terhubung dengan Data Penduduk.';

            return;
        }

        $rules = [
            'orderServiceCode' => ['required', 'string'],
            'orderResidentId' => ['required', 'integer'],
            'orderPurpose' => ['required', 'string', 'min:5', 'max:500'],
            'orderNotes' => ['nullable', 'string', 'max:1000'],
        ];

        if ($this->orderServiceCode === 'SKTM') {
            $rules['orderSpecific.economic_condition'] = ['required', 'string', 'min:5', 'max:1000'];
            $rules['orderSpecific.supporting_reference'] = ['required', 'string', 'min:5', 'max:1000'];
        }

        $this->validate($rules);

        $targetResident = Resident::query()
            ->where('village_id', $citizenResident->village_id)
            ->where('family_card_number', $citizenResident->family_card_number)
            ->where('life_status', 'ALIVE')
            ->find($this->orderResidentId);

        if (! $targetResident) {
            $this->serviceError = 'Pemohon harus merupakan anggota keluarga pada Kartu Keluarga yang sama.';

            return;
        }

        $serviceCode = (string) $this->orderServiceCode;
        $payload = [
            'village_id' => $citizenResident->village_id,
            'letter_type' => $serviceCode,
            'resident_id' => $targetResident->id,
            'purpose' => $this->orderPurpose,
            'body' => $this->orderNotes,
            ...$this->orderSpecific,
        ];

        try {
            $letter = $action->create($this->user(), $payload);
            $action->submit($this->user(), $letter);
            $this->closeOrderModal();
            $this->serviceNotice = 'Permohonan '.PublicServiceCatalog::nameFor($serviceCode).' berhasil dikirim dan sedang menunggu pemeriksaan petugas desa.';
        } catch (ValidationException $e) {
            $this->serviceError = (string) (collect($e->errors())->flatten()->first() ?: 'Periksa kembali data permohonan Anda.');
        } catch (\Throwable $e) {
            $this->serviceError = $e->getMessage();
        }
    }

    public function openSubmissionDetail(string $uid): void
    {
        $userId = $this->user()->id;
        $residentId = $this->user()->resident_id;
        $familyCardNumber = $this->user()->resident?->family_card_number;

        $letter = OutgoingLetter::with(['village', 'resident', 'signer'])
            ->where('uid', $uid)
            ->where(function ($sub) use ($userId, $residentId, $familyCardNumber) {
                $sub->where('created_by', $userId)
                    ->when($residentId, fn ($q) => $q->orWhere('resident_id', $residentId))
                    ->when($familyCardNumber, fn ($q) => $q->orWhereHas('resident', fn ($r) => $r->where('family_card_number', $familyCardNumber)));
            })
            ->first();

        if (! $letter) {
            return;
        }

        $catalog = PublicServiceCatalog::find($letter->letter_type);
        $isCompleted = in_array($letter->status, ['NUMBERED', 'SIGNED', 'DISTRIBUTED', 'ARCHIVED'], true);

        $this->detailItem = [
            'uid' => $letter->uid,
            'serviceLabel' => $catalog['name'] ?? $letter->subject ?? 'Permohonan Surat',
            'category' => $catalog['category'] ?? 'Pelayanan Publik',
            'number' => $letter->letter_number ?: 'Menunggu pengesahan & nomor resmi',
            'date' => LocalTime::display($letter->created_at)->translatedFormat('d F Y, H:i'),
            'status' => $letter->status,
            'serviceStatus' => $letter->serviceStatus(),
            'resident_name' => $letter->resident?->full_name ?? $letter->recipient_name ?? '-',
            'resident_nik' => $letter->resident?->nik ?? '-',
            'resident_address' => $letter->resident?->current_address ?? '-',
            'purpose' => $letter->sktm_details['purpose'] ?? $letter->subject ?? '-',
            'notes' => $letter->body ?: '-',
            'revision_note' => $letter->revision_note,
            'village_name' => $letter->village?->name ?? '-',
            'signer_name' => $letter->signer?->name ?? 'Kepala Desa',
            'signed_at' => $letter->signed_at ? LocalTime::display($letter->signed_at)->translatedFormat('d F Y, H:i').' WITA' : null,
            'is_completed' => $isCompleted,
            'print_url' => route('outgoing-letters.print', $letter->uid),
            'verify_url' => route('public-services.verify-letter', ['uid' => $letter->uid]),
        ];
        $this->detailModalOpen = true;
    }

    public function closeSubmissionDetail(): void
    {
        $this->detailModalOpen = false;
        $this->detailItem = null;
    }

    private function user(): User
    {
        return auth()->user() ?? abort(403);
    }
}
