<?php

namespace App\Livewire;

use App\Models\CustomaryLeader;
use App\Models\PoliticalParty;
use App\Models\PoliticalPartyCadre;
use App\Models\Resident;
use App\Models\User;
use App\Models\Village;
use App\Support\AdministrationScope;
use App\Support\SensitiveData;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;

class PoliticsAndCustoms extends Component
{
    use WithFileUploads;
    public string $activeTab = 'politics';

    // Filter Partai Politik
    public string $partySearch = '';

    public string $partyStatusFilter = '';

    public int $partyPage = 1;

    // Filter Ketua Adat & Pemangku Adat
    public string $customSearch = '';

    public string $customPositionFilter = '';

    public string $customStatusFilter = '';

    public int $customPage = 1;

    // Modal Partai Politik
    public bool $partyModalOpen = false;

    public ?int $editingPartyId = null;

    public string $partyName = '';

    public string $partyAbbreviation = '';

    public string $partyRegistrationNumber = '';

    public string $partyChairpersonName = '';

    public string $partySecretariatAddress = '';

    public string $partyStatus = 'ACTIVE';

    public string $partyNotes = '';

    // Modal Detail Partai & Daftar Kader
    public bool $partyDetailModalOpen = false;

    public ?int $detailPartyId = null;

    // Modal Kader Partai
    public bool $cadreModalOpen = false;

    public ?int $editingCadreId = null;

    public ?int $cadrePartyId = null;

    public bool $cadreIsManual = false;

    public ?int $cadreResidentId = null;

    public string $cadreResidentSearch = '';

    public string $cadreManualName = '';

    public string $cadreManualNik = '';

    public string $cadreManualReason = '';

    public string $cadreRole = 'KADER';

    public string $cadreKtaNumber = '';

    public mixed $cadreSkDocument = null;

    public ?string $existingCadreSkName = null;

    public ?string $existingCadreSkUid = null;

    public string $cadreJoinedAt = '';

    public string $cadreStatus = 'ACTIVE';

    public string $cadreNotes = '';

    // Modal Detail Ketua Adat
    public bool $customDetailModalOpen = false;

    public ?int $detailCustomId = null;

    // Modal Form Ketua Adat
    public bool $customModalOpen = false;

    public ?int $editingCustomId = null;

    public bool $customIsManual = false;

    public ?int $customResidentId = null;

    public string $customResidentSearch = '';

    public string $customManualName = '';

    public string $customManualNik = '';

    public string $customManualReason = '';

    public string $customInstitution = '';

    public string $customPosition = 'KETUA_ADAT';

    public string $customPositionOther = '';

    public string $customDecreeNumber = '';

    public string $customAppointedAt = '';

    public string $customTermEndAt = '';

    public string $customStatus = 'ACTIVE';

    public string $customNotes = '';

    // Konfirmasi Hapus
    public bool $deleteModalOpen = false;

    public string $deleteTargetType = '';

    public ?int $deleteTargetId = null;

    public string $deleteTargetLabel = '';

    // Toast
    public ?string $notice = null;

    public ?string $error = null;

    public int $flash = 0;

    public function mount(): void
    {
        abort_unless(! $this->user()->isCitizen(), 403);
    }

    public function setTab(string $tab): void
    {
        abort_unless(in_array($tab, ['politics', 'customs'], true), 422);
        $this->activeTab = $tab;
    }

    public function updatedPartySearch(): void
    {
        $this->partyPage = 1;
    }

    public function updatedPartyStatusFilter(): void
    {
        $this->partyPage = 1;
    }

    public function updatedCustomSearch(): void
    {
        $this->customPage = 1;
    }

    public function updatedCustomPositionFilter(): void
    {
        $this->customPage = 1;
    }

    public function updatedCustomStatusFilter(): void
    {
        $this->customPage = 1;
    }

    public function nextPartyPage(): void
    {
        $this->partyPage++;
    }

    public function previousPartyPage(): void
    {
        $this->partyPage = max(1, $this->partyPage - 1);
    }

    public function nextCustomPage(): void
    {
        $this->customPage++;
    }

    public function previousCustomPage(): void
    {
        $this->customPage = max(1, $this->customPage - 1);
    }

    public function resetPartyFilters(): void
    {
        $this->partySearch = '';
        $this->partyStatusFilter = '';
        $this->partyPage = 1;
    }

