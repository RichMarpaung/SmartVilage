<?php

namespace App\Livewire;

use App\Actions\ManageUmkmBusiness;
use App\Actions\ManageUmkmRecord;
use App\Actions\RecordUserActivity;
use App\Models\BusinessCategory;
use App\Models\DigitalArchive;
use App\Models\Hamlet;
use App\Models\NeighborhoodUnit;
use App\Models\ProductCategory;
use App\Models\Resident;
use App\Models\UmkmBusiness;
use App\Models\UmkmLegality;
use App\Models\UmkmMonthlyMetric;
use App\Models\UmkmProduct;
use App\Models\UmkmTraining;
use App\Models\UmkmTrainingParticipant;
use App\Models\User;
use App\Models\UserActivityLog;
use App\Models\Village;
use App\Support\ArchiveAccess;
use App\Support\FinanceScope;
use App\Support\LocalTime;
use App\Support\MapConfiguration;
use App\Support\UmkmScope;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

class UmkmWorkspace extends Component
{
    use WithFileUploads;

    #[Locked]
    public string $section = 'umkm_dashboard';

    #[Locked]
    public ?int $villageId = null;

    public string $villageSearch = '';

    public string $search = '';

    public string $statusFilter = '';

    public int $page = 1;

    public bool $formOpen = false;

    #[Locked]
    public string $formType = '';

    #[Locked]
    public ?string $editingUid = null;

    #[Locked]
    public ?string $detailUid = null;

    public array $form = [];

    public $productPhoto = null;

    public string $residentSearch = '';

    public string $archiveSearch = '';

    public bool $workflowOpen = false;

    public ?string $workflowUid = null;

    public string $workflowTarget = '';

    public string $workflowNotes = '';

    #[Locked]
    public ?string $rosterTrainingUid = null;

    public string $rosterBusinessId = '';

    public string $rosterParticipantName = '';

    public string $rosterNotes = '';

    public ?string $notice = null;

    public ?string $error = null;

    public int $flash = 0;

    public function mount(string $section = 'umkm_dashboard'): void
    {
        abort_unless($this->user()->hasPermission('umkm.view'), 403);
        abort_unless(in_array($section, $this->sections(), true), 404);
        if ($section === 'umkm_audit') {
            abort_unless($this->user()->hasPermission('umkm.audit'), 403);
        }
        if ($section === 'umkm_reports') {
            abort_unless($this->user()->hasPermission('umkm.export'), 403);
        }
        $this->section = $section;
        if ($this->user()->scope_type === 'village') {
            $this->villageId = (int) $this->user()->scope_id;
        }
    }

    public function selectVillage(int $id, FinanceScope $scope): void
    {
        $village = $scope->villages($this->user())->findOrFail($id);
        $this->villageId = $village->id;
        $this->villageSearch = $village->name;
        $this->resetList();
    }

    public function updatedSearch(): void
    {
        $this->page = 1;
    }

    public function updatedStatusFilter(): void
    {
        $this->page = 1;
    }

    public function switchSection(string $section): void
    {
        abort_unless(in_array($section, ['umkm_businesses', 'umkm_legalities', 'umkm_products'], true), 404);
        $this->section = $section;
        $this->search = '';
        $this->statusFilter = '';
        $this->page = 1;
        $this->detailUid = null;
        $this->formOpen = false;
    }

    public function previousPage(): void
    {
        $this->page = max(1, $this->page - 1);
    }

    public function nextPage(): void
    {
        $this->page = min($this->page + 1, $this->table()['lastPage']);
    }

    public function selectResident(int $id): void
    {
        $resident = Resident::query()->where('village_id', $this->villageId)->where('life_status', 'ALIVE')->findOrFail($id);
        if ($this->user()->activeRoleCode() === 'pelaku_umkm') {
            abort_unless((int) $this->user()->resident_id === (int) $resident->id, 403);
        }
        $this->form['owner_resident_id'] = $resident->id;
        $this->residentSearch = $resident->full_name;
    }

    public function selectArchive(int $id): void
    {
        abort_unless($this->user()->hasPermission('arsip_digital.view'), 403);
        $archive = app(ArchiveAccess::class)->apply($this->user(), DigitalArchive::query())
            ->where('village_id', $this->villageId)->where('status', 'ACTIVE')->findOrFail($id);
        $this->form['digital_archive_id'] = $archive->id;
        $this->archiveSearch = $archive->title;
    }

    public function updatedFormHamletId(): void
    {
        $this->form['neighborhood_unit_id'] = null;
    }

