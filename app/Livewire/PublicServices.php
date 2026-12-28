<?php

namespace App\Livewire;

use App\Actions\ManageOutgoingLetter;
use App\Models\BirthRegistration;
use App\Models\DeathRegistration;
use App\Models\MovementRegistration;
use App\Models\OutgoingLetter;
use App\Models\Resident;
use App\Models\User;
use App\Models\Village;
use App\Support\AdministrationScope;
use App\Support\LocalTime;
use App\Support\PortalPages;
use App\Support\PublicServiceCatalog;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;
use Livewire\Component;

class PublicServices extends Component
{
    public string $section = 'public_service_dashboard';

    public string $search = '';

    public string $serviceFilter = '';

    #[Url(as: 'status', except: '')]
    public string $statusFilter = '';

    public int $page = 1;

    public bool $orderModalOpen = false;

    public bool $detailModalOpen = false;

    public ?array $detailItem = null;

    public ?string $orderServiceCode = null;

    public ?int $orderResidentId = null;

    public string $orderResidentSearch = '';

    public string $orderPurpose = '';

    public string $orderNotes = '';

    public array $orderSpecific = [];

    public ?string $notice = null;

    public ?string $error = null;

    public bool $confirmModalOpen = false;

    public ?string $confirmUid = null;

    public string $confirmAction = 'respond';

    public string $confirmTitle = '';

    public string $confirmMessage = '';

    public string $confirmNote = '';

    public string $confirmButtonLabel = '';

    public string $catalogCategoryFilter = 'all';

    public string $catalogSearch = '';

    public function mount(string $section = 'public_service_dashboard'): void
    {
        abort_unless(in_array($section, [
            'public_service_dashboard',
            'public_service_applications',
            'public_service_verification',
            'public_service_approval',
            'public_service_documents',
        ], true), 404);

        abort_unless($this->user()->hasPermission('pelayanan_publik.view') && ! $this->user()->isCitizen(), 403);
        abort_if($section === 'public_service_verification' && ! $this->user()->hasPermission('pelayanan_publik.verify'), 403);
        abort_if($section === 'public_service_approval' && ! $this->user()->hasPermission('pelayanan_publik.approve'), 403);

        $this->section = $section;

        $legacyStatus = [
            'public_service_verification' => 'PENDING',
            'public_service_approval' => 'VERIFIED',
            'public_service_documents' => 'APPROVED',
        ][$section] ?? null;

        if ($legacyStatus !== null) {
            $this->statusFilter = $legacyStatus;
        }

        abort_unless(in_array($this->statusFilter, ['', 'PENDING', 'VERIFIED', 'APPROVED', 'REJECTED', 'DRAFT', 'SIGNED'], true), 422);
    }

    public function updatedSearch(): void
    {
        $this->page = 1;
    }

    public function updatedServiceFilter(): void
    {
        $valid = array_merge(['', 'BIRTH', 'DEATH', 'MOVEMENT', 'SKTM', 'DOMICILE', 'KTP_REQUEST', 'KK_REQUEST', 'BUSINESS', 'HEIR', 'MARRIAGE_INTRO'], PublicServiceCatalog::codes());
        abort_unless(in_array($this->serviceFilter, $valid, true), 422);
        $this->page = 1;
    }

    public function updatedStatusFilter(): void
    {
        abort_unless(in_array($this->statusFilter, ['', 'PENDING', 'VERIFIED', 'APPROVED', 'REJECTED', 'DRAFT', 'SIGNED'], true), 422);
        $this->page = 1;
    }

    public function setStatusFilter(string $status = ''): void
    {
        abort_unless(in_array($status, ['', 'PENDING', 'VERIFIED', 'APPROVED', 'REJECTED', 'DRAFT', 'SIGNED'], true), 422);
        $this->statusFilter = $this->statusFilter === $status ? '' : $status;
        $this->page = 1;
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->serviceFilter = '';
        $this->statusFilter = '';
        $this->page = 1;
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
        $applications = $this->applications();

        return view('livewire.public-services', [
            'stats' => $this->stats($applications),
            'table' => $this->tableData($applications),
            'serviceCatalog' => $this->serviceCatalog($applications),
            'canVerify' => $this->user()->hasPermission('pelayanan_publik.verify'),
            'canApprove' => $this->user()->hasPermission('pelayanan_publik.approve'),
        ]);
    }