    public function resetCustomFilters(): void
    {
        $this->customSearch = '';
        $this->customPositionFilter = '';
        $this->customStatusFilter = '';
        $this->customPage = 1;
    }

    // === PARTAI POLITIK ===

    public function openCreateParty(): void
    {
        $this->authorizeManage();
        $this->resetPartyForm();
        $this->partyModalOpen = true;
    }

    public function openEditParty(int $id): void
    {
        $this->authorizeManage();
        $party = $this->scopedPartyQuery()->findOrFail($id);

        $this->editingPartyId = $party->id;
        $this->partyName = $party->name;
        $this->partyAbbreviation = (string) ($party->abbreviation ?? '');
        $this->partyRegistrationNumber = (string) ($party->registration_number ?? '');
        $this->partyChairpersonName = (string) ($party->chairperson_name ?? '');
        $this->partySecretariatAddress = (string) ($party->secretariat_address ?? '');
        $this->partyStatus = $party->status;
        $this->partyNotes = (string) ($party->notes ?? '');
        $this->partyModalOpen = true;
    }

    public function saveParty(): void
    {
        $this->authorizeManage();

        $validated = $this->validate([
            'partyName' => ['required', 'string', 'max:150'],
            'partyAbbreviation' => ['nullable', 'string', 'max:40'],
            'partyRegistrationNumber' => ['nullable', 'string', 'max:100'],
            'partyChairpersonName' => ['nullable', 'string', 'max:150'],
            'partySecretariatAddress' => ['nullable', 'string', 'max:255'],
            'partyStatus' => ['required', Rule::in(array_keys(PoliticalParty::STATUSES))],
            'partyNotes' => ['nullable', 'string', 'max:1000'],
        ], [], [
            'partyName' => 'Nama Partai Politik',
            'partyAbbreviation' => 'Singkatan',
            'partyRegistrationNumber' => 'Nomor SK / Registrasi',
            'partyChairpersonName' => 'Ketua DPC / Ranting',
            'partySecretariatAddress' => 'Alamat Sekretariat',
            'partyStatus' => 'Status',
            'partyNotes' => 'Catatan',
        ]);

        $villageId = $this->scopedVillageId();

        DB::transaction(function () use ($validated, $villageId): void {
            if ($this->editingPartyId) {
                $party = $this->scopedPartyQuery()->findOrFail($this->editingPartyId);
                $party->update([
                    'name' => $validated['partyName'],
                    'abbreviation' => $validated['partyAbbreviation'] ?: null,
                    'registration_number' => $validated['partyRegistrationNumber'] ?: null,
                    'chairperson_name' => $validated['partyChairpersonName'] ?: null,
                    'secretariat_address' => $validated['partySecretariatAddress'] ?: null,
                    'status' => $validated['partyStatus'],
                    'notes' => $validated['partyNotes'] ?: null,
                    'updated_by' => $this->user()->id,
                ]);
            } else {
                PoliticalParty::create([
                    'village_id' => $villageId,
                    'name' => $validated['partyName'],
                    'abbreviation' => $validated['partyAbbreviation'] ?: null,
                    'registration_number' => $validated['partyRegistrationNumber'] ?: null,
                    'chairperson_name' => $validated['partyChairpersonName'] ?: null,
                    'secretariat_address' => $validated['partySecretariatAddress'] ?: null,
                    'status' => $validated['partyStatus'],
                    'notes' => $validated['partyNotes'] ?: null,
                    'created_by' => $this->user()->id,
                    'updated_by' => $this->user()->id,
                ]);
            }
        });

        $this->partyModalOpen = false;
        $this->flashSuccess($this->editingPartyId ? 'Data partai politik berhasil diperbarui.' : 'Partai politik berhasil ditambahkan.');
        $this->resetPartyForm();
    }

    public function openPartyDetail(int $id): void
    {
        $this->scopedPartyQuery()->findOrFail($id);
        $this->detailPartyId = $id;
        $this->partyDetailModalOpen = true;
    }

    // === KADER PARTAI ===

    public function openCreateCadre(int $partyId): void
    {
        $this->authorizeManage();
        $this->scopedPartyQuery()->findOrFail($partyId);
        $this->resetCadreForm();
        $this->cadrePartyId = $partyId;
        $this->cadreModalOpen = true;
    }