    public function openCreate(?string $type = null, ?int $presetBusinessId = null): void
    {
        $this->authorizeAction('umkm.manage');
        $type ??= $this->typeForSection();
        abort_unless(in_array($type, ['business', 'legality', 'product', 'metric', 'training'], true), 404);
        if ($type === 'training') {
            abort_if($this->user()->activeRoleCode() === 'pelaku_umkm', 403);
        }
        $this->formType = $type;
        $this->editingUid = null;
        $this->detailUid = null;
        $this->productPhoto = null;
        $businessId = $presetBusinessId
            ? $this->businesses()->findOrFail($presetBusinessId)->id
            : $this->businesses()->orderBy('name')->value('id');
        $this->form = match ($type) {
            'business' => [
                'village_id' => $this->villageId,
                'owner_resident_id' => $this->user()->activeRoleCode() === 'pelaku_umkm' ? $this->user()->resident_id : null,
                'business_category_id' => null,
                'hamlet_id' => null,
                'neighborhood_unit_id' => null,
                'code' => '',
                'name' => '',
                'tagline' => '',
                'business_type' => 'GOODS',
                'established_year' => '',
                'scale' => 'MICRO',
                'scale_effective_on' => LocalTime::now()->toDateString(),
                'scale_basis' => '',
                'address' => '',
                'latitude' => '',
                'longitude' => '',
                'operating_hours' => '',
                'phone' => '',
                'whatsapp_number' => '',
                'instagram_handle' => '',
                'marketplace_url' => '',
                'email' => '',
                'operational_status' => 'ACTIVE',
                'is_published_in_storefront' => true,
                'notes' => '',
            ],
            'legality' => [
                'umkm_business_id' => $businessId,
                'digital_archive_id' => null,
                'type' => 'NIB',
                'document_number' => '',
                'issued_on' => '',
                'expires_on' => '',
                'status' => 'RECORDED',
                'notes' => '',
            ],
            'product' => [
                'umkm_business_id' => $businessId,
                'product_category_id' => null,
                'code' => '',
                'name' => '',
                'type' => 'GOODS',
                'unit' => 'unit',
                'price' => 0,
                'stock_status' => 'AVAILABLE',
                'description' => '',
                'is_active' => true,
                'is_featured' => false,
            ],
            'metric' => [
                'umkm_business_id' => $businessId,
                'period_month' => LocalTime::now()->startOfMonth()->format('Y-m'),
                'turnover' => 0,
                'expenses' => 0,
                'online_sales' => 0,
                'offline_sales' => 0,
                'employee_count' => 0,
                'notes' => '',
            ],
            'training' => [
                'title' => '',
                'category' => 'DIGITAL_MARKETING',
                'organizer' => 'Pemerintah Desa & Pendamping UMKM',
                'instructor_name' => '',
                'location' => 'Balai Desa',
                'training_date' => LocalTime::now()->addDays(7)->toDateString(),
                'start_time' => '08:30',
                'end_time' => '12:00',
                'quota' => 30,
                'status' => 'OPEN',
                'description' => '',
                'notes' => '',
            ],
        };
        if ($type === 'business' && $this->form['owner_resident_id']) {
            $this->residentSearch = $this->user()->resident?->full_name ?? '';
        }
        $this->formOpen = true;
    }

    public function openEdit(string $uid, ?string $type = null): void
    {
        $this->authorizeAction('umkm.manage');
        $this->formType = $type && in_array($type, ['business', 'legality', 'product', 'metric', 'training'], true)
            ? $type
            : $this->typeForSection();
        if ($this->formType === 'training') {
            abort_if($this->user()->activeRoleCode() === 'pelaku_umkm', 403);
        }
        $record = $this->record($this->formType, $uid);
        $this->editingUid = $uid;
        $this->detailUid = null;
        $this->productPhoto = null;
        $this->form = collect($record->getAttributes())
            ->except(['id', 'uid', 'created_at', 'updated_at', 'deleted_at', 'normalized_number_hash', 'created_by', 'recorded_by', 'verified_by', 'verified_at'])
            ->map(fn ($value) => $value ?? '')
            ->all();

        if ($record instanceof UmkmBusiness) {
            $this->form += ['scale_effective_on' => LocalTime::now()->toDateString(), 'scale_basis' => 'Pemutakhiran klasifikasi manual'];
            $this->form['is_published_in_storefront'] = (bool) $record->is_published_in_storefront;
            $this->residentSearch = $record->owner->full_name;
        } elseif ($record instanceof UmkmLegality) {
            $this->form['document_number'] = $record->document_number ?? '';
            $this->archiveSearch = $record->archive?->title ?? '';
        } elseif ($record instanceof UmkmProduct) {
            $this->form['is_active'] = (bool) $record->is_active;
            $this->form['is_featured'] = (bool) $record->is_featured;
            $this->form['stock_status'] = $record->stock_status ?: 'AVAILABLE';
        } elseif ($record instanceof UmkmMonthlyMetric) {
            $this->form['period_month'] = $record->period_month->format('Y-m');
        } elseif ($record instanceof UmkmTraining) {
            $this->form['training_date'] = $record->training_date?->format('Y-m-d') ?? '';
        }

        foreach (['issued_on', 'expires_on'] as $field) {
            if ($record->{$field} ?? null) {
                $this->form[$field] = $record->{$field}->format('Y-m-d');
            }
        }
        $this->formOpen = true;
    }

    public function closeForm(): void
    {
        $this->formOpen = false;
        $this->editingUid = null;
        $this->form = [];
        $this->productPhoto = null;
        $this->residentSearch = '';
        $this->archiveSearch = '';
        $this->resetValidation();
    }