    private function applications(): Collection
    {
        $births = $this->birthQuery()->with(['familyCard.village', 'submitter'])->get()->map(fn (BirthRegistration $item): array => [
            'uid' => $item->uid,
            'service' => 'BIRTH',
            'serviceLabel' => 'Surat Kelahiran',
            'number' => $item->letter_number ?: $item->registration_number,
            'subject' => $item->child_name,
            'status' => $item->status,
            'submitter' => $item->submitter?->name ?? $item->reporter_name,
            'village' => $item->familyCard?->village?->name ?? '-',
            'date' => $item->created_at,
            'page' => 'public_service_births',
            'icon' => 'spark',
        ]);

        $deaths = $this->deathQuery()->with(['resident.village', 'submitter'])->get()->map(fn (DeathRegistration $item): array => [
            'uid' => $item->uid,
            'service' => 'DEATH',
            'serviceLabel' => 'Surat Kematian',
            'number' => $item->letter_number ?: $item->registration_number,
            'subject' => $item->resident?->full_name ?? 'Penduduk',
            'status' => $item->status,
            'submitter' => $item->submitter?->name ?? $item->reporter_name,
            'village' => $item->resident?->village?->name ?? '-',
            'date' => $item->created_at,
            'page' => 'public_service_deaths',
            'icon' => 'file',
        ]);

        $movements = $this->movementQuery()->with(['originVillage', 'destinationVillage', 'submitter'])->get()->map(fn (MovementRegistration $item): array => [
            'uid' => $item->uid,
            'service' => 'MOVEMENT',
            'serviceLabel' => $item->movement_type === 'ARRIVAL' ? 'Pindah Datang' : 'Surat Pindah Keluar',
            'number' => $item->letter_number ?: $item->registration_number,
            'subject' => $item->full_name,
            'status' => $item->status,
            'submitter' => $item->submitter?->name ?? $item->reporter_name,
            'village' => ($item->movement_type === 'ARRIVAL' ? $item->destinationVillage?->name : $item->originVillage?->name) ?? '-',
            'date' => $item->created_at,
            'page' => 'public_service_movements',
            'icon' => 'arrow-right',
        ]);

        $populationOutgoing = app(AdministrationScope::class)->apply($this->user(), OutgoingLetter::query(), 'outgoing_letters.village_id')
            ->whereIn('letter_type', array_unique(array_merge(['SKTM', 'DOMICILE', 'KTP_REQUEST', 'KK_REQUEST', 'BUSINESS', 'HEIR', 'MARRIAGE_INTRO'], PublicServiceCatalog::codes())))
            ->with(['village', 'creator'])->get()->map(fn ($item) => [
                'uid' => $item->uid,
                'service' => $item->letter_type,
                'serviceLabel' => PublicServiceCatalog::nameFor($item->letter_type),
                'number' => $item->letter_number ?: 'Belum bernomor',
                'subject' => $item->recipient_name,
                'status' => $item->serviceStatus(),
                'display_status' => $item->status,
                'status_context' => 'outgoing_letter',
                'submitter' => $item->creator?->name ?? '-',
                'village' => $item->village?->name ?? '-',
                'date' => $item->created_at,
                'page' => PublicServiceCatalog::find($item->letter_type)['page'] ?? 'public_service_sktm',
                'icon' => PublicServiceCatalog::find($item->letter_type)['icon'] ?? 'file',
                'is_outgoing' => true,
                'letter_status' => $item->status,
                'print_url' => route('outgoing-letters.print', $item->uid),
            ]);

        return $births->concat($deaths)->concat($movements)->concat($populationOutgoing)->sortByDesc('date')->values();
    }

    private function tableData(?Collection $applications = null): array
    {
        $items = ($applications ?? $this->applications())
            ->when($this->section === 'public_service_verification', fn (Collection $items) => $items->where('status', 'PENDING'))
            ->when($this->section === 'public_service_approval', fn (Collection $items) => $items->where('status', 'VERIFIED'))
            ->when($this->section === 'public_service_documents', fn (Collection $items) => $items->where('status', 'APPROVED'))
            ->when($this->serviceFilter, fn (Collection $items) => $items->where('service', $this->serviceFilter))
            ->when($this->statusFilter, fn (Collection $items) => $items->where('status', $this->statusFilter))
            ->when(trim($this->search), function (Collection $items): Collection {
                $term = mb_strtolower(trim($this->search));

                return $items->filter(fn (array $item): bool => str_contains(mb_strtolower(implode(' ', [
                    $item['number'], $item['subject'], $item['serviceLabel'], $item['submitter'], $item['village'],
                ])), $term));
            })
            ->values();

        $perPage = 10;
        $total = $items->count();
        $lastPage = max(1, (int) ceil($total / $perPage));
        $this->page = min($this->page, $lastPage);

        return [
            'rows' => $items->slice(($this->page - 1) * $perPage, $perPage)->values(),
            'total' => $total,
            'page' => $this->page,
            'lastPage' => $lastPage,
            'from' => $total ? (($this->page - 1) * $perPage) + 1 : 0,
            'to' => min($this->page * $perPage, $total),
        ];
    }

    private function stats(Collection $applications): array
    {
        return [
            'total' => $applications->count(),
            'draft' => $applications->where('status', 'DRAFT')->count(),
            'signed' => $applications->where('status', 'SIGNED')->count(),
            'pending' => $applications->where('status', 'PENDING')->count(),
            'verified' => $applications->where('status', 'VERIFIED')->count(),
            'approved' => $applications->where('status', 'APPROVED')->count(),
            'rejected' => $applications->where('status', 'REJECTED')->count(),
        ];
    }

