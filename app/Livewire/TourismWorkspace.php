<?php

namespace App\Livewire;

use App\Actions\ManageTourism;
use App\Actions\ManageTourismMedia;
use App\Models\TourismAttraction;
use App\Models\TourismCategory;
use App\Models\TourismDailyVisit;
use App\Models\TourismDestination;
use App\Models\TourismDestinationMedium;
use App\Models\TourismFacility;
use App\Models\User;
use App\Models\UserActivityLog;
use App\Models\Village;
use App\Support\FinanceScope;
use App\Support\LocalTime;
use App\Support\MapConfiguration;
use App\Support\TourismScope;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\WithFileUploads;

class TourismWorkspace extends Component
{
    use WithFileUploads;

    #[Locked]
    public string $section = 'tourism_dashboard';

    #[Locked]
    public ?int $villageId = null;

    public string $villageSearch = '';

    public string $search = '';

    public string $statusFilter = '';

    public string $archiveFilter = 'active';

    public int $page = 1;

    public bool $formOpen = false;

    #[Locked]
    public string $formType = '';

    #[Locked]
    public ?string $editingUid = null;

    #[Locked]
    public ?string $detailUid = null;

    public array $form = [];

    public bool $mutationOpen = false;

    public string $mutationType = '';

    public ?string $mutationUid = null;

    public string $mutationReason = '';

    public int $mutationVersion = 0;

    public ?int $mutationTargetDestinationId = null;

    public string $mutationTargetDate = '';

    public $photo = null;

    public string $photoCaption = '';

    public $coverPhoto = null;

    public bool $coverModalOpen = false;

    public bool $facilityModalOpen = false;

    public ?int $editingFacilityId = null;

    public string $facilityCategory = 'HOTEL';

    public string $facilityName = '';

    public string $facilityDistance = '';

    public string $facilityDescription = '';

    public $facilityDocument = null;

    public ?string $existingFacilityDocName = null;

    public ?string $existingFacilityDocUid = null;

    public ?string $notice = null;

    public int $flash = 0;

    public function mount(string $section = 'tourism_dashboard'): void
    {
        abort_unless($this->user()->hasPermission('pariwisata.view'), 403);
        abort_unless(in_array($section, $this->sections(), true), 404);
        if ($section === 'tourism_audit') {
            abort_unless($this->user()->hasPermission('pariwisata.audit'), 403);
        } if ($section === 'tourism_reports') {
            abort_unless($this->user()->hasPermission('pariwisata.export'), 403);
        }
        $this->section = $section;
        if ($this->user()->scope_type === 'village') {
            $this->villageId = (int) $this->user()->scope_id;
        }
    }

