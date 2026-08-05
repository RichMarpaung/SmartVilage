<?php

namespace App\Livewire;

use App\Actions\ManageSpecialPopulationRecord;
use App\Models\FamilyCard;
use App\Models\FamilySocioeconomicProfile;
use App\Models\Resident;
use App\Models\SpecialPopulationRecord;
use App\Models\User;
use App\Models\Village;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
use Livewire\Component;

class SpecialPopulationData extends Component
{
    public string $category = 'POVERTY';

    public string $search = '';

    public string $statusFilter = '';

    public int $page = 1;

    public bool $formOpen = false;

    public ?string $editingUid = null;

    public array $form = [];

    public string $subjectSearch = '';

    public string $selectedSubjectLabel = '';

    public ?string $detailUid = null;

    public ?string $reviewUid = null;

    public string $reviewNote = '';

    public ?string $notice = null;

    public ?string $error = null;

    public int $flash = 0;

    public function mount(): void
    {
        $this->authorizePermission('population.view');
        $this->form = $this->defaultForm();
    }

    public function selectCategory(string $category): void
    {
        abort_unless(array_key_exists($category, $this->categories()), 404);
        $this->category = $category;
        $this->search = '';
        $this->statusFilter = '';
        $this->page = 1;
        $this->closeForm();
        $this->closeDetail();
        $this->closeReview();
    }

    public function updatedSearch(): void
    {
        $this->page = 1;
    }

    public function updatedStatusFilter(): void
    {
        $this->page = 1;
    }

    public function updatedSubjectSearch(): void
    {
        if ($this->subjectSearch !== $this->selectedSubjectLabel) {
            $this->form['resident_id'] = '';
            $this->form['family_card_id'] = '';
            $this->form['family_socioeconomic_profile_id'] = '';
            $this->selectedSubjectLabel = '';
        }
    }

    public function openCreate(): void
    {
        $this->authorizePermission('population.create');
        $this->editingUid = null;
        $this->form = $this->defaultForm();
        $this->subjectSearch = '';
        $this->selectedSubjectLabel = '';
        $this->formOpen = true;
        $this->resetValidation();
    }

    public function openRetry(string $uid): void
    {
        $this->authorizePermission('population.update');
        $record = $this->findRecord($uid);
        abort_unless(in_array($record->status, ['PENDING', 'REJECTED'], true), 422);
        $this->editingUid = $uid;
        $this->form = [
            ...$this->defaultForm(),
            ...collect($record->getAttributes())->only(array_keys($this->defaultForm()))->all(),
            'assessed_at' => $record->assessed_at?->format('Y-m-d') ?? '',
            'valid_from' => $record->valid_from?->format('Y-m-d') ?? '',
            'valid_until' => $record->valid_until?->format('Y-m-d') ?? '',
        ];
        $this->selectedSubjectLabel = $this->subjectLabel($record);
        $this->subjectSearch = $this->selectedSubjectLabel;
        $this->formOpen = true;
        $this->resetValidation();
    }

    public function closeForm(): void
    {
        $this->formOpen = false;
        $this->editingUid = null;
        $this->form = $this->defaultForm();
        $this->subjectSearch = '';
        $this->selectedSubjectLabel = '';
        $this->resetValidation();
    }

    public function selectSubject(int $id): void
    {
        if ($this->category === 'POVERTY') {
            $card = $this->scopedFamilyCards()->with('head')->findOrFail($id);
            $this->form['family_card_id'] = $card->id;
            $this->form['resident_id'] = '';
            $this->form['family_socioeconomic_profile_id'] = $card->socioeconomicProfiles()->latest('assessed_at')->latest('version')->value('id') ?: '';
            $this->selectedSubjectLabel = 'KK '.$card->number.' · '.($card->head?->full_name ?? 'Belum ada kepala keluarga');
        } else {
            $resident = $this->eligibleResidents()->findOrFail($id);
            $this->form['resident_id'] = $resident->id;
            $this->form['family_card_id'] = '';
            $this->form['family_socioeconomic_profile_id'] = '';
            $this->selectedSubjectLabel = $resident->full_name.' · '.$resident->nik;
        }

        $this->subjectSearch = $this->selectedSubjectLabel;
        $this->resetValidation(['form.resident_id', 'form.family_card_id']);
    }

    public function save(ManageSpecialPopulationRecord $workflow): void
    {
        $this->authorizePermission($this->editingUid ? 'population.update' : 'population.create');
        $validated = $this->validate($this->rules())['form'];
        $record = $this->editingUid ? $this->findRecord($this->editingUid) : null;
        $workflow->submit($this->user(), $this->normalize($validated), $record);
        $this->notice = $record ? 'Perbaikan data khusus diajukan ulang untuk verifikasi.' : 'Data khusus diajukan untuk verifikasi Kasi Pemerintahan.';
        $this->error = null;
        $this->flash++;
        $this->closeForm();
    }