    private function serviceCatalog(?Collection $applications = null): array
    {
        $requestCounts = ($applications ?? collect())->countBy('service');

        $civil = [
            [
                'number' => 1,
                'code' => 'BIRTH',
                'letter_code' => 'SKL',
                'classification_code' => '400.12.3.1',
                'name' => 'Surat Kelahiran',
                'title' => 'SURAT KETERANGAN KELAHIRAN',
                'category' => 'Pencatatan Sipil',
                'category_key' => 'pencatatan_sipil',
                'description' => 'Pelaporan kelahiran anak dan penerbitan surat keterangan kelahiran resmi.',
                'icon' => 'spark',
                'is_civil' => true,
                'request_count' => (int) $requestCounts->get('BIRTH', 0),
                'page' => 'public_service_births',
                'url' => PortalPages::url('public_service_births', ['create' => 1]),
            ],
            [
                'number' => 2,
                'code' => 'DEATH',
                'letter_code' => 'SKM',
                'classification_code' => '400.12.3.1',
                'name' => 'Surat Kematian',
                'title' => 'SURAT KETERANGAN KEMATIAN (PENCATATAN SIPIL)',
                'category' => 'Pencatatan Sipil',
                'category_key' => 'pencatatan_sipil',
                'description' => 'Pelaporan peristiwa kematian penduduk, pembaruan status hidup, dan penerbitan surat kematian.',
                'icon' => 'file',
                'is_civil' => true,
                'request_count' => (int) $requestCounts->get('DEATH', 0),
                'page' => 'public_service_deaths',
                'url' => PortalPages::url('public_service_deaths', ['create' => 1]),
            ],
            [
                'number' => 3,
                'code' => 'MOVEMENT',
                'letter_code' => 'SKPWNI',
                'classification_code' => '400.12.2.1',
                'name' => 'Surat Pindah Keluar',
                'title' => 'SURAT KETERANGAN PINDAH WNI',
                'category' => 'Pencatatan Sipil',
                'category_key' => 'pencatatan_sipil',
                'description' => 'Permohonan surat keterangan pindah datang/keluar domisili penduduk antar wilayah.',
                'icon' => 'arrow-right',
                'is_civil' => true,
                'request_count' => (int) $requestCounts->get('MOVEMENT', 0),
                'page' => 'public_service_movements',
                'url' => PortalPages::url('public_service_movements', ['create' => 1]),
            ],
        ];

        $letters = collect(PublicServiceCatalog::all())
            ->values()
            ->map(fn (array $item, int $index): array => [
                ...$item,
                'number' => $index + 4,
                'is_civil' => false,
                'request_count' => (int) $requestCounts->get($item['code'], 0),
            ])
            ->all();

        $catalog = array_merge($civil, $letters);

        usort($catalog, static function (array $a, array $b): int {
            $countCompare = ($b['request_count'] ?? 0) <=> ($a['request_count'] ?? 0);
            if ($countCompare !== 0) {
                return $countCompare;
            }

            return ($a['number'] ?? 0) <=> ($b['number'] ?? 0);
        });

        return $catalog;
    }

    public function openOrderModal(string $serviceCode): void
    {
        abort_unless(PublicServiceCatalog::find($serviceCode), 404);
        $this->orderServiceCode = $serviceCode;
        $this->orderResidentId = null;
        $this->orderResidentSearch = '';
        $this->orderPurpose = '';
        $this->orderNotes = '';
        $this->orderSpecific = [];
        $this->error = null;
        $this->orderModalOpen = true;
    }

    public function closeOrderModal(): void
    {
        $this->orderModalOpen = false;
        $this->orderServiceCode = null;
        $this->error = null;
    }

    public function selectOrderResident(int $id): void
    {
        $resident = Resident::where('village_id', $this->scopedVillageId())
            ->where('life_status', 'ALIVE')
            ->findOrFail($id);
        $this->orderResidentId = $resident->id;
        $this->orderResidentSearch = $resident->full_name.' (NIK: '.$resident->nik.')';
    }

    public function residentOptions(): Collection
    {
        if (empty($this->orderResidentSearch) || $this->orderResidentId) {
            return collect();
        }

        return Resident::query()
            ->where('village_id', $this->scopedVillageId())
            ->where('life_status', 'ALIVE')
            ->where(function (Builder $query) {
                $term = '%'.$this->orderResidentSearch.'%';
                $query->where('full_name', 'like', $term)
                    ->orWhere('nik', 'like', $term);
            })
            ->limit(10)
            ->get()
            ->map(fn (Resident $r) => [
                'value' => $r->id,
                'label' => $r->full_name.' (NIK: '.$r->nik.')',
                'meta' => $r->current_address ?: 'Alamat belum diisi',
            ]);
    }