    public function save(ManageUmkmBusiness $businesses, ManageUmkmRecord $records, RecordUserActivity $activity): void
    {
        $this->authorizeAction('umkm.manage');
        $record = match ($this->formType) {
            'business' => $businesses->save($this->user(), $this->editingUid ? $this->businesses()->where('uid', $this->editingUid)->firstOrFail() : null, $this->validateBusiness()),
            'legality' => $this->saveLegality($records),
            'product' => $this->saveProduct($records),
            'metric' => $this->saveMetric($records),
            'training' => $this->saveTraining($activity),
            default => abort(404),
        };
        $this->forgetStatsCache();
        $this->closeForm();
        $label = match (true) {
            $record instanceof UmkmBusiness => 'usaha',
            $record instanceof UmkmLegality => 'legalitas',
            $record instanceof UmkmProduct => 'produk',
            $record instanceof UmkmTraining => 'pelatihan & pembinaan',
            default => 'perkembangan',
        };
        $this->notice = "Data {$label} berhasil disimpan.";
        $this->error = null;
        $this->flash++;
    }

    public function openDetail(string $uid): void
    {
        $this->detailUid = $uid;
    }

    public function closeDetail(): void
    {
        $this->detailUid = null;
    }

    public function openWorkflow(string $uid, string $target): void
    {
        $business = $this->businesses()->where('uid', $uid)->firstOrFail();
        $permission = match ($target) {
            'SUBMITTED' => 'umkm.submit', 'VERIFIED', 'REVISION_REQUIRED' => 'umkm.verify', 'APPROVED', 'REJECTED' => 'umkm.approve', default => abort(404)
        };
        abort_unless($this->user()->hasPermission($permission), 403);
        $this->workflowUid = $business->uid;
        $this->workflowTarget = $target;
        $this->workflowNotes = '';
        $this->workflowOpen = true;
    }

    public function closeWorkflow(): void
    {
        $this->workflowOpen = false;
        $this->workflowUid = null;
        $this->workflowTarget = '';
        $this->workflowNotes = '';
        $this->resetValidation();
    }

    public function applyWorkflow(ManageUmkmBusiness $manager): void
    {
        $business = $this->businesses()->where('uid', $this->workflowUid)->firstOrFail();
        $manager->transition($this->user(), $business, $this->workflowTarget, trim($this->workflowNotes) ?: null);
        $this->forgetStatsCache();
        $this->closeWorkflow();
        $this->detailUid = null;
        $this->notice = 'Status verifikasi usaha berhasil diperbarui.';
        $this->flash++;
    }

    public function openTrainingRoster(string $uid): void
    {
        $this->authorizeAction('umkm.view');
        $training = $this->trainings()->where('uid', $uid)->firstOrFail();
        $this->rosterTrainingUid = $training->uid;
        $this->rosterBusinessId = '';
        $this->rosterParticipantName = '';
        $this->rosterNotes = '';
        $this->resetValidation();
    }

    public function closeTrainingRoster(): void
    {
        $this->rosterTrainingUid = null;
        $this->rosterBusinessId = '';
        $this->rosterParticipantName = '';
        $this->rosterNotes = '';
    }

    public function addTrainingParticipant(RecordUserActivity $activity): void
    {
        $this->authorizeAction('umkm.manage');
        abort_unless($this->rosterTrainingUid, 422);
        $training = $this->trainings()->where('uid', $this->rosterTrainingUid)->firstOrFail();

        $validated = $this->validate([
            'rosterBusinessId' => ['required', 'integer'],
            'rosterParticipantName' => ['nullable', 'string', 'max:160'],
            'rosterNotes' => ['nullable', 'string', 'max:500'],
        ], [
            'rosterBusinessId.required' => 'Pilih pelaku/usaha UMKM yang didaftarkan.',
        ]);

        $business = $this->businesses()->with('owner')->findOrFail((int) $validated['rosterBusinessId']);

        if ($training->quota && $training->participants()->count() >= $training->quota) {
            throw ValidationException::withMessages(['rosterBusinessId' => 'Kuota peserta pelatihan sudah penuh.']);
        }

        if ($training->participants()->where('umkm_business_id', $business->id)->exists()) {
            throw ValidationException::withMessages(['rosterBusinessId' => 'Usaha ini sudah terdaftar pada pelatihan tersebut.']);
        }

        $participant = $training->participants()->create([
            'umkm_business_id' => $business->id,
            'participant_name' => trim((string) ($validated['rosterParticipantName'] ?: $business->owner?->full_name ?: $business->name)),
            'attendance_status' => 'REGISTERED',
            'notes' => trim((string) ($validated['rosterNotes'] ?? '')) ?: null,
            'registered_by' => $this->user()->id,
        ]);

        $activity->handle($this->user(), 'UMKM_TRAINING_PARTICIPANT_ADDED', "Mendaftarkan {$business->name} ke pelatihan {$training->title}.", $participant, null, $participant->toArray(), (int) $this->villageId);

        $this->rosterBusinessId = '';
        $this->rosterParticipantName = '';
        $this->rosterNotes = '';
        $this->notice = "{$business->name} berhasil didaftarkan sebagai peserta pelatihan.";
        $this->flash++;
    }