    public function openDetail(string $uid): void
    {
        $this->findRecord($uid);
        $this->detailUid = $uid;
    }

    public function closeDetail(): void
    {
        $this->detailUid = null;
    }

    public function openReview(string $uid): void
    {
        $record = $this->findRecord($uid);
        abort_unless(
            ($record->status === 'PENDING' && $this->user()->hasPermission('population.verify'))
            || ($record->status === 'VERIFIED' && $this->user()->hasPermission('population.approve')),
            403,
        );
        $this->reviewUid = $uid;
        $this->reviewNote = '';
        $this->resetValidation();
    }

    public function closeReview(): void
    {
        $this->reviewUid = null;
        $this->reviewNote = '';
        $this->resetValidation();
    }

    public function verify(ManageSpecialPopulationRecord $workflow): void
    {
        $this->authorizePermission('population.verify');
        $record = $this->findReviewRecord('PENDING');
        $workflow->verify($this->user(), $record);
        $this->finishReview('Data berhasil diverifikasi dan menunggu penetapan Kepala Desa.');
    }

    public function approve(ManageSpecialPopulationRecord $workflow): void
    {
        $this->authorizePermission('population.approve');
        $record = $this->findReviewRecord('VERIFIED');
        $workflow->approve($this->user(), $record);
        $this->finishReview('Data khusus telah ditetapkan.');
    }

    public function reject(ManageSpecialPopulationRecord $workflow): void
    {
        $record = $this->findRecord((string) $this->reviewUid);
        abort_unless(
            ($record->status === 'PENDING' && $this->user()->hasPermission('population.verify'))
            || ($record->status === 'VERIFIED' && $this->user()->hasPermission('population.approve')),
            403,
        );
        $this->validate(['reviewNote' => ['required', 'string', 'min:5', 'max:1000']]);
        $workflow->reject($this->user(), $record, $this->reviewNote);
        $this->finishReview('Data khusus ditolak dan dapat diperbaiki oleh operator.');
    }

    public function delete(string $uid, ManageSpecialPopulationRecord $workflow): void
    {
        $this->authorizePermission('population.delete');
        $workflow->archive($this->findRecord($uid));
        $this->notice = 'Pengajuan data khusus berhasil dihapus.';
        $this->error = null;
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
        return view('livewire.special-population-data', [
            'categories' => $this->categories(),
            'classifications' => $this->classificationOptions(),
            'severityOptions' => $this->severityOptions(),
            'subjectOptions' => $this->subjectOptions(),
            'table' => $this->tableData(),
            'stats' => $this->stats(),
            'detail' => $this->detailRecord(),
            'review' => $this->reviewRecord(),
            'selectedSocioeconomicProfile' => $this->selectedSocioeconomicProfile(),
            'canCreate' => $this->user()->hasPermission('population.create'),
            'canUpdate' => $this->user()->hasPermission('population.update'),
            'canDelete' => $this->user()->hasPermission('population.delete'),
            'canVerify' => $this->user()->hasPermission('population.verify'),
            'canApprove' => $this->user()->hasPermission('population.approve'),
            'elderlyMinimumAge' => config('population.elderly_minimum_age'),
        ]);
    }