    public function submitOrder(ManageOutgoingLetter $action): void
    {
        $this->validate([
            'orderServiceCode' => ['required', 'string'],
            'orderResidentId' => ['required', 'integer'],
            'orderPurpose' => ['required', 'string', 'min:3', 'max:500'],
            'orderNotes' => ['nullable', 'string', 'max:1000'],
        ]);

        $villageId = $this->scopedVillageId();
        $payload = [
            'village_id' => $villageId,
            'letter_type' => $this->orderServiceCode,
            'resident_id' => $this->orderResidentId,
            'purpose' => $this->orderPurpose,
            'body' => $this->orderNotes,
            ...$this->orderSpecific,
        ];

        try {
            $letter = $action->create($this->user(), $payload);
            $action->submit($this->user(), $letter);
            $this->closeOrderModal();
            $this->notice = 'Pesanan layanan '.PublicServiceCatalog::nameFor($this->orderServiceCode).' berhasil diajukan dan masuk ke antrean persuratan desa.';
        } catch (\Throwable $e) {
            $this->error = $e->getMessage();
        }
    }

    public function openDetailModal(string $uid, string $service = ''): void
    {
        $this->detailItem = $this->resolveDetailItem($uid, $service);
        $this->detailModalOpen = $this->detailItem !== null;
    }

    public function closeDetailModal(): void
    {
        $this->detailModalOpen = false;
        $this->detailItem = null;
    }