    public function openEditCadre(int $cadreId): void
    {
        $this->authorizeManage();
        $cadre = $this->scopedCadreQuery()->with('resident')->findOrFail($cadreId);

        $this->editingCadreId = $cadre->id;
        $this->cadrePartyId = $cadre->political_party_id;
        $this->cadreIsManual = (bool) $cadre->is_manual_entry;
        $this->cadreResidentId = $cadre->resident_id;
        $this->cadreResidentSearch = $cadre->resident
            ? $cadre->resident->full_name.' (NIK: '.SensitiveData::maskIdentifier($cadre->resident->nik).')'
            : '';
        $this->cadreManualName = (string) ($cadre->manual_name ?? '');
        $this->cadreManualNik = (string) ($cadre->manual_nik ?? '');
        $this->cadreManualReason = (string) ($cadre->manual_reason ?? '');
        $this->cadreRole = $cadre->role;
        $this->cadreKtaNumber = (string) ($cadre->kta_number ?? '');
        $this->cadreSkDocument = null;
        $this->existingCadreSkName = $cadre->sk_document_name;
        $this->existingCadreSkUid = $cadre->sk_document_path ? $cadre->uid : null;
        $this->cadreJoinedAt = $cadre->joined_at?->format('Y-m-d') ?? '';
        $this->cadreStatus = $cadre->status;
        $this->cadreNotes = (string) ($cadre->notes ?? '');
        $this->cadreModalOpen = true;
    }

    public function selectCadreResident(int $residentId): void
    {
        $resident = $this->scopedResidentQuery()->findOrFail($residentId);
        $this->cadreResidentId = $resident->id;
        $this->cadreResidentSearch = $resident->full_name.' (NIK: '.SensitiveData::maskIdentifier($resident->nik).')';
        $this->cadreIsManual = false;
    }

    public function updatedCadreResidentSearch(): void
    {
        $this->cadreResidentId = null;
    }

    public function saveCadre(): void
    {
        $this->authorizeManage();
        $party = $this->scopedPartyQuery()->findOrFail((int) $this->cadrePartyId);

        $rules = [
            'cadreRole' => ['required', Rule::in(array_keys(PoliticalPartyCadre::ROLES))],
            'cadreKtaNumber' => ['nullable', 'string', 'max:80'],
            'cadreSkDocument' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'cadreJoinedAt' => ['nullable', 'date'],
            'cadreStatus' => ['required', Rule::in(array_keys(PoliticalPartyCadre::STATUSES))],
            'cadreNotes' => ['nullable', 'string', 'max:1000'],
        ];

        if ($this->cadreIsManual) {
            $rules['cadreManualName'] = ['required', 'string', 'max:150'];
            $rules['cadreManualNik'] = ['nullable', 'string', 'max:32'];
            $rules['cadreManualReason'] = ['required', 'string', 'max:255'];
        } else {
            $rules['cadreResidentId'] = ['required', 'integer'];
        }

        $validated = $this->validate($rules, [], [
            'cadreResidentId' => 'Penduduk',
            'cadreManualName' => 'Nama Kader',
            'cadreManualNik' => 'NIK',
            'cadreManualReason' => 'Alasan Input Manual',
            'cadreRole' => 'Jabatan / Peran',
            'cadreKtaNumber' => 'Nomor KTA',
            'cadreSkDocument' => 'Dokumen SK Kader',
            'cadreJoinedAt' => 'Tanggal Bergabung',
            'cadreStatus' => 'Status',
        ]);

        if (! $this->cadreIsManual) {
            $this->scopedResidentQuery()->findOrFail((int) $this->cadreResidentId);
        }

        DB::transaction(function () use ($validated, $party): void {
            $existingCadre = $this->editingCadreId
                ? $this->scopedCadreQuery()->findOrFail($this->editingCadreId)
                : null;

            $payload = [
                'village_id' => $party->village_id,
                'political_party_id' => $party->id,
                'resident_id' => $this->cadreIsManual ? null : $this->cadreResidentId,
                'is_manual_entry' => $this->cadreIsManual,
                'manual_name' => $this->cadreIsManual ? $validated['cadreManualName'] : null,
                'manual_nik' => $this->cadreIsManual ? ($validated['cadreManualNik'] ?: null) : null,
                'manual_reason' => $this->cadreIsManual ? $validated['cadreManualReason'] : null,
                'role' => $validated['cadreRole'],
                'kta_number' => $validated['cadreKtaNumber'] ?: null,
                'joined_at' => $validated['cadreJoinedAt'] ?: null,
                'status' => $validated['cadreStatus'],
                'notes' => $validated['cadreNotes'] ?: null,
                'updated_by' => $this->user()->id,
            ];

            if ($this->cadreSkDocument) {
                if ($existingCadre?->sk_document_path && Storage::disk('local')->exists($existingCadre->sk_document_path)) {
                    Storage::disk('local')->delete($existingCadre->sk_document_path);
                }

                $payload['sk_document_path'] = $this->cadreSkDocument->store("politics/cadres/{$party->village_id}", 'local');
                $payload['sk_document_name'] = $this->cadreSkDocument->getClientOriginalName();
                $payload['sk_document_mime'] = $this->cadreSkDocument->getMimeType() ?: 'application/pdf';
            }

            if ($existingCadre) {
                $existingCadre->update($payload);
            } else {
                PoliticalPartyCadre::create([
                    ...$payload,
                    'created_by' => $this->user()->id,
                ]);
            }
        });

        $this->cadreModalOpen = false;
        $this->flashSuccess($this->editingCadreId ? 'Data kader partai berhasil diperbarui.' : 'Kader partai berhasil ditambahkan.');
        $this->resetCadreForm();
    }