    public function updateParticipantStatus(string $participantUid, string $status, RecordUserActivity $activity): void
    {
        $this->authorizeAction('umkm.manage');
        abort_if($this->user()->activeRoleCode() === 'pelaku_umkm', 403);
        abort_unless(array_key_exists($status, UmkmTrainingParticipant::ATTENDANCE_STATUSES), 422);

        $participant = UmkmTrainingParticipant::query()
            ->with(['training', 'business'])
            ->where('uid', $participantUid)
            ->whereHas('training', fn (Builder $q) => $q->where('village_id', $this->villageId))
            ->firstOrFail();

        $certificate = $participant->certificate_number;
        if ($status === 'COMPLETED' && ! $certificate) {
            $certificate = sprintf('SERT-UMKM/%s/%03d', LocalTime::now()->format('Ym'), $participant->id);
        }

        $before = $participant->toArray();
        $participant->update([
            'attendance_status' => $status,
            'certificate_number' => $certificate,
        ]);

        $activity->handle($this->user(), 'UMKM_TRAINING_PARTICIPANT_UPDATED', "Memperbarui kehadiran peserta {$participant->business?->name}.", $participant, $before, $participant->fresh()->toArray(), (int) $this->villageId);
        $this->notice = 'Status kehadiran peserta diperbarui.';
        $this->flash++;
    }

    public function removeTrainingParticipant(string $participantUid, RecordUserActivity $activity): void
    {
        $this->authorizeAction('umkm.manage');
        $participant = UmkmTrainingParticipant::query()
            ->with(['training', 'business'])
            ->where('uid', $participantUid)
            ->whereHas('training', fn (Builder $q) => $q->where('village_id', $this->villageId))
            ->firstOrFail();

        if ($this->user()->activeRoleCode() === 'pelaku_umkm') {
            abort_unless($participant->business && (int) $participant->business->owner_resident_id === (int) $this->user()->resident_id, 403);
        }

        $before = $participant->toArray();
        $name = $participant->business?->name ?? 'Peserta';
        $participant->delete();
        $activity->handle($this->user(), 'UMKM_TRAINING_PARTICIPANT_REMOVED', "Menghapus peserta {$name} dari pelatihan.", $participant->training, $before, null, (int) $this->villageId);
        $this->notice = "{$name} dihapus dari daftar peserta.";
        $this->flash++;
    }

    public function render(FinanceScope $villageScope): View
    {
        abort_unless($this->user()->hasPermission('umkm.view'), 403);
        if ($this->section === 'umkm_audit') {
            abort_unless($this->user()->hasPermission('umkm.audit'), 403);
        }

        $isForm = $this->formOpen;
        $village = $this->villageId ? Village::query()->find($this->villageId) : null;
        $rosterTraining = $this->rosterTrainingUid
            ? $this->trainings()->with(['participants.business.owner'])->where('uid', $this->rosterTrainingUid)->first()
            : null;

        return view('livewire.umkm-workspace', [
            'table' => $this->table(),
            'stats' => $this->stats(),
            'detail' => $this->detail(),
            'village' => $village,
            'rosterTraining' => $rosterTraining,
            'sectionTitle' => $this->sectionTitle(),
            'businessCategories' => $isForm ? BusinessCategory::query()->where('is_active', true)->orderBy('name')->get() : collect(),
            'productCategories' => $isForm ? ProductCategory::query()->where('is_active', true)->orderBy('name')->get() : collect(),
            'businessOptions' => ($isForm || $rosterTraining) ? $this->businesses()->with('owner')->orderBy('name')->get() : collect(),
            'hamlets' => $isForm && $this->villageId ? Hamlet::query()->where('village_id', $this->villageId)->where('is_active', true)->orderBy('name')->get() : collect(),
            'neighborhoodUnits' => $isForm && ! empty($this->form['hamlet_id']) ? NeighborhoodUnit::query()->where('hamlet_id', $this->form['hamlet_id'])->where('is_active', true)->orderBy('rw')->orderBy('rt')->get() : collect(),
            'residentOptions' => $this->residentOptions(),
            'archiveOptions' => $this->archiveOptions(),
            'villageOptions' => $this->villageOptions($villageScope),
            'mapPickerOptions' => ($isForm && $this->formType === 'business' && $village)
                ? MapConfiguration::options($this->user(), $village, $this->form['address'] ?? null, ['editable' => true, 'selectionZoom' => 16])
                : null,
            'canManage' => $this->user()->hasPermission('umkm.manage'),
            'canManageTrainings' => $this->user()->hasPermission('umkm.manage') && $this->user()->activeRoleCode() !== 'pelaku_umkm',
            'canSubmit' => $this->user()->hasPermission('umkm.submit'),
            'canVerify' => $this->user()->hasPermission('umkm.verify'),
            'canApprove' => $this->user()->hasPermission('umkm.approve'),
            'canExport' => $this->user()->hasPermission('umkm.export'),
        ]);
    }