    private function resolveDetailItem(string $uid, string $service = ''): ?array
    {
        $letter = OutgoingLetter::with(['village.district.regency', 'resident', 'creator', 'signer'])
            ->where('uid', $uid)
            ->first();

        if ($letter) {
            $catalog = PublicServiceCatalog::find($letter->letter_type);
            $workflowRun = app(\App\Support\LetterWorkflow::class)->run($letter);
            $currentStepData = null;
            if ($workflowRun && isset($workflowRun->steps[$workflowRun->current_step])) {
                $currentStepData = $workflowRun->steps[$workflowRun->current_step];
            }

            $currentAssigneeRole = $currentStepData['position_name'] ?? match ($letter->status) {
                'DRAFT' => 'Operator Loket / Pemohon',
                'IN_PRECHECK' => 'Kaur Tata Usaha dan Umum',
                'IN_REVIEW' => 'Sekretaris Desa',
                'PENDING_APPROVAL' => 'Kepala Desa',
                default => 'Arsip & Kearsipan Desa',
            };
            $currentAssigneeName = $currentStepData['name'] ?? ($letter->status === 'PENDING_APPROVAL' ? ($letter->signer?->name ?? 'Kepala Desa') : null);

            $canVerify = in_array($letter->status, ['DRAFT', 'IN_PRECHECK'], true)
                && ($this->user()->hasPermission('pelayanan_publik.verify') || $this->user()->hasPermission('surat_keluar.precheck'));
            $canReview = $letter->status === 'IN_REVIEW'
                && ($this->user()->hasPermission('pelayanan_publik.verify') || $this->user()->hasPermission('surat_keluar.review'));
            $canApprove = in_array($letter->status, ['PENDING_APPROVAL', 'VERIFIED'], true)
                && ($this->user()->hasPermission('pelayanan_publik.approve') || $this->user()->hasPermission('surat_keluar.approve') || $this->user()->hasPermission('surat_keluar.sign'));
            $isCompleted = in_array($letter->status, ['NUMBERED', 'SIGNED', 'DISTRIBUTED', 'ARCHIVED'], true);

            return [
                'type' => 'OUTGOING',
                'uid' => $letter->uid,
                'service' => $letter->letter_type,
                'serviceLabel' => $catalog['name'] ?? $letter->subject ?? 'Surat Resmi Desa',
                'category' => $catalog['category'] ?? 'Surat Keluar Desa',
                'number' => $letter->letter_number ?: 'Draft / Belum Bernomor',
                'date' => $letter->letter_date ? LocalTime::display($letter->letter_date)->translatedFormat('d F Y') : LocalTime::display($letter->created_at)->translatedFormat('d F Y, H:i'),
                'created_at_human' => $letter->created_at->diffForHumans(),
                'status' => $letter->status,
                'serviceStatus' => $letter->serviceStatus(),
                'display_status' => $letter->status,
                'status_context' => 'outgoing_letter',
                'resident_name' => $letter->resident?->full_name ?? $letter->recipient_name ?? '-',
                'resident_nik' => $letter->resident?->nik ?? '-',
                'resident_address' => $letter->resident?->current_address ?? 'Alamat belum tercatat di profil',
                'resident_gender' => $letter->resident?->gender === 'MALE' ? 'Laki-Laki' : ($letter->resident?->gender === 'FEMALE' ? 'Perempuan' : '-'),
                'resident_occupation' => $letter->resident?->occupation ?? '-',
                'purpose' => $letter->sktm_details['purpose'] ?? $letter->payload['purpose'] ?? $letter->subject ?? '-',
                'notes' => $letter->payload['body'] ?? $letter->payload['notes'] ?? $letter->body ?? '-',
                'specific_payload' => array_diff_key(array_merge($letter->sktm_details ?? [], $letter->payload ?? []), array_flip(['purpose', 'identity_snapshot', 'body', 'notes', 'village_id', 'letter_type', 'resident_id', 'header_template', 'content_template', 'signature_path'])),
                'village_name' => $letter->village?->name ?? '-',
                'district_name' => $letter->village?->district?->name ?? '-',
                'creator_name' => $letter->creator?->name ?? 'Operator Pelayanan',
                'signer_name' => $letter->signer?->name ?? 'Kepala Desa',
                'signed_at' => $letter->signed_at ? LocalTime::display($letter->signed_at)->translatedFormat('d F Y, H:i').' WITA' : null,
                'is_outgoing' => true,
                'current_assignee_role' => $currentAssigneeRole,
                'current_assignee_name' => $currentAssigneeName,
                'can_verify' => $canVerify,
                'can_review' => $canReview,
                'can_approve' => $canApprove,
                'can_act' => $canVerify || $canReview || $canApprove,
                'is_completed' => $isCompleted,
                'print_url' => route('outgoing-letters.print', $letter->uid),
                'verify_url' => route('public-services.verify-letter', ['uid' => $letter->uid]),
            ];
        }

        $birth = BirthRegistration::with(['familyCard.village', 'submitter', 'childResident'])
            ->where('uid', $uid)
            ->first();

        if ($birth) {
            $canVerify = $birth->status === 'SUBMITTED' && ($this->user()->hasPermission('pelayanan_publik.verify') || $this->user()->hasPermission('population.verify'));
            $canApprove = in_array($birth->status, ['VERIFIED', 'SUBMITTED'], true) && ($this->user()->hasPermission('pelayanan_publik.approve') || $this->user()->hasPermission('population.approve'));
            $isCompleted = $birth->status === 'APPROVED';

            return [
                'type' => 'BIRTH',
                'uid' => $birth->uid,
                'service' => 'BIRTH',
                'serviceLabel' => 'Surat Keterangan Kelahiran',
                'category' => 'Layanan Kependudukan',
                'number' => $birth->letter_number ?: $birth->registration_number,
                'date' => LocalTime::display($birth->created_at)->translatedFormat('d F Y, H:i'),
                'created_at_human' => $birth->created_at->diffForHumans(),
                'status' => $birth->status,
                'serviceStatus' => $birth->status,
                'display_status' => $birth->status,
                'status_context' => 'public_service',
                'resident_name' => $birth->child_name,
                'resident_nik' => $birth->childResident?->nik ?? 'Menunggu pencatatan NIK resmi',
                'resident_address' => $birth->familyCard?->current_address ?? '-',
                'resident_gender' => $birth->gender === 'MALE' ? 'Laki-Laki' : 'Perempuan',
                'resident_occupation' => 'Anak',
                'purpose' => 'Penerbitan Akta / Surat Keterangan Kelahiran',
                'notes' => 'Nama Ayah: '.($birth->father_name ?? '-').', Nama Ibu: '.($birth->mother_name ?? '-'),
                'specific_payload' => [
                    'Tempat Lahir' => $birth->birth_place ?? '-',
                    'Tanggal Lahir' => $birth->birth_date?->format('d/m/Y') ?? '-',
                    'Penolong Kelahiran' => $birth->birth_attendant ?? '-',
                    'Nama Pelapor' => $birth->reporter_name ?? '-',
                ],
                'village_name' => $birth->familyCard?->village?->name ?? '-',
                'district_name' => '-',
                'creator_name' => $birth->submitter?->name ?? $birth->reporter_name ?? 'Warga',
                'signer_name' => 'Kepala Desa',
                'signed_at' => $birth->approved_at ? LocalTime::display($birth->approved_at)->translatedFormat('d F Y, H:i').' WITA' : null,
                'is_outgoing' => false,
                'current_assignee_role' => $birth->status === 'SUBMITTED' ? 'Petugas Verifikator Pelayanan' : ($birth->status === 'VERIFIED' ? 'Kepala Desa' : 'Selesai & Disahkan'),
                'current_assignee_name' => $birth->status === 'APPROVED' ? 'Kepala Desa' : null,
                'can_verify' => $canVerify,
                'can_review' => false,
                'can_approve' => $canApprove,
                'can_act' => $canVerify || $canApprove,
                'is_completed' => $isCompleted,
                'print_url' => route('birth-registrations.print', $birth->uid),
                'verify_url' => route('public-services.verify-letter', ['uid' => $birth->uid]),
            ];
        }

        $death = DeathRegistration::with(['resident.village', 'submitter'])
            ->where('uid', $uid)
            ->first();

        if ($death) {
            $canVerify = $death->status === 'SUBMITTED' && ($this->user()->hasPermission('pelayanan_publik.verify') || $this->user()->hasPermission('population.verify'));
            $canApprove = in_array($death->status, ['VERIFIED', 'SUBMITTED'], true) && ($this->user()->hasPermission('pelayanan_publik.approve') || $this->user()->hasPermission('population.approve'));
            $isCompleted = $death->status === 'APPROVED';

            return [
                'type' => 'DEATH',
                'uid' => $death->uid,
                'service' => 'DEATH',
                'serviceLabel' => 'Surat Keterangan Kematian',
                'category' => 'Layanan Kependudukan',
                'number' => $death->letter_number ?: $death->registration_number,
                'date' => LocalTime::display($death->created_at)->translatedFormat('d F Y, H:i'),
                'created_at_human' => $death->created_at->diffForHumans(),
                'status' => $death->status,
                'serviceStatus' => $death->status,
                'display_status' => $death->status,
                'status_context' => 'public_service',
                'resident_name' => $death->resident?->full_name ?? '-',
                'resident_nik' => $death->resident?->nik ?? '-',
                'resident_address' => $death->resident?->current_address ?? '-',
                'resident_gender' => $death->resident?->gender === 'MALE' ? 'Laki-Laki' : 'Perempuan',
                'resident_occupation' => $death->resident?->occupation ?? '-',
                'purpose' => 'Penerbitan Surat Keterangan Kematian',
                'notes' => 'Penyebab Kematian: '.($death->death_cause ?? '-'),
                'specific_payload' => [
                    'Tanggal Kematian' => $death->death_date?->format('d/m/Y') ?? '-',
                    'Tempat Kematian' => $death->death_place ?? '-',
                    'Pelapor' => $death->reporter_name ?? '-',
                ],
                'village_name' => $death->resident?->village?->name ?? '-',
                'district_name' => '-',
                'creator_name' => $death->submitter?->name ?? $death->reporter_name ?? 'Warga',
                'signer_name' => 'Kepala Desa',
                'signed_at' => $death->approved_at ? LocalTime::display($death->approved_at)->translatedFormat('d F Y, H:i').' WITA' : null,
                'is_outgoing' => false,
                'current_assignee_role' => $death->status === 'SUBMITTED' ? 'Petugas Verifikator Pelayanan' : ($death->status === 'VERIFIED' ? 'Kepala Desa' : 'Selesai & Disahkan'),
                'current_assignee_name' => $death->status === 'APPROVED' ? 'Kepala Desa' : null,
                'can_verify' => $canVerify,
                'can_review' => false,
                'can_approve' => $canApprove,
                'can_act' => $canVerify || $canApprove,
                'is_completed' => $isCompleted,
                'print_url' => route('death-registrations.print', $death->uid),
                'verify_url' => route('public-services.verify-letter', ['uid' => $death->uid]),
            ];
        }

        $move = MovementRegistration::with(['originVillage', 'destinationVillage', 'submitter'])
            ->where('uid', $uid)
            ->first();

        if ($move) {
            $isArrival = $move->movement_type === 'ARRIVAL';
            $canVerify = $move->status === 'SUBMITTED' && ($this->user()->hasPermission('pelayanan_publik.verify') || $this->user()->hasPermission('population.verify'));
            $canApprove = in_array($move->status, ['VERIFIED', 'SUBMITTED'], true) && ($this->user()->hasPermission('pelayanan_publik.approve') || $this->user()->hasPermission('population.approve'));
            $isCompleted = $move->status === 'APPROVED';

            return [
                'type' => 'MOVEMENT',
                'uid' => $move->uid,
                'service' => 'MOVEMENT',
                'serviceLabel' => $isArrival ? 'Surat Keterangan Penduduk Datang' : 'Surat Keterangan Pindah Keluar',
                'category' => 'Layanan Kependudukan',
                'number' => $move->letter_number ?: $move->registration_number,
                'date' => LocalTime::display($move->created_at)->translatedFormat('d F Y, H:i'),
                'created_at_human' => $move->created_at->diffForHumans(),
                'status' => $move->status,
                'serviceStatus' => $move->status,
                'display_status' => $move->status,
                'status_context' => 'public_service',
                'resident_name' => $move->full_name,
                'resident_nik' => $move->nik,
                'resident_address' => $isArrival ? ($move->destination_address ?? '-') : ($move->origin_address ?? '-'),
                'resident_gender' => '-',
                'resident_occupation' => '-',
                'purpose' => 'Surat Pindah Domisili: '.($move->movement_reason ?? 'Pindah tempat tinggal'),
                'notes' => 'Dari: '.($move->origin_address ?? '-').' Ke: '.($move->destination_address ?? '-'),
                'specific_payload' => [
                    'Jenis Pindah' => $isArrival ? 'Datang' : 'Keluar',
                    'Tanggal Rencana Pindah' => $move->movement_date?->format('d/m/Y') ?? '-',
                    'Jumlah Keluarga Pindah' => $move->total_family_members.' Jiwa',
                ],
                'village_name' => ($isArrival ? $move->destinationVillage?->name : $move->originVillage?->name) ?? '-',
                'district_name' => '-',
                'creator_name' => $move->submitter?->name ?? $move->reporter_name ?? 'Warga',
                'signer_name' => 'Kepala Desa',
                'signed_at' => $move->reviewed_at ? LocalTime::display($move->reviewed_at)->translatedFormat('d F Y, H:i').' WITA' : null,
                'is_outgoing' => false,
                'current_assignee_role' => $move->status === 'SUBMITTED' ? 'Petugas Verifikator Pelayanan' : ($move->status === 'VERIFIED' ? 'Kepala Desa' : 'Selesai & Disahkan'),
                'current_assignee_name' => $move->status === 'APPROVED' ? 'Kepala Desa' : null,
                'can_verify' => $canVerify,
                'can_review' => false,
                'can_approve' => $canApprove,
                'can_act' => $canVerify || $canApprove,
                'is_completed' => $isCompleted,
                'print_url' => route('movement-registrations.print', $move->uid),
                'verify_url' => route('public-services.verify-letter', ['uid' => $move->uid]),
            ];
        }

        return null;
    }