    // === KETUA ADAT & PEMANGKU ADAT ===

    public function openCreateCustomLeader(): void
    {
        $this->authorizeManage();
        $this->resetCustomForm();
        $this->customModalOpen = true;
    }

    public function openEditCustomLeader(int $id): void
    {
        $this->authorizeManage();
        $leader = $this->scopedCustomQuery()->with('resident')->findOrFail($id);

        $this->editingCustomId = $leader->id;
        $this->customIsManual = (bool) $leader->is_manual_entry;
        $this->customResidentId = $leader->resident_id;
        $this->customResidentSearch = $leader->resident
            ? $leader->resident->full_name.' (NIK: '.SensitiveData::maskIdentifier($leader->resident->nik).')'
            : '';
        $this->customManualName = (string) ($leader->manual_name ?? '');
        $this->customManualNik = (string) ($leader->manual_nik ?? '');
        $this->customManualReason = (string) ($leader->manual_reason ?? '');
        $this->customInstitution = $leader->customary_institution;
        $this->customPosition = $leader->position;
        $this->customPositionOther = (string) ($leader->custom_position ?? '');
        $this->customDecreeNumber = (string) ($leader->decree_number ?? '');
        $this->customAppointedAt = $leader->appointed_at?->format('Y-m-d') ?? '';
        $this->customTermEndAt = $leader->term_end_at?->format('Y-m-d') ?? '';
        $this->customStatus = $leader->status;
        $this->customNotes = (string) ($leader->notes ?? '');
        $this->customModalOpen = true;
    }

    public function openCustomDetail(int $id): void
    {
        $this->scopedCustomQuery()->findOrFail($id);
        $this->detailCustomId = $id;
        $this->customDetailModalOpen = true;
    }

    public function selectCustomResident(int $residentId): void
    {
        $resident = $this->scopedResidentQuery()->findOrFail($residentId);
        $this->customResidentId = $resident->id;
        $this->customResidentSearch = $resident->full_name.' (NIK: '.SensitiveData::maskIdentifier($resident->nik).')';
        $this->customIsManual = false;
    }

    public function updatedCustomResidentSearch(): void
    {
        $this->customResidentId = null;
    }