    public function selectVillage(int $id, FinanceScope $scope): void
    {
        $v = $scope->villages($this->user())->findOrFail($id);
        $this->villageId = $v->id;
        $this->villageSearch = $v->name;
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

    public function updatedArchiveFilter(): void
    {
        $this->page = 1;
    }

    public function previousPage(): void
    {
        $this->page = max(1, $this->page - 1);
    }

    public function nextPage(): void
    {
        $this->page = min($this->page + 1, $this->table()['lastPage']);
    }

    public function openCreate(?string $type = null): void
    {
        $this->authorizeManage();
        $type ??= $this->typeForSection();
        $this->formType = $type;
        $this->editingUid = null;
        $destinationId = $this->destinations()->orderBy('name')->value('id');
        $this->form = match ($type) {
            'destination' => [
                'village_id' => $this->villageId,
                'tourism_category_id' => null,
                'code' => '',
                'name' => '',
                'tagline' => '',
                'description' => '',
                'address' => '',
                'latitude' => '',
                'longitude' => '',
                'operating_hours' => '',
                'ticket_price' => 0,
                'ticket_note' => '',
                'manager_name' => '',
                'whatsapp_number' => '',
                'instagram_handle' => '',
                'facilities' => [],
                'operational_status' => 'ACTIVE',
                'is_published' => true,
                'is_featured' => false,
                'duplicate_reason' => '',
            ],
            'attraction' => ['tourism_destination_id' => $destinationId, 'code' => '', 'name' => '', 'type' => 'CULTURE', 'description' => '', 'is_active' => true],
            'visit' => ['tourism_destination_id' => $destinationId, 'visit_date' => LocalTime::now()->toDateString(), 'domestic_count' => 0, 'international_count' => 0, 'unclassified_count' => 0, 'source_type' => 'GUEST_BOOK', 'source_note' => '', 'notes' => '', 'lock_version' => 1, 'correction_reason' => ''],
            default => abort(404)
        };
        $this->formOpen = true;
    }

    public function openEdit(string $uid): void
    {
        $this->authorizeManage();
        $this->formType = $this->typeForSection();
        $record = $this->record($this->formType, $uid);
        $this->editingUid = $uid;
        $this->form = collect($record->getAttributes())->except(['id', 'uid', 'created_at', 'updated_at', 'deleted_at', 'created_by', 'recorded_by', 'updated_by', 'cancelled_by', 'cancelled_at', 'cancellation_reason', 'status'])->map(fn ($v) => $v ?? '')->all();
        if ($record instanceof TourismDestination) {
            $this->form['facilities'] = $record->facilities ?? [];
            $this->form['is_published'] = (bool) $record->is_published;
            $this->form['is_featured'] = (bool) $record->is_featured;
            $this->form['ticket_price'] = (int) $record->ticket_price;
        } if ($record instanceof TourismDailyVisit) {
            $this->form['visit_date'] = $record->visit_date->toDateString();
            $this->form['correction_reason'] = '';
        }
        $this->formOpen = true;
    }

    public function closeForm(): void
    {
        $this->formOpen = false;
        $this->editingUid = null;
        $this->form = [];
        $this->coverPhoto = null;
        $this->resetValidation();
    }

    public function save(ManageTourism $manager): void
    {
        $this->authorizeManage();
        if ($this->formType === 'destination') {
            $this->validate(['coverPhoto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120']]);
            $existing = $this->editingUid ? $this->destinations(true)->where('uid', $this->editingUid)->firstOrFail() : null;
            $saved = $manager->saveDestination($this->user(), $existing, $this->validateDestination());

            if ($this->coverPhoto) {
                if ($saved->cover_photo_path && Storage::disk('local')->exists($saved->cover_photo_path)) {
                    Storage::disk('local')->delete($saved->cover_photo_path);
                }
                $saved->update([
                    'cover_photo_path' => $this->coverPhoto->store("tourism/covers/{$saved->village_id}", 'local'),
                    'cover_photo_mime' => $this->coverPhoto->getMimeType() ?: 'image/jpeg',
                ]);
            }
        } elseif ($this->formType === 'attraction') {
            $data = $this->validateAttraction();
            $destination = $this->destinations()->findOrFail($data['tourism_destination_id']);
            $manager->saveAttraction($this->user(), $destination, $this->editingUid ? $this->attractions(true)->where('uid', $this->editingUid)->firstOrFail() : null, $data);
        } else {
            $data = $this->validateVisit();
            $destination = $this->destinations()->findOrFail($data['tourism_destination_id']);
            $manager->saveVisit($this->user(), $destination, $this->editingUid ? $this->visits()->where('uid', $this->editingUid)->firstOrFail() : null, $data);
        }
        $this->closeForm();
        $this->notice = 'Data pariwisata berhasil disimpan.';
        $this->flash++;
    }

    public function openDetail(string $uid): void
    {
        $this->detailUid = $uid;
    }

    public function closeDetail(): void
    {
        $this->detailUid = null;
        $this->photo = null;
        $this->photoCaption = '';
    }