    public function promptRespondOrder(string $uid): void
    {
        $this->confirmUid = $uid;
        $this->confirmAction = 'respond';
        $this->confirmTitle = 'Teruskan Berkas ke Kepala Desa?';

        $item = $this->resolveDetailItem($uid);
        $subject = $item['resident_name'] ?? 'Pemohon';
        $service = $item['serviceLabel'] ?? 'Permohonan Surat';

        $this->confirmMessage = "Permohonan {$service} atas nama {$subject} akan disetujui pemeriksaannya dan diteruskan ke Kepala Desa untuk penandatanganan resmi (TTE).";
        $this->confirmNote = '<strong>Catatan Alur:</strong> Setelah diteruskan, berkas otomatis masuk ke antrean persetujuan Kepala Desa dan siap disahkan secara elektronik.';
        $this->confirmButtonLabel = 'Ya, Teruskan ke Kades';
        $this->confirmModalOpen = true;
    }

    public function promptApproveOrder(string $uid): void
    {
        $this->confirmUid = $uid;
        $this->confirmAction = 'approve';
        $this->confirmTitle = 'Sahkan & Terbitkan Surat Resmi?';

        $item = $this->resolveDetailItem($uid);
        $subject = $item['resident_name'] ?? 'Pemohon';
        $service = $item['serviceLabel'] ?? 'Permohonan Surat';

        $this->confirmMessage = "Surat resmi {$service} untuk {$subject} akan disetujui dan disahkan dengan Tanda Tangan Elektronik (TTE) Kepala Desa.";
        $this->confirmNote = '<strong>Pemberitahuan:</strong> Nomor surat dinas resmi akan otomatis diterbitkan dari Buku Agenda Surat Keluar Desa dan QR Code keabsahan akan aktif seketika.';
        $this->confirmButtonLabel = 'Ya, Setujui & Sahkan TTE';
        $this->confirmModalOpen = true;
    }