    public function saveCustomLeader(): void
    {
        $this->authorizeManage();

        $rules = [
            'customInstitution' => ['required', 'string', 'max:150'],
            'customPosition' => ['required', Rule::in(array_keys(CustomaryLeader::POSITIONS))],
            'customPositionOther' => [$this->customPosition === 'PENGURUS_LAINNYA' ? 'required' : 'nullable', 'string', 'max:120'],
            'customDecreeNumber' => ['nullable', 'string', 'max:100'],
            'customAppointedAt' => ['nullable', 'date'],
            'customTermEndAt' => ['nullable', 'date'],
            'customStatus' => ['required', Rule::in(array_keys(CustomaryLeader::STATUSES))],
            'customNotes' => ['nullable', 'string', 'max:1000'],
        ];

        if ($this->customIsManual) {
            $rules['customManualName'] = ['required', 'string', 'max:150'];
            $rules['customManualNik'] = ['nullable', 'string', 'max:32'];
            $rules['customManualReason'] = ['required', 'string', 'max:255'];
        } else {
            $rules['customResidentId'] = ['required', 'integer'];
        }

        $validated = $this->validate($rules, [], [
            'customResidentId' => 'Penduduk',
            'customManualName' => 'Nama Pemangku Adat',
            'customManualNik' => 'NIK',
            'customManualReason' => 'Alasan Input Manual',
            'customInstitution' => 'Lembaga / Suku Adat',
            'customPosition' => 'Jabatan Adat',
            'customPositionOther' => 'Nama Jabatan Lainnya',
            'customDecreeNumber' => 'Nomor SK Pengukuhan',
            'customAppointedAt' => 'Tanggal Pengukuhan',
            'customTermEndAt' => 'Akhir Masa Bakti',
            'customStatus' => 'Status',
        ]);

        if (! $this->customIsManual) {
            $this->scopedResidentQuery()->findOrFail((int) $this->customResidentId);
        }

        $villageId = $this->scopedVillageId();

        DB::transaction(function () use ($validated, $villageId): void {
            $payload = [
                'village_id' => $villageId,
                'resident_id' => $this->customIsManual ? null : $this->customResidentId,
                'is_manual_entry' => $this->customIsManual,
                'manual_name' => $this->customIsManual ? $validated['customManualName'] : null,
                'manual_nik' => $this->customIsManual ? ($validated['customManualNik'] ?: null) : null,
                'manual_reason' => $this->customIsManual ? $validated['customManualReason'] : null,
                'customary_institution' => $validated['customInstitution'],
                'position' => $validated['customPosition'],
                'custom_position' => $validated['customPosition'] === 'PENGURUS_LAINNYA' ? $validated['customPositionOther'] : null,
                'decree_number' => $validated['customDecreeNumber'] ?: null,
                'appointed_at' => $validated['customAppointedAt'] ?: null,
                'term_end_at' => $validated['customTermEndAt'] ?: null,
                'status' => $validated['customStatus'],
                'notes' => $validated['customNotes'] ?: null,
                'updated_by' => $this->user()->id,
            ];

            if ($this->editingCustomId) {
                $leader = $this->scopedCustomQuery()->findOrFail($this->editingCustomId);
                $leader->update($payload);
            } else {
                CustomaryLeader::create([
                    ...$payload,
                    'created_by' => $this->user()->id,
                ]);
            }
        });

        $this->customModalOpen = false;
        $this->flashSuccess($this->editingCustomId ? 'Data ketua/pemangku adat berhasil diperbarui.' : 'Data ketua/pemangku adat berhasil ditambahkan.');
        $this->resetCustomForm();
    }

    // === HAPUS ===

    public function confirmDelete(string $type, int $id, string $label): void
    {
        $this->authorizeManage();
        abort_unless(in_array($type, ['party', 'cadre', 'custom'], true), 422);

        $this->deleteTargetType = $type;
        $this->deleteTargetId = $id;
        $this->deleteTargetLabel = $label;
        $this->deleteModalOpen = true;
    }

    public function performDelete(): void
    {
        $this->authorizeManage();

        if ($this->deleteTargetType === 'party') {
            $party = $this->scopedPartyQuery()->findOrFail((int) $this->deleteTargetId);
            $party->delete();
            if ($this->detailPartyId === $party->id) {
                $this->partyDetailModalOpen = false;
                $this->detailPartyId = null;
            }
            $this->flashSuccess('Partai politik berhasil dihapus.');
        } elseif ($this->deleteTargetType === 'cadre') {
            $cadre = $this->scopedCadreQuery()->findOrFail((int) $this->deleteTargetId);
            $cadre->delete();
            $this->flashSuccess('Data kader partai berhasil dihapus.');
        } elseif ($this->deleteTargetType === 'custom') {
            $leader = $this->scopedCustomQuery()->findOrFail((int) $this->deleteTargetId);
            $leader->delete();
            if ($this->detailCustomId === $leader->id) {
                $this->customDetailModalOpen = false;
                $this->detailCustomId = null;
            }
            $this->flashSuccess('Data ketua/pemangku adat berhasil dihapus.');
        }

        $this->deleteModalOpen = false;
        $this->deleteTargetId = null;
        $this->deleteTargetType = '';
        $this->deleteTargetLabel = '';
    }