    private function rules(): array
    {
        $classification = array_keys($this->classificationOptions());

        return [
            'form.category' => ['required', Rule::in(array_keys($this->categories()))],
            'form.resident_id' => [$this->category === 'POVERTY' ? 'nullable' : 'required', 'nullable', 'integer', Rule::exists('residents', 'id')],
            'form.family_card_id' => [$this->category === 'POVERTY' ? 'required' : 'nullable', 'nullable', 'integer', Rule::exists('family_cards', 'id')],
            'form.family_socioeconomic_profile_id' => ['nullable', 'integer', Rule::exists('family_socioeconomic_profiles', 'id')],
            'form.classification' => ['required', Rule::in($classification)],
            'form.severity' => [$this->category === 'DISABILITY' ? 'required' : 'nullable', 'nullable', Rule::in(array_keys($this->severityOptions()))],
            'form.source' => ['nullable', 'string', 'max:64'],
            'form.reference_number' => ['nullable', 'string', 'max:255'],
            'form.assessed_at' => ['required', 'date', 'before_or_equal:today'],
            'form.valid_from' => ['nullable', 'date'],
            'form.valid_until' => ['nullable', 'date', 'after_or_equal:form.valid_from'],
            'form.lives_alone' => ['boolean'],
            'form.needs_companion' => ['boolean'],
            'form.companion_name' => ['nullable', 'string', 'max:255'],
            'form.assistive_device' => ['nullable', 'string', 'max:255'],
            'form.accessibility_needs' => ['nullable', 'string', 'max:2000'],
            'form.mobility_condition' => ['nullable', 'string', 'max:255'],
            'form.needs_home_visit' => ['boolean'],
            'form.emergency_contact' => ['nullable', 'string', 'max:255'],
            'form.notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    private function normalize(array $payload): array
    {
        $payload['resident_id'] = $this->category === 'POVERTY' ? null : (int) $payload['resident_id'];
        $payload['family_card_id'] = $this->category === 'POVERTY' ? (int) $payload['family_card_id'] : null;
        $payload['family_socioeconomic_profile_id'] = $this->category === 'POVERTY' && $payload['family_socioeconomic_profile_id'] !== ''
            ? (int) $payload['family_socioeconomic_profile_id']
            : null;
        $payload['severity'] = $this->category === 'DISABILITY' ? $payload['severity'] : null;

        foreach (['source', 'reference_number', 'valid_from', 'valid_until', 'companion_name', 'assistive_device', 'accessibility_needs', 'mobility_condition', 'emergency_contact', 'notes'] as $field) {
            $payload[$field] = $payload[$field] === '' ? null : $payload[$field];
        }

        foreach (['lives_alone', 'needs_companion', 'needs_home_visit'] as $field) {
            $payload[$field] = (bool) ($payload[$field] ?? false);
        }

        return $payload;
    }

    private function defaultForm(): array
    {
        return [
            'category' => $this->category,
            'resident_id' => '',
            'family_card_id' => '',
            'family_socioeconomic_profile_id' => '',
            'classification' => array_key_first($this->classificationOptions()) ?? '',
            'severity' => $this->category === 'DISABILITY' ? 'MODERATE' : '',
            'source' => '',
            'reference_number' => '',
            'assessed_at' => now()->format('Y-m-d'),
            'valid_from' => '',
            'valid_until' => '',
            'lives_alone' => false,
            'needs_companion' => false,
            'companion_name' => '',
            'assistive_device' => '',
            'accessibility_needs' => '',
            'mobility_condition' => '',
            'needs_home_visit' => false,
            'emergency_contact' => '',
            'notes' => '',
        ];
    }

    private function subjectOptions(): array
    {
        $term = trim($this->subjectSearch);

        if (! $this->formOpen || mb_strlen($term) < 2 || $term === $this->selectedSubjectLabel) {
            return [];
        }

        if ($this->category === 'POVERTY') {
            return $this->scopedFamilyCards()
                ->with('head')
                ->where('status', 'ACTIVE')
                ->where(fn (Builder $query) => $query->where('number', 'like', '%'.$term.'%')->orWhereHas('head', fn (Builder $query) => $query->where('full_name', 'like', '%'.$term.'%')))
                ->limit(15)
                ->get()
                ->map(fn (FamilyCard $card) => ['value' => $card->id, 'label' => 'KK '.$card->number, 'description' => $card->head?->full_name ?? 'Belum ada kepala keluarga'])
                ->all();
        }

        return $this->eligibleResidents()
            ->where(fn (Builder $query) => $query->where('full_name', 'like', '%'.$term.'%')->orWhere('nik', 'like', '%'.$term.'%')->orWhere('family_card_number', 'like', '%'.$term.'%'))
            ->limit(15)
            ->get()
            ->map(fn (Resident $resident) => ['value' => $resident->id, 'label' => $resident->full_name, 'description' => $resident->nik.' · KK '.$resident->family_card_number])
            ->all();
    }

    private function tableData(): array
    {
        $query = $this->scopedRecords()->with(['resident.village', 'familyCard.head', 'familyCard.village', 'socioeconomicProfile', 'submitter', 'verifier', 'approver']);
        $query->when($this->statusFilter, fn (Builder $query) => $query->where('status', $this->statusFilter));
        $query->when($this->search, function (Builder $query): void {
            $term = '%'.trim($this->search).'%';
            $query->where(fn (Builder $query) => $query->where('reference_number', 'like', $term)
                ->orWhereHas('resident', fn (Builder $query) => $query->where('full_name', 'like', $term)->orWhere('nik', 'like', $term))
                ->orWhereHas('familyCard', fn (Builder $query) => $query->where('number', 'like', $term)->orWhereHas('head', fn (Builder $query) => $query->where('full_name', 'like', $term))));
        });

        $perPage = 12;
        $total = (clone $query)->count();
        $lastPage = max(1, (int) ceil($total / $perPage));
        $this->page = min($this->page, $lastPage);

        return [
            'rows' => $query->latest('assessed_at')->latest('id')->offset(($this->page - 1) * $perPage)->limit($perPage)->get(),
            'total' => $total,
            'page' => $this->page,
            'lastPage' => $lastPage,
            'from' => $total ? (($this->page - 1) * $perPage) + 1 : 0,
            'to' => min($this->page * $perPage, $total),
        ];
    }

    private function stats(): array
    {
        $query = $this->scopedRecords();

        return [
            'total' => (clone $query)->count(),
            'pending' => (clone $query)->where('status', 'PENDING')->count(),
            'verified' => (clone $query)->where('status', 'VERIFIED')->count(),
            'approved' => (clone $query)->where('status', 'APPROVED')->count(),
            'eligibleElderly' => $this->category === 'ELDERLY' ? $this->eligibleResidents()->count() : null,
        ];
    }

    private function detailRecord(): ?SpecialPopulationRecord
    {
        return $this->detailUid ? $this->findRecord($this->detailUid)->load(['resident.village', 'familyCard.head', 'familyCard.village', 'socioeconomicProfile.creator', 'submitter', 'verifier', 'approver', 'rejector']) : null;
    }

    private function reviewRecord(): ?SpecialPopulationRecord
    {
        return $this->reviewUid ? $this->findRecord($this->reviewUid)->load(['resident', 'familyCard.head', 'socioeconomicProfile.creator', 'submitter', 'verifier']) : null;
    }

    private function selectedSocioeconomicProfile(): ?FamilySocioeconomicProfile
    {
        if ($this->category !== 'POVERTY' || empty($this->form['family_card_id']) || empty($this->form['family_socioeconomic_profile_id'])) {
            return null;
        }

        return FamilySocioeconomicProfile::query()
            ->with('creator')
            ->where('family_card_id', $this->form['family_card_id'])
            ->find($this->form['family_socioeconomic_profile_id']);
    }

    private function findReviewRecord(string $status): SpecialPopulationRecord
    {
        return $this->scopedRecords()->where('uid', $this->reviewUid)->where('status', $status)->firstOrFail();
    }

    private function findRecord(string $uid): SpecialPopulationRecord
    {
        return $this->scopedRecords()->where('uid', $uid)->firstOrFail();
    }

    private function scopedRecords(): Builder
    {
        $villageIds = $this->scopedVillages()->select('villages.id');

        return SpecialPopulationRecord::query()
            ->where('category', $this->category)
            ->where(function (Builder $query) use ($villageIds): void {
                $query->whereHas('resident', fn (Builder $query) => $query->whereIn('village_id', clone $villageIds))
                    ->orWhereHas('familyCard', fn (Builder $query) => $query->whereIn('village_id', clone $villageIds));
            });
    }

    private function eligibleResidents(): Builder
    {
        $query = Resident::query()
            ->where('verification_status', 'VERIFIED')
            ->where('life_status', 'ALIVE')
            ->whereIn('village_id', $this->scopedVillages()->select('villages.id'));

        if ($this->category === 'ELDERLY') {
            $query->whereDate('birth_date', '<=', today()->subYears(config('population.elderly_minimum_age')));
        }

        return $query->orderBy('full_name');
    }

    private function scopedFamilyCards(): Builder
    {
        return FamilyCard::query()->whereIn('village_id', $this->scopedVillages()->select('villages.id'));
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

    private function categories(): array
    {
        return ['POVERTY' => 'Penduduk Miskin', 'DISABILITY' => 'Disabilitas', 'ELDERLY' => 'Lansia'];
    }

    private function classificationOptions(): array
    {
        return match ($this->category) {
            'POVERTY' => ['EXTREME_POOR' => 'Sangat Miskin', 'POOR' => 'Miskin', 'VULNERABLE' => 'Rentan Miskin'],
            'DISABILITY' => ['PHYSICAL' => 'Fisik', 'VISUAL' => 'Netra', 'HEARING' => 'Rungu', 'SPEECH' => 'Wicara', 'INTELLECTUAL' => 'Intelektual', 'MENTAL' => 'Mental/Psikososial', 'MULTIPLE' => 'Ganda'],
            default => ['ELDERLY_PROFILE' => 'Profil Lansia'],
        };
    }

    private function severityOptions(): array
    {
        return ['MILD' => 'Ringan', 'MODERATE' => 'Sedang', 'SEVERE' => 'Berat'];
    }

    private function subjectLabel(SpecialPopulationRecord $record): string
    {
        return $record->category === 'POVERTY'
            ? 'KK '.$record->familyCard->number.' · '.($record->familyCard->head?->full_name ?? 'Belum ada kepala keluarga')
            : $record->resident->full_name.' · '.$record->resident->nik;
    }

    private function finishReview(string $message): void
    {
        $this->closeReview();
        $this->notice = $message;
        $this->error = null;
        $this->flash++;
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