    public function cancelConfirmAction(): void
    {
        $this->confirmModalOpen = false;
        $this->confirmUid = null;
        $this->confirmTitle = '';
        $this->confirmMessage = '';
        $this->confirmNote = '';
    }

    public function executeConfirmAction(ManageOutgoingLetter $workflow): void
    {
        if (! $this->confirmUid) {
            $this->confirmModalOpen = false;

            return;
        }

        $uid = $this->confirmUid;
        $action = $this->confirmAction;
        $this->cancelConfirmAction();

        if ($action === 'respond') {
            $this->respondOrder($uid, $workflow);
        } elseif ($action === 'approve') {
            $this->approveOrder($uid, $workflow);
        }
    }

    public function respondOrder(string $uid, ManageOutgoingLetter $workflow): void
    {
        abort_unless(
            $this->user()->hasPermission('pelayanan_publik.verify')
            || $this->user()->hasPermission('surat_keluar.precheck')
            || $this->user()->hasPermission('surat_keluar.review'),
            403
        );
        $letter = OutgoingLetter::where('uid', $uid)->first();

        if ($letter) {
            if ($letter->status === 'DRAFT') {
                $workflow->submit($this->user(), $letter);
                $letter->refresh();
            }
            if ($letter->status === 'IN_PRECHECK') {
                $workflow->precheck($this->user(), $letter, true, 'Surat balasan permohonan disetujui petugas pelayanan.');
                $letter->refresh();
            }
            if ($letter->status === 'IN_REVIEW') {
                $workflow->review($this->user(), $letter, true, 'Verifikasi berkas selesai, diteruskan untuk tanda tangan Kepala Desa.');
            }

            $this->notice = 'Surat balasan berhasil diproses dan diteruskan untuk tanda tangan Kepala Desa.';
        } else {
            $birth = BirthRegistration::where('uid', $uid)->first();
            if ($birth && $birth->status === 'SUBMITTED') {
                app(\App\Actions\ManageBirthRegistration::class)->verifyAndForward($this->user(), $birth, 'Berkas diverifikasi petugas pelayanan.');
                $this->notice = 'Permohonan surat kelahiran berhasil diverifikasi dan diteruskan ke Kepala Desa.';
            }
            $death = DeathRegistration::where('uid', $uid)->first();
            if ($death && $death->status === 'SUBMITTED') {
                app(\App\Actions\ManageDeathRegistration::class)->verifyAndForward($this->user(), $death, 'Berkas diverifikasi petugas pelayanan.');
                $this->notice = 'Permohonan surat kematian berhasil diverifikasi dan diteruskan ke Kepala Desa.';
            }
            $move = MovementRegistration::where('uid', $uid)->first();
            if ($move && $move->status === 'SUBMITTED') {
                app(\App\Actions\ManageMovementRegistration::class)->verifyAndForward($this->user(), $move, 'Berkas diverifikasi petugas pelayanan.');
                $this->notice = 'Permohonan surat pindah berhasil diverifikasi dan diteruskan ke Kepala Desa.';
            }
        }

        if ($this->detailItem && ($this->detailItem['uid'] ?? null) === $uid) {
            $this->detailItem = $this->resolveDetailItem($uid, $this->detailItem['service'] ?? '');
        }
    }