    public function cadreResidentOptions(): Collection
    {
        if (trim($this->cadreResidentSearch) === '' || $this->cadreResidentId) {
            return collect();
        }

        return $this->searchResidents($this->cadreResidentSearch);
    }

    public function customResidentOptions(): Collection
    {
        if (trim($this->customResidentSearch) === '' || $this->customResidentId) {
            return collect();
        }

        return $this->searchResidents($this->customResidentSearch);
    }

    public function render(): View
    {
        $partiesTable = $this->partiesTableData();
        $customsTable = $this->customsTableData();

        $detailParty = $this->detailPartyId
            ? $this->scopedPartyQuery()->with(['village', 'cadres' => fn ($q) => $q->with('resident')->latest()])->find($this->detailPartyId)
            : null;

        $detailCustom = $this->detailCustomId
            ? $this->scopedCustomQuery()->with(['village', 'resident'])->find($this->detailCustomId)
            : null;

        $selectedCadreResident = $this->cadreResidentId
            ? $this->scopedResidentQuery()->find($this->cadreResidentId)
            : null;

        $selectedCustomResident = $this->customResidentId
            ? $this->scopedResidentQuery()->find($this->customResidentId)
            : null;

        return view('livewire.politics-and-customs', [
            'partiesTable' => $partiesTable,
            'customsTable' => $customsTable,
            'detailParty' => $detailParty,
            'detailCustom' => $detailCustom,
            'selectedCadreResident' => $selectedCadreResident,
            'selectedCustomResident' => $selectedCustomResident,
            'cadreResidentOptions' => $this->cadreResidentOptions(),
            'customResidentOptions' => $this->customResidentOptions(),
            'stats' => [
                'parties' => $this->scopedPartyQuery()->count(),
                'cadres' => $this->scopedCadreQuery()->count(),
                'customs' => $this->scopedCustomQuery()->count(),
            ],
            'canManage' => $this->canManage(),
        ]);
    }

    private function partiesTableData(): array
    {
        $query = $this->scopedPartyQuery()
            ->withCount('cadres')
            ->when(trim($this->partySearch) !== '', function (Builder $q): void {
                $term = '%'.trim($this->partySearch).'%';
                $q->where(function (Builder $sub) use ($term): void {
                    $sub->where('name', 'like', $term)
                        ->orWhere('abbreviation', 'like', $term)
                        ->orWhere('chairperson_name', 'like', $term)
                        ->orWhere('secretariat_address', 'like', $term);
                });
            })
            ->when($this->partyStatusFilter !== '', fn (Builder $q) => $q->where('status', $this->partyStatusFilter))
            ->orderByDesc('cadres_count')
            ->orderBy('name');

        return $this->paginateCollection($query->get(), $this->partyPage, 10);
    }

    private function customsTableData(): array
    {
        $query = $this->scopedCustomQuery()
            ->with('resident')
            ->when(trim($this->customSearch) !== '', function (Builder $q): void {
                $term = '%'.trim($this->customSearch).'%';
                $q->where(function (Builder $sub) use ($term): void {
                    $sub->where('customary_institution', 'like', $term)
                        ->orWhere('decree_number', 'like', $term)
                        ->orWhere('manual_name', 'like', $term)
                        ->orWhere('custom_position', 'like', $term)
                        ->orWhereHas('resident', fn (Builder $r) => $r->where('full_name', 'like', $term)->orWhere('nik', 'like', $term));
                });
            })
            ->when($this->customPositionFilter !== '', fn (Builder $q) => $q->where('position', $this->customPositionFilter))
            ->when($this->customStatusFilter !== '', fn (Builder $q) => $q->where('status', $this->customStatusFilter))
            ->orderBy('customary_institution')
            ->orderBy('position');

        return $this->paginateCollection($query->get(), $this->customPage, 10);
    }

