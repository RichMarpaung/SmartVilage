<?php

namespace App\Livewire;

use App\Actions\ManageArchiveFolders;
use App\Actions\ManageOutgoingLetter;
use App\Livewire\Concerns\InteractsWithAdministrationVillage;
use App\Models\OutgoingLetter;
use App\Models\OutgoingLetterVersion;
use App\Models\Resident;
use App\Models\User;
use App\Models\Village;
use App\Support\AdministrationScope;
use App\Support\LetterWorkflow;
use App\Support\OutgoingLetterAccess;
use App\Support\SensitiveData;
use App\Support\UploadedFileMetadata;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class OutgoingLetters extends Component
{
    use InteractsWithAdministrationVillage, WithFileUploads, WithPagination;

    #[Locked]
    public string $serviceType = 'GENERAL';

    #[Locked]
    public ?string $editingUid = null;

    public string $residentSearch = '';

    public string $search = '';

    public string $status = '';

    public bool $formOpen = false;

    public ?string $detailUid = null;

    public array $form = [];

    public $documentFile;

    public $distributionProof;

    public string $reviewNote = '';

    public array $distributionForm = ['channel' => 'HAND_DELIVERY', 'destination' => '', 'notes' => ''];

    public string $archiveFolderId = '';

    public ?string $notice = null;

    public function mount(string $serviceType = 'GENERAL'): void
    {
        $valid = array_unique(array_merge(['GENERAL', 'SKTM', 'DOMICILE', 'KTP_REQUEST', 'KK_REQUEST', 'BUSINESS', 'HEIR', 'MARRIAGE_INTRO'], \App\Support\PublicServiceCatalog::codes()));
        abort_unless(in_array($serviceType, $valid, true), 404);
        $this->serviceType = $serviceType;
        abort_unless(OutgoingLetterAccess::allows($this->user(), $serviceType, 'view'), 403);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function openCreate(): void
    {
        abort_unless(OutgoingLetterAccess::allows($this->user(), $this->serviceType, 'create'), 403);
        $this->editingUid = null;
        $this->residentSearch = '';
        $defaultSubject = $this->serviceType === 'GENERAL'
            ? ''
            : match ($this->serviceType) {
                'SKTM' => 'Surat Keterangan Tidak Mampu',
                'DOMICILE' => 'Surat Keterangan Domisili',
                'KTP_REQUEST' => 'Surat Pengantar KTP-el',
                'KK_REQUEST' => 'Surat Pengantar Kartu Keluarga',
                'BUSINESS' => 'Surat Keterangan Usaha (SKU)',
                'HEIR' => 'Surat Keterangan Ahli Waris',
                'MARRIAGE_INTRO' => 'Surat Pengantar Nikah (N1-N4)',
                default => \App\Support\PublicServiceCatalog::nameFor($this->serviceType),
            };
        $this->form = [
            'letter_type' => $this->serviceType,
            'resident_id' => '',
            'purpose' => '',
            'economic_condition' => '',
            'supporting_reference' => '',
            'business_name' => '',
            'business_type' => '',
            'business_address' => '',
            'prospective_spouse_name' => '',
            'heir_notes' => '',
            'recipient_name' => '',
            'recipient_institution' => '',
            'recipient_address' => '',
            'subject' => $defaultSubject,
            'body' => '',
            'classification_code' => $this->serviceType === 'GENERAL'
                ? '000.1.2'
                : \App\Support\PublicServiceCatalog::classificationFor($this->serviceType),
            'security_level' => 'NORMAL',
            'priority' => 'NORMAL',
            'signer_id' => '',
        ];
        $this->initializeAdministrationVillage();
        $this->form['signer_id'] = $this->heads()->first()?->id ?? '';
        if ($this->user()->isCitizen() && $this->user()->resident) {
            $this->selectResident($this->user()->resident->id);
        }
        $this->documentFile = null;
        $this->formOpen = true;
        $this->resetValidation();
    }

    public function save(ManageOutgoingLetter $workflow): void
    {
        $this->enforceAdministrationVillageScope();
        $letterType = $this->form['letter_type'] ?? $this->serviceType;
        $isSktm = $letterType === 'SKTM';
        $isPopulation = in_array($letterType, \App\Support\PublicServiceCatalog::codes(), true)
            || in_array($letterType, ['SKTM', 'DOMICILE', 'KTP_REQUEST', 'KK_REQUEST', 'BUSINESS', 'HEIR', 'MARRIAGE_INTRO'], true);
        $validTypes = array_unique(array_merge(['GENERAL', 'SKTM', 'DOMICILE', 'KTP_REQUEST', 'KK_REQUEST', 'BUSINESS', 'HEIR', 'MARRIAGE_INTRO'], \App\Support\PublicServiceCatalog::codes()));
        $rules = [
            'form.village_id' => ['required', 'integer', 'exists:villages,id'],
            'form.letter_type' => ['sometimes', \Illuminate\Validation\Rule::in($validTypes)],
            'form.classification_code' => ['nullable', 'string', 'max:64'],
            'form.security_level' => ['required', 'in:NORMAL,RESTRICTED,CONFIDENTIAL'],
            'form.priority' => ['required', 'in:NORMAL,HIGH,URGENT'],
            'documentFile' => ['nullable', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png', 'max:10240'],
        ];
        if ($isSktm) {
            $rules += [
                'form.resident_id' => ['required', 'integer'],
                'form.purpose' => ['required', 'string', 'min:5', 'max:500'],
                'form.economic_condition' => ['required', 'string', 'min:5', 'max:1000'],
                'form.supporting_reference' => ['required', 'string', 'min:5', 'max:1000'],
            ];
        } elseif ($isPopulation) {
            $rules += [
                'form.resident_id' => ['required', 'integer'],
                'form.purpose' => ['required', 'string', 'min:3', 'max:500'],
                'form.subject' => ['nullable', 'string', 'max:255'],
                'form.body' => ['nullable', 'string', 'max:30000'],
                'form.business_name' => ['nullable', 'string', 'max:255'],
                'form.business_type' => ['nullable', 'string', 'max:255'],
                'form.business_address' => ['nullable', 'string', 'max:500'],
                'form.prospective_spouse_name' => ['nullable', 'string', 'max:255'],
                'form.heir_notes' => ['nullable', 'string', 'max:1000'],
            ];
        } else {
            $rules += [
                'form.recipient_name' => ['required', 'string', 'max:255'],
                'form.recipient_institution' => ['nullable', 'string', 'max:255'],
                'form.recipient_address' => ['nullable', 'string', 'max:2000'],
                'form.subject' => ['required', 'string', 'max:255'],
                'form.body' => ['required', 'string', 'max:30000'],
            ];
        }
        $validated = $this->validate($rules);
        if ($this->editingUid) {
            $existing = $this->scopedLetters()->where('uid', $this->editingUid)->firstOrFail();
            abort_unless(($existing->letter_type === 'SKTM') === $isSktm, 422);
            $letter = $workflow->update($this->user(), $existing, $validated['form']);
        } else {
            $letter = $workflow->create($this->user(), $validated['form']);
        }
        if ($this->documentFile) {
            $this->storeVersion($letter, 'DRAFT');
        }
        $this->formOpen = false;
        $this->detailUid = $letter->uid;
        $this->notice = $this->editingUid
            ? 'Perubahan surat disimpan. Silakan ajukan kembali untuk verifikasi.'
            : ($isSktm ? 'Draft SKTM berhasil dibuat. Silakan ajukan untuk verifikasi.' : ($isPopulation ? 'Draft surat pelayanan publik berhasil dibuat. Silakan ajukan untuk verifikasi.' : 'Draft surat keluar berhasil dibuat.'));
    }

    public function openEdit(string $uid): void
    {
        abort_unless(OutgoingLetterAccess::allows($this->user(), $this->serviceType, 'update'), 403);
        $letter = $this->scopedLetters()->where('uid', $uid)->firstOrFail();
        abort_unless(in_array($letter->status, ['DRAFT', 'REVISION_REQUIRED'], true), 403);
        $this->editingUid = $uid;
        $this->form = $letter->only(['village_id', 'letter_type', 'resident_id', 'recipient_name', 'recipient_institution', 'recipient_address', 'subject', 'body', 'classification_code', 'security_level', 'priority', 'signer_id']);
        $this->form += array_intersect_key($letter->sktm_details ?? [], array_flip(['purpose', 'economic_condition', 'supporting_reference', 'business_name', 'business_type', 'business_address', 'prospective_spouse_name', 'heir_notes']));
        $this->residentSearch = $letter->resident?->full_name ?? ($letter->recipient_name ?: '');
        $this->detailUid = null;
        $this->formOpen = true;
        $this->documentFile = null;
        $this->resetValidation();
    }

    public function selectResident(int $id): void
    {
        abort_unless(OutgoingLetterAccess::allows($this->user(), $this->serviceType, 'create') || OutgoingLetterAccess::allows($this->user(), $this->serviceType, 'update'), 403);
        $this->enforceAdministrationVillageScope();
        $resident = $this->residents()->findOrFail($id);
        $this->form['resident_id'] = $resident->id;
        $this->residentSearch = $resident->full_name;
        $this->form['recipient_name'] = $resident->full_name;
        $this->form['recipient_address'] = $resident->current_address ?? '';
    }

    public function updatedResidentSearch(): void
    {
        $this->form['resident_id'] = '';
    }

    private function residents()
    {
        if ($this->user()->isCitizen()) {
            $resident = $this->user()->resident;
            if (! $resident) {
                return Resident::query()->whereRaw('1 = 0');
            }

            return Resident::query()
                ->where('family_card_number', $resident->family_card_number)
                ->where('village_id', $resident->village_id)
                ->where('life_status', 'ALIVE');
        }

        return app(AdministrationScope::class)->apply($this->user(), Resident::query(), 'residents.village_id')
            ->where('village_id', (int) ($this->form['village_id'] ?? 0))->where('life_status', 'ALIVE');
    }

    public function showDetail(string $uid): void
    {
        $letter = $this->scopedLetters()->where('uid', $uid)->firstOrFail();
        $this->detailUid = $uid;
        $this->archiveFolderId = (string) app(ManageArchiveFolders::class)
            ->defaultFolder($letter->village_id, 'OUTGOING_LETTER')->id;
        $this->notice = null;
        $this->reviewNote = '';
        $this->distributionForm = [
            'channel' => 'HAND_DELIVERY',
            'destination' => $letter->recipient_institution ?: $letter->recipient_name,
            'notes' => '',
        ];
    }

    public function submit(ManageOutgoingLetter $workflow): void
    {
        $workflow->submit($this->user(), $this->detailLetter());
        $this->notice = 'Surat diajukan kepada pemeriksa sesuai alur desa.';
    }

    public function precheck(bool $accepted, ManageOutgoingLetter $workflow): void
    {
        $workflow->precheck($this->user(), $this->detailLetter(), $accepted, $this->reviewNote);
        $this->reviewNote = '';
        $this->notice = $accepted ? 'Pemeriksaan awal selesai.' : 'Draft dikembalikan untuk diperbaiki.';
    }

    public function review(bool $accepted, ManageOutgoingLetter $workflow): void
    {
        $workflow->review($this->user(), $this->detailLetter(), $accepted, $this->reviewNote);
        $this->reviewNote = '';
        $this->notice = $accepted ? 'Verifikasi selesai. Surat diteruskan ke tahap berikutnya.' : 'Draft dikembalikan untuk diperbaiki.';
    }

    public function approve(ManageOutgoingLetter $workflow): void
    {
        $workflow->approve($this->user(), $this->detailLetter());
        $this->notice = in_array($this->detailLetter()->letter_type, ['SKTM', 'DOMICILE', 'KTP_REQUEST', 'KK_REQUEST', 'BUSINESS', 'HEIR', 'MARRIAGE_INTRO'], true)
            ? ($this->detailLetter()->letter_type === 'SKTM'
                ? 'SKTM ditandatangani dan nomor surat otomatis diterbitkan. Surat siap dicetak.'
                : 'Surat ditandatangani dan nomor surat otomatis diterbitkan. Surat siap dicetak.')
            : 'Surat ditandatangani. Menunggu penomoran oleh petugas.';
    }

    public function returnBySigner(ManageOutgoingLetter $workflow): void
    {
        $workflow->returnBySigner($this->user(), $this->detailLetter(), $this->reviewNote);
        $this->notice = 'Surat dikembalikan untuk perbaikan.';
    }

    public function sign(ManageOutgoingLetter $workflow): void
    {
        $workflow->sign($this->user(), $this->detailLetter());
        $this->notice = $this->detailLetter()->letter_type === 'SKTM'
            ? 'SKTM ditandatangani dan nomor surat otomatis diterbitkan. Surat siap dicetak.'
            : 'Tanda tangan lokal telah dicatat.';
    }

    public function number(ManageOutgoingLetter $workflow): void
    {
        $workflow->number($this->user(), $this->detailLetter());
        $this->notice = 'Nomor surat berhasil diterbitkan.';
    }

    public function distribute(ManageOutgoingLetter $workflow): void
    {
        $validated = $this->validate([
            'distributionForm.channel' => ['required', 'in:HAND_DELIVERY,EMAIL,POST,COURIER,OTHER'],
            'distributionForm.destination' => ['required', 'string', 'max:255'],
            'distributionForm.notes' => ['nullable', 'string', 'max:2000'],
            'distributionProof' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ]);
        $letter = $this->detailLetter();
        $distribution = $workflow->distribute($this->user(), $letter, $validated['distributionForm']);
        if ($this->distributionProof) {
            $path = $this->distributionProof->store("administration/{$letter->village_id}/outgoing/{$letter->uid}/distribution-proofs", 'local');
            $distribution->update(['proof_disk' => 'local', 'proof_path' => $path]);
        }
        $this->distributionForm = ['channel' => 'HAND_DELIVERY', 'destination' => '', 'notes' => ''];
        $this->distributionProof = null;
        $this->notice = 'Distribusi surat berhasil dicatat.';
    }

    public function archive(ManageOutgoingLetter $workflow): void
    {
        $this->validate(['archiveFolderId' => ['required', 'integer', 'exists:archive_folders,id']]);
        $workflow->archive($this->user(), $this->detailLetter(), (int) $this->archiveFolderId);
        $this->notice = 'Surat keluar berhasil diarsipkan.';
    }

    public function uploadVersion(): void
    {
        abort_unless(OutgoingLetterAccess::allows($this->user(), $this->serviceType, 'update'), 403);
        $this->validate(['documentFile' => ['required', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png', 'max:10240']]);
        $letter = $this->detailLetter();
        abort_unless(in_array($letter->status, ['DRAFT', 'REVISION_REQUIRED'], true), 403);
        $this->storeVersion($letter, 'DRAFT');
        $this->documentFile = null;
        $this->notice = 'Versi dokumen berhasil diunggah.';
    }

    public function render(AdministrationScope $scope): View
    {
        $user = $this->user();
        $query = $this->scopedLetters()
            ->with(['creator', 'signer', 'versions', 'distributions'])
            ->when($this->search, fn ($builder) => $builder->where(function ($nested) {
                $term = '%'.$this->search.'%';
                $nested->where('letter_number', 'like', $term)->orWhere('recipient_name', 'like', $term)
                    ->orWhere('recipient_institution', 'like', $term)->orWhere('subject', 'like', $term);
            }))
            ->when($this->status, fn ($builder) => $builder->where('status', $this->status))
            ->latest();
        $detail = $this->detailUid ? $this->detailLetter()->load(['versions', 'distributions', 'signer']) : null;

        return view('livewire.outgoing-letters', [
            'selectedResident' => $this->formOpen && ($this->form['resident_id'] ?? null) ? $this->residents()->find($this->form['resident_id']) : null,
            'residentOptions' => $this->formOpen && mb_strlen(trim($this->residentSearch)) >= 2 ? $this->residents()->where(fn ($q) => $q->where('full_name', 'like', '%'.mb_substr($this->residentSearch, 0, 100).'%')->orWhere('nik', 'like', '%'.mb_substr($this->residentSearch, 0, 100).'%'))->orderBy('full_name')->limit(15)->get()->map(fn ($r) => ['value' => $r->id, 'label' => $r->full_name, 'description' => SensitiveData::maskIdentifier($r->nik)])->all() : [],
            'letters' => $query->paginate(10), 'detail' => $detail, 'heads' => $this->formOpen ? $this->heads() : collect(),
            'villageOptions' => $this->administrationVillageOptions($scope),
            'requiresVillageSelection' => $this->requiresAdministrationVillageSelection(),
            'canCreate' => OutgoingLetterAccess::allows($user, $this->serviceType, 'create'),
            'canUpdate' => ! $user->isCitizen() ? OutgoingLetterAccess::allows($user, $this->serviceType, 'update') : ($detail && (int) $detail->created_by === $user->id && in_array($detail->status, ['DRAFT', 'REVISION_REQUIRED'], true)),
            'canPrecheck' => $detail && ! $user->isCitizen() ? app(LetterWorkflow::class)->canAct($user, $detail, 'verify') : false,
            'canReview' => $detail && ! $user->isCitizen() ? app(LetterWorkflow::class)->canAct($user, $detail, 'verify') : false,
            'canApprove' => $detail && ! $user->isCitizen() ? app(LetterWorkflow::class)->canAct($user, $detail, 'sign') : false,
            'canSign' => ! $user->isCitizen() && $user->hasPermission('surat_keluar.sign'),
            'canNumber' => ! $user->isCitizen() && $user->hasPermission('surat_keluar.number'),
            'canDistribute' => ! $user->isCitizen() && $user->hasPermission('surat_keluar.distribute'),
            'canArchive' => ! $user->isCitizen() && $user->hasPermission('surat_keluar.archive'),
            'archiveFolderOptions' => $detail ? app(ManageArchiveFolders::class)->options($detail->village_id) : [],
        ]);
    }

    private function storeVersion(OutgoingLetter $letter, string $stage): void
    {
        DB::transaction(function () use ($letter, $stage): void {
            $locked = OutgoingLetter::query()->lockForUpdate()->findOrFail($letter->id);
            $next = ($locked->versions()->max('version_number') ?? 0) + 1;
            $metadata = UploadedFileMetadata::capture($this->documentFile);
            $path = $this->documentFile->store("administration/{$locked->village_id}/outgoing/{$locked->uid}", 'local');
            OutgoingLetterVersion::query()->create([
                'outgoing_letter_id' => $locked->id, 'version_number' => $next, 'stage' => $stage,
                'disk' => 'local', 'path' => $path, ...$metadata, 'created_by' => $this->user()->id,
            ]);
        });
    }

    private function heads()
    {
        $villageId = (int) ($this->form['village_id'] ?? ($this->user()->scope_type === 'village' ? $this->user()->scope_id : 0));

        if (! $villageId) {
            return collect();
        }
        $workflowType = match ($this->form['letter_type'] ?? $this->serviceType) {
            'SKTM' => 'sktm',
            'DOMICILE' => 'domicile',
            'KTP_REQUEST' => 'ktp_request',
            'KK_REQUEST' => 'kk_request',
            'BUSINESS' => 'business',
            'HEIR' => 'heir',
            'MARRIAGE_INTRO' => 'marriage_intro',
            default => 'outgoing',
        };
        $steps = app(LetterWorkflow::class)->definition($villageId, $workflowType);

        return User::whereKey(end($steps)['user_id'])->get();
    }

    protected function administrationVillageChanged(?Village $village): void
    {
        $this->residentSearch = '';
        $this->form['resident_id'] = '';
        $this->form['signer_id'] = $village ? $this->heads()->first()?->id ?? '' : '';
    }

    private function scopedLetters()
    {
        abort_unless(OutgoingLetterAccess::allows($this->user(), $this->serviceType, 'view'), 403);

        $query = app(AdministrationScope::class)->apply($this->user(), OutgoingLetter::query(), 'outgoing_letters.village_id')
            ->when($this->serviceType !== 'GENERAL', fn ($q) => $q->where('letter_type', $this->serviceType));

        // Untuk buku Surat Keluar umum, surat permohonan layanan warga hanya masuk setelah disetujui (berstatus SIGNED, NUMBERED, DISTRIBUTED, ARCHIVED)
        if ($this->serviceType === 'GENERAL') {
            $query->where(function ($q) {
                $q->where('letter_type', 'GENERAL')
                    ->orWhereIn('status', ['SIGNED', 'NUMBERED', 'DISTRIBUTED', 'ARCHIVED']);
            });
        }

        if ($this->user()->isCitizen()) {
            $residentId = $this->user()->resident_id;
            $familyCardNumber = $this->user()->resident?->family_card_number;

            $query->where(function ($sub) use ($residentId, $familyCardNumber) {
                $sub->where('created_by', $this->user()->id)
                    ->when($residentId, fn ($q) => $q->orWhere('resident_id', $residentId))
                    ->when($familyCardNumber, function ($q) use ($familyCardNumber) {
                        $q->orWhereHas('resident', fn ($r) => $r->where('family_card_number', $familyCardNumber));
                    });
            });
        }

        return $query;
    }

    private function detailLetter(): OutgoingLetter
    {
        abort_unless($this->detailUid, 404);

        return $this->scopedLetters()->where('uid', $this->detailUid)->firstOrFail();
    }

    private function user(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }
}