    public function approveOrder(string $uid, ManageOutgoingLetter $workflow): void
    {
        abort_unless(
            $this->user()->hasPermission('pelayanan_publik.approve')
            || $this->user()->hasPermission('surat_keluar.approve')
            || $this->user()->hasPermission('surat_keluar.sign'),
            403
        );
        $letter = OutgoingLetter::where('uid', $uid)->first();

        if ($letter) {
            if ($letter->status === 'DRAFT') {
                $workflow->submit($this->user(), $letter);
                $letter->refresh();
            }
            if ($letter->status === 'IN_PRECHECK') {
                $workflow->precheck($this->user(), $letter, true, 'Pemeriksaan selesai.');
                $letter->refresh();
            }
            if ($letter->status === 'IN_REVIEW') {
                $workflow->review($this->user(), $letter, true, 'Verifikasi selesai.');
                $letter->refresh();
            }
            if ($letter->status === 'PENDING_APPROVAL') {
                $workflow->approve($this->user(), $letter);
                $workflow->sign($this->user(), $letter->fresh());
            }

            $this->notice = 'Surat balasan resmi ditandatangani dan nomor surat otomatis diterbitkan. Siap dicetak!';
        } else {
            $birth = BirthRegistration::where('uid', $uid)->first();
            if ($birth) {
                app(\App\Actions\ManageBirthRegistration::class)->approve($this->user(), $birth);
                $this->notice = 'Surat keterangan kelahiran resmi disetujui dan nomor surat diterbitkan.';
            }
            $death = DeathRegistration::where('uid', $uid)->first();
            if ($death) {
                app(\App\Actions\ManageDeathRegistration::class)->approve($this->user(), $death);
                $this->notice = 'Surat keterangan kematian resmi disetujui dan nomor surat diterbitkan.';
            }
            $move = MovementRegistration::where('uid', $uid)->first();
            if ($move) {
                app(\App\Actions\ManageMovementRegistration::class)->approve($this->user(), $move);
                $this->notice = 'Surat keterangan pindah resmi disetujui dan nomor surat diterbitkan.';
            }
        }

        if ($this->detailItem && ($this->detailItem['uid'] ?? null) === $uid) {
            $this->detailItem = $this->resolveDetailItem($uid, $this->detailItem['service'] ?? '');
        }
    }

    private function scopedVillageId(): int
    {
        if ($this->user()->scope_type === 'village') {
            return (int) $this->user()->scope_id;
        }

        return (int) ($this->scopedVillages()->value('id') ?? 1);
    }

    private function birthQuery(): Builder
    {
        return $this->applyVillageRelationScope(BirthRegistration::query(), 'familyCard.village');
    }

    private function deathQuery(): Builder
    {
        return $this->applyVillageRelationScope(DeathRegistration::query(), 'resident.village');
    }

    private function movementQuery(): Builder
    {
        $user = $this->user();
        if ($user->hasActiveRole('super_admin')) {
            return MovementRegistration::query();
        }

        $villageIds = $this->scopedVillages()->select('villages.id');

        return MovementRegistration::query()->where(fn (Builder $query) => $query
            ->whereIn('origin_village_id', clone $villageIds)
            ->orWhereIn('destination_village_id', clone $villageIds));
    }

    private function applyVillageRelationScope(Builder $query, string $relation): Builder
    {
        $user = $this->user();
        if ($user->hasActiveRole('super_admin')) {
            return $query;
        }

        $villageIds = $this->scopedVillages()->select('villages.id');

        return $query->whereHas($relation, fn (Builder $query) => $query->whereIn('villages.id', $villageIds));
    }

    private function scopedVillages(): Builder
    {
        $user = $this->user();
        $query = Village::query();

        if ($user->hasActiveRole('super_admin')) {
            return $query;
        }

        return match ($user->scope_type) {
            'village' => $query->whereKey($user->scope_id),
            'district' => $query->where('district_id', $user->scope_id),
            'regency' => $query->whereHas('district', fn (Builder $query) => $query->where('regency_id', $user->scope_id)),
            default => $query->whereRaw('1 = 0'),
        };
    }

    private function user(): User
    {
        return auth()->user() ?? abort(403);
    }
}