    private function paginateCollection(Collection $items, int $page, int $perPage): array
    {
        $total = $items->count();
        $lastPage = max(1, (int) ceil($total / $perPage));
        $currentPage = min(max(1, $page), $lastPage);
        $slice = $items->forPage($currentPage, $perPage)->values();

        return [
            'rows' => $slice,
            'total' => $total,
            'page' => $currentPage,
            'lastPage' => $lastPage,
            'from' => $total === 0 ? 0 : (($currentPage - 1) * $perPage) + 1,
            'to' => min($total, $currentPage * $perPage),
        ];
    }

    private function searchResidents(string $term): Collection
    {
        $like = '%'.trim($term).'%';

        return $this->scopedResidentQuery()
            ->where(function (Builder $q) use ($like): void {
                $q->where('full_name', 'like', $like)->orWhere('nik', 'like', $like);
            })
            ->limit(10)
            ->get()
            ->map(fn (Resident $r): array => [
                'value' => $r->id,
                'label' => $r->full_name.' (NIK: '.SensitiveData::maskIdentifier($r->nik).')',
                'meta' => $r->current_address ?: 'Alamat belum diisi',
            ]);
    }

    private function scopedPartyQuery(): Builder
    {
        return app(AdministrationScope::class)->apply($this->user(), PoliticalParty::query(), 'village_id');
    }

    private function scopedCadreQuery(): Builder
    {
        return app(AdministrationScope::class)->apply($this->user(), PoliticalPartyCadre::query(), 'village_id');
    }

    private function scopedCustomQuery(): Builder
    {
        return app(AdministrationScope::class)->apply($this->user(), CustomaryLeader::query(), 'village_id');
    }

    private function scopedResidentQuery(): Builder
    {
        return app(AdministrationScope::class)->apply($this->user(), Resident::query()->where('life_status', 'ALIVE'), 'village_id');
    }

    private function scopedVillageId(): int
    {
        $user = $this->user();
        if ($user->scope_type === 'village' && $user->scope_id) {
            return (int) $user->scope_id;
        }

        $village = app(AdministrationScope::class)->apply($user, Village::query(), 'id')->first();
        abort_unless($village !== null, 422, 'Cakupan desa tidak ditemukan.');

        return (int) $village->id;
    }

    private function canManage(): bool
    {
        $user = $this->user();

        return ! $user->isCitizen() && (
            $user->activeRoleCode() === 'super_admin'
            || $user->hasPermission('profil_desa.manage')
            || $user->hasPermission('profil_desa.edit')
            || $user->hasPermission('pelayanan_publik.view')
            || $user->role === 'village'
        );
    }

    private function authorizeManage(): void
    {
        abort_unless($this->canManage(), 403);
    }

    private function resetPartyForm(): void
    {
        $this->editingPartyId = null;
        $this->partyName = '';
        $this->partyAbbreviation = '';
        $this->partyRegistrationNumber = '';
        $this->partyChairpersonName = '';
        $this->partySecretariatAddress = '';
        $this->partyStatus = 'ACTIVE';
        $this->partyNotes = '';
    }

    private function resetCadreForm(): void
    {
        $this->editingCadreId = null;
        $this->cadreIsManual = false;
        $this->cadreResidentId = null;
        $this->cadreResidentSearch = '';
        $this->cadreManualName = '';
        $this->cadreManualNik = '';
        $this->cadreManualReason = '';
        $this->cadreRole = 'KADER';
        $this->cadreKtaNumber = '';
        $this->cadreSkDocument = null;
        $this->existingCadreSkName = null;
        $this->existingCadreSkUid = null;
        $this->cadreJoinedAt = '';
        $this->cadreStatus = 'ACTIVE';
        $this->cadreNotes = '';
    }

    private function resetCustomForm(): void
    {
        $this->editingCustomId = null;
        $this->customIsManual = false;
        $this->customResidentId = null;
        $this->customResidentSearch = '';
        $this->customManualName = '';
        $this->customManualNik = '';
        $this->customManualReason = '';
        $this->customInstitution = '';
        $this->customPosition = 'KETUA_ADAT';
        $this->customPositionOther = '';
        $this->customDecreeNumber = '';
        $this->customAppointedAt = '';
        $this->customTermEndAt = '';
        $this->customStatus = 'ACTIVE';
        $this->customNotes = '';
    }

    private function flashSuccess(string $message): void
    {
        $this->notice = $message;
        $this->error = null;
        $this->flash++;
    }

    private function user(): User
    {
        /** @var User $user */
        $user = auth()->user();

        return $user;
    }
}