    private function validateBusiness(): array
    {
        $id = $this->editingUid ? $this->businesses()->where('uid', $this->editingUid)->value('id') : null;

        return $this->validate([
            'form.village_id' => ['required', 'integer'],
            'form.owner_resident_id' => ['required', 'integer'],
            'form.business_category_id' => ['required', 'integer'],
            'form.hamlet_id' => ['nullable', 'integer'],
            'form.neighborhood_unit_id' => ['nullable', 'integer'],
            'form.code' => ['required', 'string', 'max:40', Rule::unique('umkm_businesses', 'code')->where('village_id', $this->villageId)->ignore($id)],
            'form.name' => ['required', 'string', 'max:255'],
            'form.tagline' => ['nullable', 'string', 'max:255'],
            'form.business_type' => ['required', Rule::in(['GOODS', 'SERVICE', 'MIXED'])],
            'form.established_year' => ['nullable', 'integer', 'between:1900,'.now()->year],
            'form.scale' => ['required', Rule::in(['MICRO', 'SMALL', 'MEDIUM'])],
            'form.scale_effective_on' => ['required', 'date', 'before_or_equal:'.LocalTime::now()->toDateString()],
            'form.scale_basis' => ['required', 'string', 'max:2000'],
            'form.address' => ['required', 'string', 'max:2000'],
            'form.latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'form.longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'form.operating_hours' => ['nullable', 'string', 'max:255'],
            'form.phone' => ['nullable', 'string', 'max:32'],
            'form.whatsapp_number' => ['nullable', 'string', 'max:32'],
            'form.instagram_handle' => ['nullable', 'string', 'max:120'],
            'form.marketplace_url' => ['nullable', 'url', 'max:255'],
            'form.email' => ['nullable', 'email', 'max:255'],
            'form.operational_status' => ['required', Rule::in(['ACTIVE', 'INACTIVE', 'CLOSED'])],
            'form.is_published_in_storefront' => ['boolean'],
            'form.notes' => ['nullable', 'string', 'max:3000'],
        ])['form'];
    }

    private function saveLegality(ManageUmkmRecord $manager): UmkmLegality
    {
        $data = $this->validate([
            'form.umkm_business_id' => ['required', 'integer'],
            'form.digital_archive_id' => ['nullable', 'integer'],
            'form.type' => ['required', Rule::in(['NIB', 'BUSINESS_LICENSE', 'HALAL', 'PIRT', 'BPOM', 'TRADEMARK', 'NPWP', 'OTHER'])],
            'form.document_number' => ['nullable', 'required_unless:form.type,OTHER', 'string', 'max:255'],
            'form.issued_on' => ['nullable', 'date'],
            'form.expires_on' => ['nullable', 'date', 'after_or_equal:form.issued_on'],
            'form.status' => ['required', Rule::in(['RECORDED', 'VERIFIED', 'EXPIRED', 'REVOKED'])],
            'form.notes' => ['nullable', 'string', 'max:3000'],
        ])['form'];
        $business = $this->businesses()->findOrFail($data['umkm_business_id']);
        $record = $this->editingUid ? $this->legalities()->where('uid', $this->editingUid)->firstOrFail() : null;

        return $manager->saveLegality($this->user(), $business, $record, $data);
    }

