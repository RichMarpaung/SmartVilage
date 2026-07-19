<?php

namespace App\Livewire;

use App\Actions\ManagePopulationChange;
use App\Models\Hamlet;
use App\Models\NeighborhoodUnit;
use App\Models\PopulationChangeRequest;
use App\Models\Resident;
use App\Models\User;
use App\Models\Village;
use App\Support\PopulationData;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class ResidentMutations extends Component
{
    public const CATEGORIES = [
        'PERSONAL_DATA' => 'Perubahan Data Pribadi',
        'FAMILY_STATUS' => 'Status & Hubungan Keluarga',
        'ADDRESS' => 'Perubahan Alamat',
    ];

    public string $search = '';

    public string $categoryFilter = '';

    public string $statusFilter = '';

    public int $page = 1;

    public bool $formOpen = false;

    public string $category = 'PERSONAL_DATA';

    public array $mutationForm = [];

    public string $residentSearch = '';

    public string $selectedResidentLabel = '';

    public string $villageSearch = '';

    public string $selectedVillageLabel = '';

    public ?string $detailUid = null;

    public ?string $reviewUid = null;

    public string $reviewNote = '';

    public ?string $notice = null;

    public ?string $error = null;

    public int $flash = 0;

    public function mount(): void
    {
        $this->authorizePermission('population.view');
        $this->mutationForm = $this->defaultForm();
    }

    public function updatedSearch(): void
    {
        $this->page = 1;
    }

    public function updatedCategoryFilter(): void
    {
        $this->page = 1;
    }

    public function updatedStatusFilter(): void
    {
        $this->page = 1;
    }

    public function updatedResidentSearch(string $value): void
    {
        if ($value !== $this->selectedResidentLabel) {
            $this->mutationForm = $this->defaultForm();
            $this->selectedResidentLabel = '';
            $this->clearVillageSelection();
        }
    }

    public function updatedVillageSearch(string $value): void
    {
        if ($value !== $this->selectedVillageLabel) {
            $this->mutationForm['village_id'] = '';
            $this->mutationForm['hamlet_id'] = '';
            $this->mutationForm['neighborhood_unit_id'] = '';
            $this->selectedVillageLabel = '';
        }
    }

    public function updatedMutationFormVillageId(): void
    {
        $this->mutationForm['hamlet_id'] = '';
        $this->mutationForm['neighborhood_unit_id'] = '';
    }

    public function updatedMutationFormHamletId(): void
    {
        $this->mutationForm['neighborhood_unit_id'] = '';
    }

    public function updatedMutationFormMaritalStatus(string $value): void
    {
        if ($value !== 'MARRIED') {
            $this->mutationForm['marriage_registration_status'] = 'NOT_APPLICABLE';
        }
    }

    public function openCreate(string $category = 'PERSONAL_DATA'): void
    {
        $this->authorizePermission('population.update');
        abort_unless(array_key_exists($category, self::CATEGORIES), 404);
        $this->category = $category;
        $this->mutationForm = $this->defaultForm();
        $this->residentSearch = $this->selectedResidentLabel = '';
        $this->clearVillageSelection();
        $this->formOpen = true;
        $this->notice = null;
        $this->error = null;
        $this->resetValidation();
    }

    public function openRetry(string $uid): void
    {
        $this->authorizePermission('population.update');
        $request = $this->findRequest($uid);
        abort_unless($request->status === 'REJECTED', 422);
        $this->openCreate($request->category);
        $this->selectResident($request->resident_id);
    }

    public function closeForm(): void
    {
        $this->formOpen = false;
        $this->mutationForm = $this->defaultForm();
        $this->residentSearch = $this->selectedResidentLabel = '';
        $this->clearVillageSelection();
        $this->resetValidation();
    }

    public function selectResident(int $id): void
    {
        $resident = $this->eligibleResidents()
            ->with(['village.district.regency.province', 'hamlet', 'neighborhoodUnit'])
            ->findOrFail($id);
        $this->mutationForm = [
            'resident_id' => (string) $resident->id,
            'full_name' => $resident->full_name,
            'birth_place' => $resident->birth_place ?? '',
            'birth_date' => $resident->birth_date?->format('Y-m-d') ?? '',
            'religion' => $resident->religion ?? '',
            'occupation' => $resident->occupation ?? '',
            'education' => $resident->education ?? '',
            'marital_status' => $resident->marital_status ?? 'SINGLE',
            'marriage_registration_status' => $resident->marriage_registration_status ?? 'UNKNOWN',
            'family_relationship' => $resident->family_relationship ?? 'OTHER',
            'current_address' => $resident->current_address ?? '',
            'village_id' => (string) $resident->village_id,
            'hamlet_id' => (string) ($resident->hamlet_id ?? ''),
            'neighborhood_unit_id' => (string) ($resident->neighborhood_unit_id ?? ''),
        ];
        $this->selectedResidentLabel = $resident->full_name.' · '.$resident->nik;
        $this->residentSearch = $this->selectedResidentLabel;
        $this->syncVillageSearch($resident->village);
    }

    public function selectVillage(int $id): void
    {
        $village = $this->scopedVillages()->with('district.regency.province')->findOrFail($id);
        $this->mutationForm['village_id'] = (string) $village->id;
        $this->mutationForm['hamlet_id'] = '';
        $this->mutationForm['neighborhood_unit_id'] = '';
        $this->syncVillageSearch($village);
    }

    public function save(ManagePopulationChange $workflow): void
    {
        $this->authorizePermission('population.update');
        $validated = $this->validate($this->rules(), [], $this->friendlyValidationAttributes());
        $resident = $this->eligibleResidents()->findOrFail((int) $validated['mutationForm']['resident_id']);
        $changes = $this->normalize($validated['mutationForm']);
        $this->validateAddressHierarchy($changes);
        $payload = PopulationData::fromModel($resident);

        foreach ($this->categoryFields() as $field) {
            $payload[$field] = $changes[$field] ?? null;
        }

        try {
            $workflow->update($this->user(), $resident, $payload, $this->category);
        } catch (ValidationException $exception) {
            if ($exception->errors()['populationForm'] ?? false) {
                throw ValidationException::withMessages(['mutationForm' => $exception->errors()['populationForm']]);
            }
            throw $exception;
        }

        $this->closeForm();
        $this->notice = 'Pengajuan mutasi berhasil dikirim untuk diverifikasi.';
        $this->flash++;
    }

    public function openDetail(string $uid): void
    {
        $this->detailUid = $this->findRequest($uid)->uid;
    }

    public function closeDetail(): void
    {
        $this->detailUid = null;
    }

    public function openReview(string $uid): void
    {
        $this->authorizeReview();
        $request = $this->findRequest($uid);
        abort_unless($request->status === 'PENDING', 422);
        $this->reviewUid = $request->uid;
        $this->reviewNote = '';
        $this->resetValidation();
    }

    public function closeReview(): void
    {
        $this->reviewUid = null;
        $this->reviewNote = '';
        $this->resetValidation();
    }

    public function approve(ManagePopulationChange $workflow): void
    {
        $this->authorizeReview();
        $workflow->approve($this->user(), $this->reviewRequest());
        $this->closeReview();
        $this->notice = 'Mutasi disetujui dan data penduduk telah diperbarui.';
        $this->flash++;
    }

    public function reject(ManagePopulationChange $workflow): void
    {
        $this->authorizeReview();
        $this->validate(['reviewNote' => ['required', 'string', 'min:5', 'max:1000']], [], ['reviewNote' => 'catatan penolakan']);
        $workflow->reject($this->user(), $this->reviewRequest(), $this->reviewNote);
        $this->closeReview();
        $this->notice = 'Pengajuan ditolak dan dapat diajukan ulang oleh operator.';
        $this->flash++;
    }

    public function nextPage(): void
    {
        if ($this->page < $this->tableData()['lastPage']) {
            $this->page++;
        }
    }

    public function previousPage(): void
    {
        $this->page = max(1, $this->page - 1);
    }

    public function render(): View
    {
        $detail = $this->detailRequest();
        $review = $this->reviewUid ? $this->reviewRequest() : null;

        return view('livewire.resident-mutations', [
            'table' => $this->tableData(),
            'stats' => $this->stats(),
            'categories' => self::CATEGORIES,
            'residentOptions' => $this->lazyResidentOptions(),
            'villageOptions' => $this->lazyVillageOptions(),
            'hamletOptions' => $this->hamletOptions(),
            'neighborhoodOptions' => $this->neighborhoodOptions(),
            'religionOptions' => $this->religionOptions(),
            'educationOptions' => $this->educationOptions(),
            'maritalOptions' => $this->maritalOptions(),
            'marriageRegistrationOptions' => $this->marriageRegistrationOptions(),
            'relationshipOptions' => $this->relationshipOptions(),
            'detail' => $detail,
            'detailRows' => $detail ? $this->changedRows($detail) : [],
            'review' => $review,
            'reviewRows' => $review ? $this->changedRows($review) : [],
            'canUpdate' => $this->user()->hasPermission('population.update'),
            'canReview' => $this->canReview(),
        ]);
    }

    private function rules(): array
    {
        $rules = ['mutationForm.resident_id' => ['required', 'integer', 'exists:residents,id']];

        if ($this->category === 'PERSONAL_DATA') {
            return $rules + [
                'mutationForm.full_name' => ['required', 'string', 'min:2', 'max:255'],
                'mutationForm.birth_place' => ['nullable', 'string', 'max:255'],
                'mutationForm.birth_date' => ['nullable', 'date', 'before_or_equal:today'],
                'mutationForm.religion' => ['nullable', Rule::in(array_keys($this->religionOptions()))],
                'mutationForm.occupation' => ['nullable', 'string', 'max:255'],
                'mutationForm.education' => ['nullable', Rule::in(array_keys($this->educationOptions()))],
            ];
        }

        if ($this->category === 'FAMILY_STATUS') {
            return $rules + [
                'mutationForm.marital_status' => ['required', Rule::in(array_keys($this->maritalOptions()))],
                'mutationForm.marriage_registration_status' => ['required', Rule::in(array_keys($this->marriageRegistrationOptions()))],
                'mutationForm.family_relationship' => ['required', Rule::in(array_keys($this->relationshipOptions()))],
            ];
        }

        return $rules + [
            'mutationForm.current_address' => ['required', 'string', 'min:5', 'max:1000'],
            'mutationForm.village_id' => ['required', 'integer', 'exists:villages,id'],
            'mutationForm.hamlet_id' => ['nullable', 'integer', 'exists:hamlets,id'],
            'mutationForm.neighborhood_unit_id' => ['nullable', 'integer', 'exists:neighborhood_units,id'],
        ];
    }

    private function defaultForm(): array
    {
        return [
            'resident_id' => '', 'full_name' => '', 'birth_place' => '', 'birth_date' => '', 'religion' => '',
            'occupation' => '', 'education' => '', 'marital_status' => 'SINGLE',
            'marriage_registration_status' => 'NOT_APPLICABLE', 'family_relationship' => 'OTHER',
            'current_address' => '', 'village_id' => '', 'hamlet_id' => '', 'neighborhood_unit_id' => '',
        ];
    }

    private function categoryFields(): array
    {
        return match ($this->category) {
            'PERSONAL_DATA' => ['full_name', 'birth_place', 'birth_date', 'religion', 'occupation', 'education'],
            'FAMILY_STATUS' => ['marital_status', 'marriage_registration_status', 'family_relationship'],
            'ADDRESS' => ['current_address', 'village_id', 'hamlet_id', 'neighborhood_unit_id'],
            default => [],
        };
    }

    private function validateAddressHierarchy(array $payload): void
    {
        if ($this->category !== 'ADDRESS') {
            return;
        }
        $villageId = (int) $payload['village_id'];
        if (! $this->scopedVillages()->whereKey($villageId)->exists()) {
            throw ValidationException::withMessages(['mutationForm.village_id' => 'Desa/kelurahan berada di luar cakupan pengguna.']);
        }
        if (($payload['hamlet_id'] ?? null) && ! Hamlet::query()->whereKey($payload['hamlet_id'])->where('village_id', $villageId)->exists()) {
            throw ValidationException::withMessages(['mutationForm.hamlet_id' => 'Dusun tidak sesuai dengan desa/kelurahan terpilih.']);
        }
        if (($payload['neighborhood_unit_id'] ?? null) && ! NeighborhoodUnit::query()->whereKey($payload['neighborhood_unit_id'])->where('hamlet_id', $payload['hamlet_id'])->exists()) {
            throw ValidationException::withMessages(['mutationForm.neighborhood_unit_id' => 'RT/RW tidak sesuai dengan dusun terpilih.']);
        }
    }

    private function tableData(): array
    {
        $query = $this->scopedRequests()->with(['resident.village', 'submitter', 'reviewer']);
        $query->when($this->search, function (Builder $query): void {
            $term = '%'.trim($this->search).'%';
            $query->whereHas('resident', fn (Builder $query) => $query->where('full_name', 'like', $term)->orWhere('nik', 'like', $term)->orWhere('family_card_number', 'like', $term));
        });
        $query->when($this->categoryFilter, fn (Builder $query) => $query->where('category', $this->categoryFilter));
        $query->when($this->statusFilter, fn (Builder $query) => $query->where('status', $this->statusFilter));
        $perPage = 12;
        $total = (clone $query)->count();
        $lastPage = max(1, (int) ceil($total / $perPage));
        $this->page = min($this->page, $lastPage);

        return ['rows' => $query->latest()->offset(($this->page - 1) * $perPage)->limit($perPage)->get(), 'total' => $total, 'page' => $this->page,
            'lastPage' => $lastPage, 'from' => $total ? (($this->page - 1) * $perPage) + 1 : 0, 'to' => min($this->page * $perPage, $total)];
    }

    private function stats(): array
    {
        $query = $this->scopedRequests();

        return ['total' => (clone $query)->count(), 'pending' => (clone $query)->where('status', 'PENDING')->count(),
            'approved' => (clone $query)->where('status', 'APPROVED')->count(), 'rejected' => (clone $query)->where('status', 'REJECTED')->count()];
    }

    private function lazyResidentOptions(): array
    {
        $search = trim($this->residentSearch);
        if (! $this->formOpen || mb_strlen($search) < 2) {
            return [];
        }
        if ($search === $this->selectedResidentLabel && $this->mutationForm['resident_id']) {
            return [['value' => $this->mutationForm['resident_id'], 'label' => $search, 'description' => 'Penduduk terpilih']];
        }

        return $this->eligibleResidents()->where(fn (Builder $query) => $query->where('full_name', 'like', '%'.$search.'%')->orWhere('nik', 'like', '%'.$search.'%')->orWhere('family_card_number', 'like', '%'.$search.'%'))
            ->orderBy('full_name')->limit(20)->get()->map(fn (Resident $resident) => ['value' => $resident->id, 'label' => $resident->full_name.' · '.$resident->nik, 'description' => 'KK '.$resident->family_card_number])->all();
    }

    private function lazyVillageOptions(): array
    {
        $search = trim($this->villageSearch);
        if (! $this->formOpen || $this->category !== 'ADDRESS' || mb_strlen($search) < 2) {
            return [];
        }
        if ($search === $this->selectedVillageLabel && $this->mutationForm['village_id']) {
            return [['value' => $this->mutationForm['village_id'], 'label' => $search, 'description' => 'Wilayah terpilih']];
        }

        return $this->scopedVillages()->with('district.regency.province')->where('name', 'like', '%'.$search.'%')->orderBy('name')->limit(20)->get()
            ->map(fn (Village $village) => ['value' => $village->id, 'label' => $village->name, 'description' => collect([$village->district?->name, $village->district?->regency?->name, $village->district?->regency?->province?->name])->filter()->implode(' · ')])->all();
    }

    private function hamletOptions(): array
    {
        if (! ($this->mutationForm['village_id'] ?? null)) {
            return [];
        }

        return Hamlet::query()->where('village_id', $this->mutationForm['village_id'])->orderBy('name')->get(['id', 'name'])->mapWithKeys(fn (Hamlet $hamlet) => [$hamlet->id => $hamlet->name])->all();
    }

    private function neighborhoodOptions(): array
    {
        if (! ($this->mutationForm['hamlet_id'] ?? null)) {
            return [];
        }

        return NeighborhoodUnit::query()->where('hamlet_id', $this->mutationForm['hamlet_id'])->orderBy('rw')->orderBy('rt')->get()
            ->mapWithKeys(fn (NeighborhoodUnit $unit) => [$unit->id => 'RT '.str_pad($unit->rt, 3, '0', STR_PAD_LEFT).' / RW '.str_pad($unit->rw, 3, '0', STR_PAD_LEFT)])->all();
    }

    private function eligibleResidents(): Builder
    {
        return $this->scopedResidents()->where('verification_status', 'VERIFIED')->where('life_status', 'ALIVE')
            ->whereDoesntHave('changeRequests', fn (Builder $query) => $query->where('status', 'PENDING'));
    }

    private function scopedRequests(): Builder
    {
        return PopulationChangeRequest::query()->whereNotNull('category')->whereHas('resident', fn (Builder $query) => $query->whereIn('village_id', $this->scopedVillages()->select('villages.id')));
    }

    private function scopedResidents(): Builder
    {
        return Resident::query()->whereIn('village_id', $this->scopedVillages()->select('villages.id'));
    }

    private function scopedVillages(): Builder
    {
        $user = $this->user();
        $query = Village::query();
        if ($user->roles()->where('code', 'super_admin')->exists()) {
            return $query;
        }

        return match ($user->scope_type) {
            'village' => $query->whereKey($user->scope_id),
            'district' => $query->where('district_id', $user->scope_id),
            'regency' => $query->whereHas('district', fn (Builder $query) => $query->where('regency_id', $user->scope_id)),
            default => $query->whereRaw('1 = 0'),
        };
    }

    private function detailRequest(): ?PopulationChangeRequest
    {
        return $this->detailUid ? $this->scopedRequests()->with(['resident.village', 'submitter', 'reviewer'])->where('uid', $this->detailUid)->firstOrFail() : null;
    }

    private function reviewRequest(): PopulationChangeRequest
    {
        return $this->scopedRequests()->with(['resident.village', 'submitter'])->where('uid', $this->reviewUid)->where('status', 'PENDING')->firstOrFail();
    }

    private function findRequest(string $uid): PopulationChangeRequest
    {
        return $this->scopedRequests()->with(['resident.village'])->where('uid', $uid)->firstOrFail();
    }

    private function changedRows(PopulationChangeRequest $request): array
    {
        return collect(PopulationData::changedFields($request->before_payload ?? [], $request->proposed_payload ?? []))
            ->map(fn (string $field) => ['label' => PopulationData::LABELS[$field], 'before' => $this->displayValue($field, $request->before_payload[$field] ?? null), 'after' => $this->displayValue($field, $request->proposed_payload[$field] ?? null)])
            ->all();
    }

    private function displayValue(string $field, mixed $value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }
        if ($field === 'birth_date') {
            return Carbon::parse($value)->format('d/m/Y');
        }
        if ($field === 'village_id') {
            return Village::query()->find($value)?->name ?? 'Wilayah #'.$value;
        }
        if ($field === 'hamlet_id') {
            return Hamlet::query()->find($value)?->name ?? 'Dusun #'.$value;
        }
        if ($field === 'neighborhood_unit_id') {
            $unit = NeighborhoodUnit::query()->find($value);

            return $unit ? 'RT '.$unit->rt.' / RW '.$unit->rw : 'RT/RW #'.$value;
        }
        $options = match ($field) {
            'religion' => $this->religionOptions(), 'education' => $this->educationOptions(),
            'marital_status' => $this->maritalOptions(), 'marriage_registration_status' => $this->marriageRegistrationOptions(),
            'family_relationship' => $this->relationshipOptions(), default => [],
        };

        return $options[$value] ?? (string) $value;
    }

    private function syncVillageSearch(?Village $village): void
    {
        if (! $village) {
            $this->clearVillageSelection();

            return;
        }
        $label = $village->name.' · '.collect([$village->district?->name, $village->district?->regency?->name])->filter()->implode(' · ');
        $this->villageSearch = $this->selectedVillageLabel = $label;
    }

    private function clearVillageSelection(): void
    {
        $this->villageSearch = $this->selectedVillageLabel = '';
    }

    private function normalize(array $payload): array
    {
        unset($payload['resident_id']);

        return collect($payload)->map(fn (mixed $value) => $value === '' ? null : $value)->all();
    }

    private function friendlyValidationAttributes(): array
    {
        return ['mutationForm.resident_id' => 'penduduk', 'mutationForm.full_name' => 'nama lengkap', 'mutationForm.birth_place' => 'tempat lahir',
            'mutationForm.birth_date' => 'tanggal lahir', 'mutationForm.religion' => 'agama/kepercayaan', 'mutationForm.occupation' => 'pekerjaan',
            'mutationForm.education' => 'pendidikan', 'mutationForm.marital_status' => 'status perkawinan',
            'mutationForm.marriage_registration_status' => 'pencatatan perkawinan', 'mutationForm.family_relationship' => 'hubungan dalam keluarga',
            'mutationForm.current_address' => 'alamat sekarang', 'mutationForm.village_id' => 'desa/kelurahan', 'mutationForm.hamlet_id' => 'dusun',
            'mutationForm.neighborhood_unit_id' => 'RT/RW'];
    }

    private function religionOptions(): array
    {
        return ['ISLAM' => 'Islam', 'PROTESTANT' => 'Kristen Protestan', 'CATHOLIC' => 'Katolik', 'HINDU' => 'Hindu', 'BUDDHIST' => 'Buddha', 'CONFUCIAN' => 'Konghucu', 'BELIEF' => 'Kepercayaan'];
    }

    private function educationOptions(): array
    {
        return ['NO_SCHOOL' => 'Tidak/Belum Sekolah', 'ELEMENTARY' => 'SD/Sederajat', 'JUNIOR_HIGH' => 'SMP/Sederajat', 'SENIOR_HIGH' => 'SMA/Sederajat', 'DIPLOMA' => 'Diploma', 'BACHELOR' => 'S1', 'MASTER' => 'S2', 'DOCTORATE' => 'S3'];
    }

    private function maritalOptions(): array
    {
        return ['SINGLE' => 'Belum Kawin', 'MARRIED' => 'Kawin', 'DIVORCED' => 'Cerai Hidup', 'WIDOWED' => 'Cerai Mati'];
    }

    private function marriageRegistrationOptions(): array
    {
        return ['UNKNOWN' => 'Belum Diketahui', 'NOT_APPLICABLE' => 'Tidak Berlaku', 'REGISTERED' => 'Tercatat', 'UNREGISTERED' => 'Belum Tercatat'];
    }

    private function relationshipOptions(): array
    {
        return ['HEAD' => 'Kepala Keluarga', 'SPOUSE' => 'Suami/Istri', 'CHILD' => 'Anak', 'PARENT' => 'Orang Tua', 'PARENT_IN_LAW' => 'Mertua', 'CHILD_IN_LAW' => 'Menantu', 'GRANDCHILD' => 'Cucu', 'OTHER' => 'Lainnya'];
    }

    private function canReview(): bool
    {
        return $this->user()->hasPermission('population.verify') || $this->user()->hasPermission('population.approve');
    }

    private function authorizeReview(): void
    {
        abort_unless($this->canReview(), 403);
    }

    private function authorizePermission(string $permission): void
    {
        abort_unless($this->user()->hasPermission($permission), 403);
    }

    private function user(): User
    {
        return auth()->user() ?? abort(403);
    }
}