    public function uploadPhoto(ManageTourismMedia $manager): void
    {
        $this->validate(['photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'], 'photoCaption' => ['nullable', 'string', 'max:500']]);
        $destination = $this->destinations(true)->where('uid', $this->detailUid)->firstOrFail();
        $manager->upload($this->user(), $destination, $this->photo, $this->photoCaption);
        $this->photo = null;
        $this->photoCaption = '';
        $this->notice = 'Foto berhasil ditambahkan.';
        $this->flash++;
    }

    public function openCoverModal(): void
    {
        $this->authorizeManage();
        $this->destinations(true)->where('uid', $this->detailUid)->firstOrFail();
        $this->coverPhoto = null;
        $this->resetValidation();
        $this->coverModalOpen = true;
    }

    public function closeCoverModal(): void
    {
        $this->coverModalOpen = false;
        $this->coverPhoto = null;
        $this->resetValidation();
    }

    public function saveCoverPhoto(): void
    {
        $this->authorizeManage();
        $destination = $this->destinations(true)->where('uid', $this->detailUid)->firstOrFail();

        $this->validate([
            'coverPhoto' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [], [
            'coverPhoto' => 'Foto Sampul Wisata',
        ]);

        if ($destination->cover_photo_path && Storage::disk('local')->exists($destination->cover_photo_path)) {
            Storage::disk('local')->delete($destination->cover_photo_path);
        }

        $destination->update([
            'cover_photo_path' => $this->coverPhoto->store("tourism/covers/{$destination->village_id}", 'local'),
            'cover_photo_mime' => $this->coverPhoto->getMimeType() ?: 'image/jpeg',
        ]);

        $this->closeCoverModal();
        $this->notice = 'Foto sampul wisata berhasil diperbarui.';
        $this->flash++;
    }

    public function openCreateFacility(): void
    {
        $this->authorizeManage();
        $this->destinations(true)->where('uid', $this->detailUid)->firstOrFail();
        $this->resetFacilityForm();
        $this->facilityModalOpen = true;
    }

    public function openEditFacility(int $facilityId): void
    {
        $this->authorizeManage();
        $destination = $this->destinations(true)->where('uid', $this->detailUid)->firstOrFail();
        $facility = TourismFacility::query()
            ->where('tourism_destination_id', $destination->id)
            ->findOrFail($facilityId);

        $this->editingFacilityId = $facility->id;
        $this->facilityCategory = $facility->category;
        $this->facilityName = $facility->name;
        $this->facilityDistance = (string) ($facility->distance_info ?? '');
        $this->facilityDescription = (string) ($facility->description ?? '');
        $this->facilityDocument = null;
        $this->existingFacilityDocName = $facility->document_name;
        $this->existingFacilityDocUid = $facility->document_path ? $facility->uid : null;
        $this->facilityModalOpen = true;
    }

    public function closeFacilityModal(): void
    {
        $this->facilityModalOpen = false;
        $this->resetFacilityForm();
        $this->resetValidation();
    }

    public function saveFacility(): void
    {
        $this->authorizeManage();
        $destination = $this->destinations(true)->where('uid', $this->detailUid)->firstOrFail();

        $validated = $this->validate([
            'facilityCategory' => ['required', Rule::in(array_keys(TourismFacility::CATEGORIES))],
            'facilityName' => ['required', 'string', 'max:150'],
            'facilityDistance' => ['nullable', 'string', 'max:120'],
            'facilityDescription' => ['nullable', 'string', 'max:1000'],
            'facilityDocument' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ], [], [
            'facilityCategory' => 'Kategori Fasilitas',
            'facilityName' => 'Nama Fasilitas',
            'facilityDistance' => 'Jarak / Lokasi',
            'facilityDescription' => 'Keterangan',
            'facilityDocument' => 'Dokumentasi Fasilitas',
        ]);

        $existing = $this->editingFacilityId
            ? TourismFacility::query()->where('tourism_destination_id', $destination->id)->findOrFail($this->editingFacilityId)
            : null;

        $payload = [
            'tourism_destination_id' => $destination->id,
            'category' => $validated['facilityCategory'],
            'name' => $validated['facilityName'],
            'distance_info' => $validated['facilityDistance'] ?: null,
            'description' => $validated['facilityDescription'] ?: null,
        ];

        if ($this->facilityDocument) {
            if ($existing?->document_path && Storage::disk('local')->exists($existing->document_path)) {
                Storage::disk('local')->delete($existing->document_path);
            }
            $payload['document_path'] = $this->facilityDocument->store("tourism/facilities/{$destination->village_id}", 'local');
            $payload['document_name'] = $this->facilityDocument->getClientOriginalName();
            $payload['document_mime'] = $this->facilityDocument->getMimeType() ?: 'application/octet-stream';
        }

        if ($existing) {
            $existing->update($payload);
        } else {
            TourismFacility::create([
                ...$payload,
                'sort_order' => (int) TourismFacility::query()->where('tourism_destination_id', $destination->id)->max('sort_order') + 1,
                'created_by' => $this->user()->id,
            ]);
        }

        $this->closeFacilityModal();
        $this->notice = $existing ? 'Fasilitas wisata berhasil diperbarui.' : 'Fasilitas & dokumentasi wisata berhasil ditambahkan.';
        $this->flash++;
    }

    public function deleteFacility(int $facilityId): void
    {
        $this->authorizeManage();
        $destination = $this->destinations(true)->where('uid', $this->detailUid)->firstOrFail();
        $facility = TourismFacility::query()
            ->where('tourism_destination_id', $destination->id)
            ->findOrFail($facilityId);

        $facility->delete();
        $this->notice = 'Fasilitas wisata berhasil dihapus.';
        $this->flash++;
    }

    private function resetFacilityForm(): void
    {
        $this->editingFacilityId = null;
        $this->facilityCategory = 'HOTEL';
        $this->facilityName = '';
        $this->facilityDistance = '';
        $this->facilityDescription = '';
        $this->facilityDocument = null;
        $this->existingFacilityDocName = null;
        $this->existingFacilityDocUid = null;
    }

    public function openMutation(string $type, string $uid, int $version = 0): void
    {
        $this->authorizeManage();
        abort_unless(in_array($type, ['archive_destination', 'restore_destination', 'archive_attraction', 'restore_attraction', 'archive_media', 'restore_media', 'cancel_visit', 'reactivate_visit', 'move_visit'], true), 404);
        $this->mutationType = $type;
        $this->mutationUid = $uid;
        $this->mutationVersion = $version;
        $this->mutationReason = '';
        $this->mutationTargetDestinationId = null;
        $this->mutationTargetDate = '';
        $this->mutationOpen = true;
    }

    public function closeMutation(): void
    {
        $this->mutationOpen = false;
        $this->mutationType = '';
        $this->mutationUid = null;
        $this->mutationReason = '';
        $this->mutationTargetDestinationId = null;
        $this->mutationTargetDate = '';
        $this->resetValidation();
    }

    public function applyMutation(ManageTourism $manager): void
    {
        $rules = ['mutationReason' => ['required', 'string', 'max:2000']];
        if ($this->mutationType === 'move_visit') {
            $rules += ['mutationTargetDestinationId' => ['required', 'integer'], 'mutationTargetDate' => ['required', 'date', 'before_or_equal:'.LocalTime::now()->toDateString()]];
        } $this->validate($rules);
        if (in_array($this->mutationType, ['archive_destination', 'restore_destination'], true)) {
            $record = $this->destinations(true)->where('uid', $this->mutationUid)->firstOrFail();
            $manager->setArchived($this->user(), $record, $this->mutationType === 'archive_destination', $this->mutationReason);
        } elseif (in_array($this->mutationType, ['archive_attraction', 'restore_attraction'], true)) {
            $record = $this->attractions(true)->where('uid', $this->mutationUid)->firstOrFail();
            $manager->setArchived($this->user(), $record, $this->mutationType === 'archive_attraction', $this->mutationReason);
        } elseif (in_array($this->mutationType, ['archive_media', 'restore_media'], true)) {
            $record = $this->media(true)->where('uid', $this->mutationUid)->firstOrFail();
            $manager->setArchived($this->user(), $record, $this->mutationType === 'archive_media', $this->mutationReason);
        } else {
            $visit = $this->visits()->where('uid', $this->mutationUid)->firstOrFail();
            if ($this->mutationType === 'cancel_visit') {
                $manager->cancelVisit($this->user(), $visit, $this->mutationVersion, $this->mutationReason);
            } elseif ($this->mutationType === 'reactivate_visit') {
                $manager->reactivateVisit($this->user(), $visit, $this->mutationVersion, $this->mutationReason);
            } else {
                $manager->moveVisit($this->user(), $visit, $this->destinations()->findOrFail($this->mutationTargetDestinationId), $this->mutationTargetDate, $this->mutationVersion, $this->mutationReason);
            }
        }
        $this->closeMutation();
        $this->detailUid = null;
        $this->notice = 'Perubahan berhasil disimpan dan diaudit.';
        $this->flash++;
    }

    public function render(FinanceScope $villages): View
    {
        abort_unless($this->user()->hasPermission('pariwisata.view'), 403);
        if ($this->section === 'tourism_audit') {
            abort_unless($this->user()->hasPermission('pariwisata.audit'), 403);
        }
        $detail = $this->detail();

        $isModal = $this->formOpen || $this->mutationOpen;

        $village = $this->villageId ? Village::query()->with('district.regency')->find($this->villageId) : null;

        return view('livewire.tourism-workspace', [
            'village' => $village,
            'table' => $this->table(),
            'stats' => $this->stats(),
            'detail' => $detail,
            'missingVisitDates' => $detail instanceof TourismDestination ? $this->missingVisitDates($detail) : [],
            'categories' => $isModal ? TourismCategory::query()->where('is_active', true)->orderBy('name')->get() : collect(),
            'destinationOptions' => $isModal ? $this->destinations()->orderBy('name')->get() : collect(),
            'villageOptions' => $this->villageOptions($villages),
            'mapPickerOptions' => ($this->formOpen && $this->formType === 'destination' && $village)
                ? MapConfiguration::options($this->user(), $village, $this->form['address'] ?? null, ['editable' => true, 'selectionZoom' => 16])
                : null,
            'canManage' => $this->user()->hasPermission('pariwisata.manage'),
            'canExport' => $this->user()->hasPermission('pariwisata.export'),
            'canAudit' => $this->user()->hasPermission('pariwisata.audit'),
            'today' => LocalTime::now()->toDateString(),
        ]);
    }

    private function validateDestination(): array
    {
        $id = $this->editingUid ? $this->destinations(true)->where('uid', $this->editingUid)->value('id') : null;

        return $this->validate([
            'form.village_id' => ['required', 'integer'],
            'form.tourism_category_id' => ['required', 'integer'],
            'form.code' => ['required', 'string', 'max:40', Rule::unique('tourism_destinations', 'code')->where('village_id', $this->villageId)->ignore($id)],
            'form.name' => ['required', 'string', 'max:255'],
            'form.tagline' => ['nullable', 'string', 'max:255'],
            'form.description' => ['nullable', 'string', 'max:3000'],
            'form.address' => ['required', 'string', 'max:2000'],
            'form.latitude' => ['required', 'numeric', 'between:-90,90'],
            'form.longitude' => ['required', 'numeric', 'between:-180,180'],
            'form.operating_hours' => ['nullable', 'string', 'max:255'],
            'form.ticket_price' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'form.ticket_note' => ['nullable', 'string', 'max:255'],
            'form.manager_name' => ['nullable', 'string', 'max:120'],
            'form.whatsapp_number' => ['nullable', 'string', 'max:32'],
            'form.instagram_handle' => ['nullable', 'string', 'max:100'],
            'form.facilities' => ['array'],
            'form.facilities.*' => [Rule::in(array_keys(TourismDestination::FACILITIES))],
            'form.operational_status' => ['required', Rule::in(array_keys(TourismDestination::STATUSES))],
            'form.is_published' => ['boolean'],
            'form.is_featured' => ['boolean'],
            'form.duplicate_reason' => ['nullable', 'string', 'max:2000'],
        ])['form'];
    }

    private function validateAttraction(): array
    {
        $destinationId = (int) ($this->form['tourism_destination_id'] ?? 0);
        $id = $this->editingUid ? $this->attractions(true)->where('uid', $this->editingUid)->value('id') : null;

        return $this->validate(['form.tourism_destination_id' => ['required', 'integer'], 'form.code' => ['required', 'string', 'max:40', Rule::unique('tourism_attractions', 'code')->where('tourism_destination_id', $destinationId)->ignore($id)], 'form.name' => ['required', 'string', 'max:255'], 'form.type' => ['required', Rule::in(['CULTURE', 'ART', 'CRAFT', 'AGRICULTURE', 'FISHERY', 'EDUCATION', 'OTHER'])], 'form.description' => ['nullable', 'string', 'max:3000'], 'form.is_active' => ['boolean']])['form'];
    }

    private function validateVisit(): array
    {
        return $this->validate(['form.tourism_destination_id' => ['required', 'integer'], 'form.visit_date' => ['required', 'date', 'before_or_equal:'.LocalTime::now()->toDateString()], 'form.domestic_count' => ['required', 'integer', 'min:0', 'max:4294967295'], 'form.international_count' => ['required', 'integer', 'min:0', 'max:4294967295'], 'form.unclassified_count' => ['required', 'integer', 'min:0', 'max:4294967295'], 'form.source_type' => ['required', Rule::in(['GUEST_BOOK', 'MANUAL_COUNTER', 'OTHER'])], 'form.source_note' => ['required', 'string', 'max:500'], 'form.notes' => ['nullable', 'string', 'max:3000'], 'form.lock_version' => ['required', 'integer', 'min:1'], 'form.correction_reason' => [$this->editingUid ? 'required' : 'nullable', 'string', 'max:2000']])['form'];
    }

    private function table(): array
    {
        if (! $this->villageId || in_array($this->section, ['tourism_dashboard', 'tourism_reports'], true)) {
            return $this->emptyTable();
        }
        $query = match ($this->section) {
            'tourism_destinations' => $this->destinations($this->archiveFilter !== 'active')->with('category'),'tourism_attractions' => $this->attractions($this->archiveFilter !== 'active')->with('destination'),'tourism_visits' => $this->visits()->with('destination'),'tourism_audit' => UserActivityLog::query()->with('actor')->where('village_id', $this->villageId)->where('action', 'like', 'TOURISM_%'),default => abort(404)
        };
        if ($this->archiveFilter === 'active' && in_array($this->section, ['tourism_destinations', 'tourism_attractions'], true)) {
            $query->whereNull($query->getModel()->getQualifiedDeletedAtColumn());
        } elseif ($this->archiveFilter === 'archived' && in_array($this->section, ['tourism_destinations', 'tourism_attractions'], true)) {
            $query->whereNotNull($query->getModel()->getQualifiedDeletedAtColumn());
        }
        if ($this->statusFilter !== '') {
            $query->where($this->section === 'tourism_destinations' ? 'operational_status' : 'status', $this->statusFilter);
        }
        if ($this->search !== '') {
            $term = '%'.$this->search.'%';
            $query->where(function ($q) use ($term) {
                if ($this->section === 'tourism_destinations' || $this->section === 'tourism_attractions') {
                    $q->where('code', 'like', $term)->orWhere('name', 'like', $term);
                } elseif ($this->section === 'tourism_visits') {
                    $q->whereHas('destination', fn ($d) => $d->where('name', 'like', $term));
                } else {
                    $q->where('description', 'like', $term)->orWhere('action', 'like', $term);
                }
            });
        }
        $p = $query->latest($query->getModel()->getTable().'.id')->paginate(10, ['*'], 'page', $this->page);

        return ['rows' => collect($p->items()), 'total' => $p->total(), 'from' => $p->firstItem() ?? 0, 'to' => $p->lastItem() ?? 0, 'page' => $p->currentPage(), 'lastPage' => $p->lastPage()];
    }

    private function stats(): array
    {
        if (! $this->villageId) {
            return ['destinations' => 0, 'attractions' => 0, 'domestic' => 0, 'international' => 0, 'unclassified' => 0, 'total' => 0, 'popular' => []];
        }$visits = $this->visits()->where('status', 'RECORDED')->whereBetween('visit_date', [LocalTime::now()->startOfMonth()->toDateString(), LocalTime::now()->toDateString()]);

        $popularRows = (clone $visits)->selectRaw('tourism_destination_id, SUM(domestic_count + international_count + unclassified_count) AS total')->groupBy('tourism_destination_id')->orderByDesc('total')->limit(5)->get();
        $names = $this->destinations(true)->whereIn('id', $popularRows->pluck('tourism_destination_id'))->pluck('name', 'id');

        return ['destinations' => $this->destinations()->where('operational_status', 'ACTIVE')->count(), 'attractions' => $this->attractions()->where('is_active', true)->count(), 'domestic' => (int) (clone $visits)->sum('domestic_count'), 'international' => (int) (clone $visits)->sum('international_count'), 'unclassified' => (int) (clone $visits)->sum('unclassified_count'), 'total' => (int) (clone $visits)->sum(DB::raw('domestic_count + international_count + unclassified_count')), 'popular' => $popularRows->map(fn ($row) => ['name' => $names[$row->tourism_destination_id] ?? 'Destinasi diarsipkan', 'total' => (int) $row->total])->all()];
    }

    private function missingVisitDates(TourismDestination $destination): array
    {
        $now = LocalTime::now();
        $recorded = $destination->visits->where('status', 'RECORDED')->pluck('visit_date')->map->toDateString()->flip();
        $dates = [];
        for ($date = $now->startOfMonth(); $date->lte($now->startOfDay()); $date = $date->addDay()) {
            if (! $recorded->has($date->toDateString())) {
                $dates[] = $date->format('d/m/Y');
            }
        }

        return $dates;
    }

    private function detail()
    {
        if (! $this->detailUid) {
            return null;
        }

        return match ($this->section) {
            'tourism_destinations' => $this->destinations(true)->with(['category', 'village', 'attractions' => fn ($q) => $q->withTrashed(), 'facilityItems' => fn ($q) => $q->orderBy('sort_order')->orderBy('id'), 'media' => fn ($q) => $q->withTrashed()->orderBy('sort_order'), 'visits' => fn ($q) => $q->whereBetween('visit_date', [LocalTime::now()->startOfMonth()->toDateString(), LocalTime::now()->toDateString()])->latest('visit_date')])->where('uid', $this->detailUid)->firstOrFail(),'tourism_attractions' => $this->attractions(true)->with('destination')->where('uid', $this->detailUid)->firstOrFail(),'tourism_visits' => $this->visits()->with('destination')->where('uid', $this->detailUid)->firstOrFail(),default => null
        };
    }

    private function destinations(bool $trashed = false): Builder
    {
        $q = app(TourismScope::class)->destinations($this->user(), $trashed)->where('village_id', $this->villageId);

        return $q;
    }

    private function attractions(bool $trashed = false): Builder
    {
        $q = TourismAttraction::query();
        if ($trashed) {
            $q->withTrashed();
        }

        return app(TourismScope::class)->apply($this->user(), $q)->whereHas('destination', fn ($d) => $d->withTrashed()->where('village_id', $this->villageId));
    }

    private function media(bool $trashed = false): Builder
    {
        $q = TourismDestinationMedium::query();
        if ($trashed) {
            $q->withTrashed();
        }

        return app(TourismScope::class)->apply($this->user(), $q)->whereHas('destination', fn ($d) => $d->withTrashed()->where('village_id', $this->villageId));
    }

    private function visits(): Builder
    {
        return app(TourismScope::class)->apply($this->user(), TourismDailyVisit::query())->whereHas('destination', fn ($d) => $d->withTrashed()->where('village_id', $this->villageId));
    }

    private function record(string $type, string $uid)
    {
        return match ($type) {
            'destination' => $this->destinations(true)->where('uid', $uid)->firstOrFail(),'attraction' => $this->attractions(true)->where('uid', $uid)->firstOrFail(),'visit' => $this->visits()->where('uid', $uid)->firstOrFail(),default => abort(404)
        };
    }

    private function villageOptions(FinanceScope $scope): array
    {
        $term = trim($this->villageSearch);
        if (mb_strlen($term) < 2) {
            return [];
        }

        return $scope->villages($this->user())
            ->where(fn (Builder $q) => $q->where('name', 'like', '%'.$term.'%')->orWhere('code', 'like', '%'.$term.'%'))
            ->orderBy('name')
            ->limit(15)
            ->get()
            ->map(fn ($v) => ['value' => $v->id, 'label' => $v->name, 'description' => $v->code])
            ->all();
    }

    private function authorizeManage(): void
    {
        abort_unless($this->user()->hasPermission('pariwisata.manage') && $this->villageId && app(FinanceScope::class)->allowsVillage($this->user(), $this->villageId), 403);
    }

    private function user(): User
    {
        return auth()->user() ?? User::query()->findOrFail(session('smart_village_user_id'));
    }

    private function sections(): array
    {
        return ['tourism_dashboard', 'tourism_destinations', 'tourism_attractions', 'tourism_visits', 'tourism_reports', 'tourism_audit'];
    }

    private function typeForSection(): string
    {
        return ['tourism_destinations' => 'destination', 'tourism_attractions' => 'attraction', 'tourism_visits' => 'visit'][$this->section] ?? abort(404);
    }

    private function emptyTable(): array
    {
        return ['rows' => collect(), 'total' => 0, 'from' => 0, 'to' => 0, 'page' => 1, 'lastPage' => 1];
    }

    private function resetList(): void
    {
        $this->search = '';
        $this->statusFilter = '';
        $this->archiveFilter = 'active';
        $this->page = 1;
        $this->closeForm();
        $this->closeDetail();
    }
}