    private function saveProduct(ManageUmkmRecord $manager): UmkmProduct
    {
        $validated = $this->validate([
            'form.umkm_business_id' => ['required', 'integer'],
            'form.product_category_id' => ['required', 'integer'],
            'form.code' => ['required', 'string', 'max:40'],
            'form.name' => ['required', 'string', 'max:255'],
            'form.type' => ['required', Rule::in(['GOODS', 'SERVICE'])],
            'form.unit' => ['required', Rule::in(['unit', 'pcs', 'pack', 'kg', 'gram', 'liter', 'portion', 'service'])],
            'form.price' => ['required', 'numeric', 'min:0'],
            'form.stock_status' => ['nullable', Rule::in(array_keys(UmkmProduct::STOCK_STATUSES))],
            'form.description' => ['nullable', 'string', 'max:3000'],
            'form.is_active' => ['boolean'],
            'form.is_featured' => ['boolean'],
            'productPhoto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);
        $data = $validated['form'];
        $business = $this->businesses()->findOrFail($data['umkm_business_id']);
        $record = $this->editingUid ? $this->products()->where('uid', $this->editingUid)->firstOrFail() : null;
        if (UmkmProduct::query()->where('umkm_business_id', $business->id)->where('code', strtoupper(trim($data['code'])))->when($record, fn ($q) => $q->whereKeyNot($record->id))->exists()) {
            throw ValidationException::withMessages(['form.code' => 'Kode produk sudah digunakan pada usaha ini.']);
        }

        if ($this->productPhoto) {
            $newPath = $this->productPhoto->store("umkm-products/{$business->village_id}", 'local');
            if ($record?->photo_path && Storage::disk('local')->exists($record->photo_path)) {
                Storage::disk('local')->delete($record->photo_path);
            }
            $data['photo_path'] = $newPath;
        }

        return $manager->saveProduct($this->user(), $business, $record, $data);
    }

    private function saveMetric(ManageUmkmRecord $manager): UmkmMonthlyMetric
    {
        $data = $this->validate([
            'form.umkm_business_id' => ['required', 'integer'],
            'form.period_month' => ['required', 'date_format:Y-m'],
            'form.turnover' => ['required', 'numeric', 'min:0'],
            'form.expenses' => ['required', 'numeric', 'min:0'],
            'form.online_sales' => ['required', 'numeric', 'min:0'],
            'form.offline_sales' => ['required', 'numeric', 'min:0'],
            'form.employee_count' => ['required', 'integer', 'min:0'],
            'form.notes' => ['nullable', 'string', 'max:3000'],
        ])['form'];
        $business = $this->businesses()->findOrFail($data['umkm_business_id']);
        $record = $this->editingUid ? $this->metrics()->where('uid', $this->editingUid)->firstOrFail() : null;

        return $manager->saveMetric($this->user(), $business, $record, $data);
    }

    private function saveTraining(RecordUserActivity $activity): UmkmTraining
    {
        abort_if($this->user()->activeRoleCode() === 'pelaku_umkm', 403);
        $data = $this->validate([
            'form.title' => ['required', 'string', 'max:200'],
            'form.category' => ['required', Rule::in(array_keys(UmkmTraining::CATEGORIES))],
            'form.organizer' => ['nullable', 'string', 'max:160'],
            'form.instructor_name' => ['nullable', 'string', 'max:160'],
            'form.location' => ['required', 'string', 'max:200'],
            'form.training_date' => ['required', 'date'],
            'form.start_time' => ['required', 'string', 'max:10'],
            'form.end_time' => ['required', 'string', 'max:10'],
            'form.quota' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'form.status' => ['required', Rule::in(array_keys(UmkmTraining::STATUSES))],
            'form.description' => ['nullable', 'string', 'max:2000'],
            'form.notes' => ['nullable', 'string', 'max:2000'],
        ])['form'];

        $existing = $this->editingUid ? $this->trainings()->where('uid', $this->editingUid)->firstOrFail() : null;
        $before = $existing?->toArray();
        $payload = [
            'village_id' => $this->villageId,
            'title' => trim($data['title']),
            'category' => $data['category'],
            'organizer' => trim((string) ($data['organizer'] ?? '')) ?: null,
            'instructor_name' => trim((string) ($data['instructor_name'] ?? '')) ?: null,
            'location' => trim($data['location']),
            'training_date' => $data['training_date'],
            'start_time' => trim($data['start_time']),
            'end_time' => trim($data['end_time']),
            'quota' => ($data['quota'] ?? '') !== '' ? (int) $data['quota'] : null,
            'status' => $data['status'],
            'description' => trim((string) ($data['description'] ?? '')) ?: null,
            'notes' => trim((string) ($data['notes'] ?? '')) ?: null,
        ];

        if ($existing) {
            $existing->update($payload);
            $training = $existing->fresh();
            $activity->handle($this->user(), 'UMKM_TRAINING_UPDATED', "Memperbarui jadwal pembinaan {$training->title}.", $training, $before, $training->toArray(), (int) $this->villageId);
        } else {
            $training = UmkmTraining::query()->create([...$payload, 'created_by' => $this->user()->id]);
            $activity->handle($this->user(), 'UMKM_TRAINING_CREATED', "Membuat jadwal pembinaan {$training->title}.", $training, null, $training->toArray(), (int) $this->villageId);
        }

        return $training;
    }

    private function table(): array
    {
        if (! $this->villageId || in_array($this->section, ['umkm_dashboard', 'umkm_reports'], true)) {
            return $this->emptyTable();
        }
        $query = match ($this->section) {
            'umkm_businesses' => $this->businesses()->with(['owner', 'category', 'hamlet'])->withCount(['products', 'legalities']),
            'umkm_legalities' => $this->legalities()->with(['business.owner', 'archive']),
            'umkm_products' => $this->products()->with(['business', 'category']),
            'umkm_metrics' => $this->metrics()->with('business'),
            'umkm_trainings' => $this->trainings()->withCount('participants'),
            'umkm_audit' => UserActivityLog::query()->with('actor')->where('village_id', $this->villageId)->where('action', 'like', 'UMKM_%'),
            default => abort(404),
        };
        if ($this->statusFilter !== '') {
            if ($this->section === 'umkm_businesses') {
                $query->where('verification_status', $this->statusFilter);
            } elseif (in_array($this->section, ['umkm_legalities', 'umkm_trainings'], true)) {
                $query->where('status', $this->statusFilter);
            }
        }
        $this->applySearch($query);
        $paginator = $query->latest('id')->paginate(10, ['*'], 'page', $this->page);

        return ['rows' => collect($paginator->items()), 'total' => $paginator->total(), 'from' => $paginator->firstItem() ?? 0, 'to' => $paginator->lastItem() ?? 0, 'page' => $paginator->currentPage(), 'lastPage' => $paginator->lastPage()];
    }

    private function applySearch(Builder $query): void
    {
        if ($this->search === '') {
            return;
        }
        $term = '%'.$this->search.'%';
        $query->where(function (Builder $nested) use ($term): void {
            if ($this->section === 'umkm_businesses') {
                $nested->where('code', 'like', $term)->orWhere('name', 'like', $term)->orWhereHas('owner', fn ($owner) => $owner->where('full_name', 'like', $term)->orWhere('nik', 'like', $term));
            } elseif ($this->section === 'umkm_legalities') {
                $nested->where('type', 'like', $term)->orWhereHas('business', fn ($business) => $business->where('name', 'like', $term));
            } elseif ($this->section === 'umkm_products') {
                $nested->where('code', 'like', $term)->orWhere('name', 'like', $term)->orWhereHas('business', fn ($business) => $business->where('name', 'like', $term));
            } elseif ($this->section === 'umkm_metrics') {
                $nested->whereHas('business', fn ($business) => $business->where('name', 'like', $term));
            } elseif ($this->section === 'umkm_trainings') {
                $nested->where('title', 'like', $term)->orWhere('location', 'like', $term)->orWhere('instructor_name', 'like', $term);
            } else {
                $nested->where('action', 'like', $term)->orWhere('description', 'like', $term)->orWhereHas('actor', fn ($actor) => $actor->where('name', 'like', $term));
            }
        });
    }

    private function stats(): array
    {
        if (! $this->villageId || ! in_array($this->section, ['umkm_dashboard', 'umkm_reports'], true)) {
            return [
                'owners' => 0, 'businesses' => 0, 'products' => 0, 'legalities' => 0, 'trainings' => 0, 'turnover' => 0, 'expenses' => 0,
                'netProfit' => 0, 'employees' => 0, 'upgrades' => 0, 'mappedBusinesses' => 0,
                'upcomingTrainings' => 0, 'expiringLegalities' => [], 'byScale' => [], 'byCategory' => [],
            ];
        }

        $resolver = function (): array {
            $approved = $this->businesses()->where('verification_status', 'APPROVED')->where('operational_status', 'ACTIVE');
            $ids = (clone $approved)->select('umkm_businesses.id');
            $histories = $this->businesses()->with(['scaleHistories' => fn ($q) => $q->orderBy('effective_on')])->where('verification_status', 'APPROVED')->get();
            $ranks = ['MICRO' => 1, 'SMALL' => 2, 'MEDIUM' => 3];
            $upgrades = $histories->filter(function (UmkmBusiness $business) use ($ranks): bool {
                $scales = $business->scaleHistories->pluck('scale')->values();

                return $scales->count() > 1 && ($ranks[$scales->last()] ?? 0) > ($ranks[$scales->first()] ?? 0);
            })->count();

            $latestMonth = $this->metrics()->whereIn('umkm_business_id', clone $ids)->max('period_month')
                ?: LocalTime::now()->startOfMonth()->toDateString();
            $metrics = $this->metrics()->whereIn('umkm_business_id', clone $ids)->whereDate('period_month', $latestMonth);
            $turnover = (float) (clone $metrics)->sum('turnover');
            $expenses = (float) (clone $metrics)->sum('expenses');

            $soonDate = LocalTime::now()->addDays(30)->toDateString();
            $expiringLegalities = $this->legalities()
                ->with('business:id,name')
                ->whereNotNull('expires_on')
                ->whereDate('expires_on', '<=', $soonDate)
                ->whereIn('status', ['RECORDED', 'VERIFIED', 'EXPIRED'])
                ->orderBy('expires_on')
                ->limit(6)
                ->get()
                ->map(fn (UmkmLegality $leg): array => [
                    'business' => $leg->business?->name ?? '-',
                    'type' => $leg->type,
                    'expires_on' => $leg->expires_on?->format('d/m/Y') ?? '-',
                    'is_expired' => $leg->expires_on?->isPast() ?? false,
                ])
                ->all();

            return [
                'owners' => (clone $approved)->distinct()->count('owner_resident_id'),
                'businesses' => (clone $approved)->count(),
                'products' => $this->products()->whereIn('umkm_business_id', clone $ids)->where('is_active', true)->count(),
                'legalities' => $this->legalities()->where('status', 'VERIFIED')->count(),
                'trainings' => $this->trainings()->count(),
                'turnover' => $turnover,
                'expenses' => $expenses,
                'netProfit' => $turnover - $expenses,
                'employees' => (int) (clone $metrics)->sum('employee_count'),
                'upgrades' => $upgrades,
                'mappedBusinesses' => (clone $approved)->whereNotNull('latitude')->whereNotNull('longitude')->count(),
                'upcomingTrainings' => $this->trainings()->whereIn('status', ['PLANNED', 'OPEN', 'ONGOING'])->count(),
                'expiringLegalities' => $expiringLegalities,
                'byScale' => (clone $approved)->selectRaw('scale, count(*) as total')->groupBy('scale')->pluck('total', 'scale')->all(),
                'byCategory' => (clone $approved)->join('business_categories', 'business_categories.id', '=', 'umkm_businesses.business_category_id')->selectRaw('business_categories.name, count(*) as total')->groupBy('business_categories.name')->orderByDesc('total')->limit(6)->pluck('total', 'name')->all(),
            ];
        };

        if (app()->runningUnitTests()) {
            return $resolver();
        }

        return Cache::remember("umkm_stats_{$this->villageId}", 30, $resolver);
    }

    private function forgetStatsCache(): void
    {
        if ($this->villageId) {
            Cache::forget("umkm_stats_{$this->villageId}");
        }
    }

    private function detail(): ?Model
    {
        if (! $this->detailUid) {
            return null;
        }

        return match ($this->section) {
            'umkm_businesses' => $this->businesses()->with(['owner', 'category', 'hamlet', 'neighborhoodUnit', 'legalities.archive', 'products.category', 'monthlyMetrics', 'events.actor', 'scaleHistories.recorder', 'trainingParticipations.training'])->where('uid', $this->detailUid)->firstOrFail(),
            'umkm_legalities' => $this->legalities()->with(['business.owner', 'archive'])->where('uid', $this->detailUid)->firstOrFail(),
            'umkm_products' => $this->products()->with(['business.owner', 'category'])->where('uid', $this->detailUid)->firstOrFail(),
            'umkm_metrics' => $this->metrics()->with('business.owner')->where('uid', $this->detailUid)->firstOrFail(),
            'umkm_trainings' => $this->trainings()->with(['participants.business.owner', 'creator'])->where('uid', $this->detailUid)->firstOrFail(),
            default => null,
        };
    }

    private function businesses(): Builder
    {
        return app(UmkmScope::class)->apply($this->user(), UmkmBusiness::query())->where('village_id', $this->villageId);
    }

    private function legalities(): Builder
    {
        return app(UmkmScope::class)->apply($this->user(), UmkmLegality::query())->whereHas('business', fn ($q) => $q->where('village_id', $this->villageId));
    }

    private function products(): Builder
    {
        return app(UmkmScope::class)->apply($this->user(), UmkmProduct::query())->whereHas('business', fn ($q) => $q->where('village_id', $this->villageId));
    }

    private function metrics(): Builder
    {
        return app(UmkmScope::class)->apply($this->user(), UmkmMonthlyMetric::query())->whereHas('business', fn ($q) => $q->where('village_id', $this->villageId));
    }

    private function trainings(): Builder
    {
        return UmkmTraining::query()->where('village_id', $this->villageId);
    }

    private function record(string $type, string $uid): Model
    {
        return match ($type) {
            'business' => $this->businesses()->with('owner')->where('uid', $uid)->firstOrFail(),
            'legality' => $this->legalities()->with('archive')->where('uid', $uid)->firstOrFail(),
            'product' => $this->products()->where('uid', $uid)->firstOrFail(),
            'metric' => $this->metrics()->where('uid', $uid)->firstOrFail(),
            'training' => $this->trainings()->where('uid', $uid)->firstOrFail(),
            default => abort(404),
        };
    }

    private function residentOptions(): array
    {
        if (! $this->villageId || mb_strlen($this->residentSearch) < 2) {
            return [];
        }
        $query = Resident::query()->where('village_id', $this->villageId)->where('life_status', 'ALIVE');
        if ($this->user()->activeRoleCode() === 'pelaku_umkm') {
            $query->whereKey($this->user()->resident_id);
        }

        return $query->where(fn ($q) => $q->where('full_name', 'like', '%'.$this->residentSearch.'%')->orWhere('nik', 'like', '%'.$this->residentSearch.'%'))->limit(12)->get()->map(fn ($resident) => ['value' => $resident->id, 'label' => $resident->full_name, 'description' => 'NIK ••••'.substr($resident->nik, -4)])->all();
    }

    private function archiveOptions(): array
    {
        if (! $this->user()->hasPermission('arsip_digital.view')) {
            return [];
        }
        if (! $this->villageId || mb_strlen($this->archiveSearch) < 2) {
            return [];
        }

        return app(ArchiveAccess::class)->apply($this->user(), DigitalArchive::query())->where('village_id', $this->villageId)->where('status', 'ACTIVE')->where(fn ($q) => $q->where('title', 'like', '%'.$this->archiveSearch.'%')->orWhere('archive_number', 'like', '%'.$this->archiveSearch.'%'))->limit(12)->get()->map(fn ($archive) => ['value' => $archive->id, 'label' => $archive->title, 'description' => $archive->archive_number])->all();
    }

    private function villageOptions(FinanceScope $scope): array
    {
        if (mb_strlen($this->villageSearch) < 2) {
            return [];
        }

        return $scope->villages($this->user())->where('name', 'like', '%'.$this->villageSearch.'%')->limit(15)->get()->map(fn ($village) => ['value' => $village->id, 'label' => $village->name, 'description' => $village->code])->all();
    }

    private function authorizeAction(string $permission): void
    {
        abort_unless($this->user()->hasPermission($permission) && $this->villageId && app(FinanceScope::class)->allowsVillage($this->user(), $this->villageId), 403);
    }

    private function user(): User
    {
        return auth()->user() ?? User::query()->findOrFail(session('smart_village_user_id'));
    }

    private function emptyTable(): array
    {
        return ['rows' => collect(), 'total' => 0, 'from' => 0, 'to' => 0, 'page' => 1, 'lastPage' => 1];
    }

    private function resetList(): void
    {
        $this->search = '';
        $this->statusFilter = '';
        $this->page = 1;
        $this->closeForm();
        $this->closeDetail();
        $this->closeTrainingRoster();
    }

    private function sections(): array
    {
        return ['umkm_dashboard', 'umkm_businesses', 'umkm_legalities', 'umkm_products', 'umkm_metrics', 'umkm_trainings', 'umkm_reports', 'umkm_audit'];
    }

    private function typeForSection(): string
    {
        return [
            'umkm_businesses' => 'business',
            'umkm_legalities' => 'legality',
            'umkm_products' => 'product',
            'umkm_metrics' => 'metric',
            'umkm_trainings' => 'training',
        ][$this->section] ?? abort(404);
    }

    private function sectionTitle(): string
    {
        return [
            'umkm_businesses' => 'Data Usaha',
            'umkm_legalities' => 'Legalitas Usaha',
            'umkm_products' => 'Produk & Jasa',
            'umkm_metrics' => 'Perkembangan Bulanan',
            'umkm_trainings' => 'Pembinaan & Pelatihan Kewirausahaan',
            'umkm_audit' => 'Audit Trail UMKM',
        ][$this->section] ?? 'UMKM';
    }
}
