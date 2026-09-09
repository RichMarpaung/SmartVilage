<?php

namespace App\Livewire;

use App\Actions\ManagePopulationMonthlyRecap;
use App\Actions\ManageTemporaryResidentVisit;
use App\Models\Institution;
use App\Models\PopulationMonthlyRecap;
use App\Models\PopulationRegisterEvent;
use App\Models\Resident;
use App\Models\TemporaryResidentVisit;
use App\Models\User;
use App\Models\Village;
use App\Support\AdministrationScope;
use App\Support\PopulationAdministrationBookData;
use App\Support\SensitiveData;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Livewire\Component;

class PopulationAdministrationBooks extends Component
{
    public string $tab = 'induk';

    public string $search = '';

    public int $year;

    public int $month;

    public string $status = '';

    public int $page = 1;

    public ?int $villageId = null;

    public string $villageSearch = '';

    public string $selectedVillageLabel = '';

    public ?string $detailUid = null;

    public bool $formOpen = false;

    public ?string $editingUid = null;

    public array $visitForm = [];

    public string $visitorResidentSearch = '';

    public string $selectedVisitorResidentLabel = '';

    public string $visitedResidentSearch = '';

    public string $selectedVisitedResidentLabel = '';

    public bool $departureOpen = false;

    public string $departureDate = '';

    public bool $cancelOpen = false;

    public string $cancellationReason = '';

    public ?string $notice = null;

    public int $flash = 0;

    private const TABS = [
        'induk' => 'Buku Induk Penduduk',
        'mutasi' => 'Buku Mutasi Penduduk Desa',
        'rekap' => 'Buku Rekapitulasi Jumlah Penduduk',
        'sementara' => 'Buku Penduduk Sementara',
        'ktp_kk' => 'Buku KTP dan KK',
    ];

    public function mount(): void
    {
        abort_unless(
            PopulationAdministrationBookData::supportsVillageWideAccess($this->user())
            && $this->user()->hasPermission('administrasi_penduduk.view'),
            403,
        );
        $this->year = (int) now()->format('Y');
        $this->month = (int) now()->format('n');
        if ($this->user()->scope_type === 'village') {
            $village = Village::query()->find($this->user()->scope_id);
            $this->villageId = $village?->id;
            $this->villageSearch = $village?->name ?? '';
            $this->selectedVillageLabel = $this->villageSearch;
        }
        $this->visitForm = $this->defaultVisitForm();
    }

    public function selectTab(string $tab): void
    {
        abort_unless(isset(self::TABS[$tab]), 404);
        $this->tab = $tab;
        $this->resetList();
    }

    public function updatedSearch(): void
    {
        $this->resetList(false);
    }

    public function updatedYear(): void
    {
        $this->resetList();
    }

    public function updatedMonth(): void
    {
        $this->resetList();
    }

    public function updatedStatus(): void
    {
        $this->resetList();
    }

    public function updatedVillageSearch(): void
    {
        if ($this->villageSearch !== $this->selectedVillageLabel) {
            $this->villageId = null;
            $this->selectedVillageLabel = '';
            $this->resetList();
        }
    }

    public function selectVillage(int $id): void
    {
        $village = app(AdministrationScope::class)->apply($this->user(), Village::query(), 'villages.id')->findOrFail($id);
        $this->villageId = $village->id;
        $this->villageSearch = $village->name;
        $this->selectedVillageLabel = $village->name;
        $this->resetList();
    }

    public function previousPage(): void
    {
        $this->page = max(1, $this->page - 1);
    }

    public function nextPage(): void
    {
        $this->page = min($this->tableData()['lastPage'], $this->page + 1);
    }

    public function showDetail(string $uid): void
    {
        $this->findDetail($uid);
        $this->detailUid = $uid;
    }

    public function closeDetail(): void
    {
        $this->detailUid = null;
    }

    public function prepareRecap(ManagePopulationMonthlyRecap $manager): void
    {
        abort_unless($this->villageId, 422);
        $manager->prepare($this->user(), $this->villageId, $this->year, $this->month);
        $this->notice = 'Draft rekap bulanan berhasil disiapkan dari data terverifikasi dan register peristiwa.';
        $this->flash++;
    }

    public function finalizeRecap(ManagePopulationMonthlyRecap $manager): void
    {
        $recap = $this->recap() ?? abort(404);
        $manager->finalize($this->user(), $recap);
        $this->notice = 'Rekap bulanan berhasil difinalisasi.';
        $this->flash++;
    }

    public function openCreate(): void
    {
        abort_unless($this->canManage(), 403);
        $this->editingUid = null;
        $this->visitForm = $this->defaultVisitForm();
        $this->clearResidentSearches();
        $this->formOpen = true;
        $this->resetValidation();
    }

    public function openEdit(string $uid): void
    {
        abort_unless($this->canManage(), 403);
        $visit = PopulationAdministrationBookData::visits($this->user(), $this->villageId, $this->year)->where('uid', $uid)->firstOrFail();
        abort_unless($visit->status === 'ACTIVE', 422);
        $this->editingUid = $uid;
        $this->visitForm = collect($this->defaultVisitForm())->mapWithKeys(fn ($value, $field) => [$field => match ($field) {
            'birth_date', 'arrived_on' => $visit->{$field}?->format('Y-m-d') ?? '',
            default => $visit->{$field} ?? '',
        }])->all();
        if ($visit->resident) {
            $this->selectVisitorResident($visit->resident->id);
        }
        if ($visit->visitedResident) {
            $this->selectVisitedResident($visit->visitedResident->id);
        }
        $this->formOpen = true;
        $this->resetValidation();
    }

    public function closeForm(): void
    {
        $this->formOpen = false;
        $this->editingUid = null;
        $this->clearResidentSearches();
        $this->resetValidation();
    }

    public function selectVisitorResident(int $id): void
    {
        $resident = $this->residentOptionsQuery($this->visitorResidentSearch)->findOrFail($id);
        $this->visitForm['resident_id'] = $resident->id;
        $this->visitForm['full_name'] = $resident->full_name;
        $this->visitForm['gender'] = $resident->gender;
        $this->visitForm['identity_type'] = 'KTP';
        $this->visitForm['identity_number'] = $resident->nik;
        $this->visitForm['birth_place'] = $resident->birth_place;
        $this->visitForm['birth_date'] = $resident->birth_date?->format('Y-m-d') ?? '';
        $this->visitForm['occupation'] = $resident->occupation;
        $this->visitForm['citizenship'] = $resident->citizenship;
        $this->visitorResidentSearch = $resident->full_name;
        $this->selectedVisitorResidentLabel = $resident->full_name;
    }

    public function selectVisitedResident(int $id): void
    {
        $resident = $this->residentOptionsQuery($this->visitedResidentSearch)->findOrFail($id);
        $this->visitForm['visited_resident_id'] = $resident->id;
        $this->visitForm['visited_name'] = $resident->full_name;
        $this->visitForm['visited_address'] = $resident->current_address;
        $this->visitedResidentSearch = $resident->full_name;
        $this->selectedVisitedResidentLabel = $resident->full_name;
    }

    public function saveVisit(ManageTemporaryResidentVisit $manager): void
    {
        $validated = $this->validate($this->visitRules())['visitForm'];
        $payload = collect($validated)->map(fn ($value) => $value === '' ? null : $value)->all();
        $visit = $this->editingUid
            ? PopulationAdministrationBookData::visits($this->user(), $this->villageId, $this->year)->where('uid', $this->editingUid)->firstOrFail()
            : null;
        $visit ? $manager->update($this->user(), $visit, $payload) : $manager->create($this->user(), $payload);
        $this->closeForm();
        $this->notice = $visit ? 'Data kunjungan berhasil diperbarui.' : 'Penduduk sementara berhasil dicatat.';
        $this->flash++;
    }

    public function openDeparture(string $uid): void
    {
        abort_unless($this->canManage(), 403);
        $this->detailUid = $uid;
        $this->findVisit($uid);
        $this->departureDate = now()->format('Y-m-d');
        $this->departureOpen = true;
    }

    public function recordDeparture(ManageTemporaryResidentVisit $manager): void
    {
        $this->validate(['departureDate' => ['required', 'date', 'before_or_equal:today']]);
        $manager->depart($this->user(), $this->findVisit($this->detailUid), $this->departureDate);
        $this->departureOpen = false;
        $this->detailUid = null;
        $this->notice = 'Tanggal kepulangan berhasil dicatat.';
        $this->flash++;
    }

    public function openCancel(string $uid): void
    {
        abort_unless($this->canManage(), 403);
        $this->detailUid = $uid;
        $this->findVisit($uid);
        $this->cancellationReason = '';
        $this->cancelOpen = true;
    }

    public function cancelVisit(ManageTemporaryResidentVisit $manager): void
    {
        $this->validate(['cancellationReason' => ['required', 'string', 'min:5', 'max:1000']]);
        $manager->cancel($this->user(), $this->findVisit($this->detailUid), $this->cancellationReason);
        $this->cancelOpen = false;
        $this->detailUid = null;
        $this->notice = 'Kunjungan dibatalkan tanpa menghapus jejak register.';
        $this->flash++;
    }

    public function render(): View
    {
        $detail = $this->detailUid ? $this->findDetail($this->detailUid) : null;

        return view('livewire.population-administration-books', [
            'tabs' => self::TABS, 'table' => $this->tableData(), 'detail' => $detail, 'detailItems' => $detail ? $this->detailItems($detail) : [],
            'recap' => $this->recap(), 'villageOptions' => $this->villageOptions(), 'requiresVillageSelection' => $this->user()->scope_type !== 'village',
            'visitorResidentOptions' => $this->residentOptions($this->visitorResidentSearch), 'visitedResidentOptions' => $this->residentOptions($this->visitedResidentSearch),
            'institutions' => Institution::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all(),
            'canManage' => $this->canManage(), 'canFinalize' => PopulationAdministrationBookData::supportsVillageWideAccess($this->user()) && $this->user()->hasPermission('administrasi_penduduk.finalize'),
            'printRoute' => $this->printRoute(), 'months' => collect(range(1, 12))->mapWithKeys(fn ($month) => [$month => Carbon::create(2000, $month, 1)->translatedFormat('F')])->all(),
        ]);
    }

    private function tableData(): array
    {
        if ($this->tab === 'rekap') {
            $rows = $this->recap()?->rows ?? collect();

            return ['total' => $rows->count(), 'from' => $rows->isEmpty() ? 0 : 1, 'to' => $rows->count(), 'page' => 1, 'lastPage' => 1, 'rows' => $rows];
        }
        $query = match ($this->tab) {
            'mutasi' => PopulationAdministrationBookData::mutations($this->user(), $this->villageId, $this->year, $this->month, $this->search),
            'sementara' => PopulationAdministrationBookData::visits($this->user(), $this->villageId, $this->year, $this->status, $this->search),
            default => PopulationAdministrationBookData::residents($this->user(), $this->villageId, $this->search),
        };
        $perPage = 12;
        $total = (clone $query)->count();
        $lastPage = max(1, (int) ceil($total / $perPage));
        $this->page = min(max(1, $this->page), $lastPage);

        return ['total' => $total, 'from' => $total ? (($this->page - 1) * $perPage) + 1 : 0, 'to' => min($this->page * $perPage, $total),
            'page' => $this->page, 'lastPage' => $lastPage, 'rows' => $query->offset(($this->page - 1) * $perPage)->limit($perPage)->get()];
    }

    private function findDetail(string $uid): mixed
    {
        return match ($this->tab) {
            'mutasi' => PopulationAdministrationBookData::mutations($this->user(), $this->villageId, $this->year, $this->month)->where('uid', $uid)->firstOrFail(),
            'sementara' => $this->findVisit($uid),
            default => PopulationAdministrationBookData::residents($this->user(), $this->villageId)->where('uid', $uid)->firstOrFail(),
        };
    }

    private function findVisit(?string $uid): TemporaryResidentVisit
    {
        return PopulationAdministrationBookData::visits($this->user(), $this->villageId, $this->year)->where('uid', $uid)->firstOrFail();
    }

    private function recap(): ?PopulationMonthlyRecap
    {
        return $this->villageId ? PopulationAdministrationBookData::recap($this->user(), $this->villageId, $this->year, $this->month) : null;
    }

    private function visitRules(): array
    {
        return [
            'visitForm.village_id' => ['required', 'integer', 'exists:villages,id'], 'visitForm.resident_id' => ['nullable', 'integer', 'exists:residents,id'],
            'visitForm.full_name' => ['required', 'string', 'max:255'], 'visitForm.gender' => ['required', Rule::in(['MALE', 'FEMALE'])],
            'visitForm.identity_type' => ['required', Rule::in(['KTP', 'PASSPORT', 'KITAS', 'KITAP', 'OTHER'])], 'visitForm.identity_number' => ['required', 'string', 'max:64'],
            'visitForm.birth_place' => ['nullable', 'string', 'max:255'], 'visitForm.birth_date' => ['nullable', 'date', 'before_or_equal:today', 'required_without:visitForm.age_years'],
            'visitForm.age_years' => ['nullable', 'integer', 'min:0', 'max:130', 'required_without:visitForm.birth_date'], 'visitForm.occupation' => ['nullable', 'string', 'max:255'],
            'visitForm.citizenship' => ['required', Rule::in(['INDONESIAN_CITIZEN', 'FOREIGN_CITIZEN'])],
            'visitForm.origin_country' => [Rule::requiredIf(fn () => ($this->visitForm['citizenship'] ?? null) === 'FOREIGN_CITIZEN'), 'nullable', 'string', 'max:255'],
            'visitForm.origin_address' => ['required', 'string', 'max:1000'], 'visitForm.visit_purpose' => ['required', Rule::in(['FAMILY', 'WORK', 'GOVERNMENT', 'EDUCATION', 'HEALTH', 'TOURISM', 'OTHER'])],
            'visitForm.visit_purpose_detail' => [Rule::requiredIf(fn () => ($this->visitForm['visit_purpose'] ?? null) === 'OTHER'), 'nullable', 'string', 'max:1000'],
            'visitForm.destination_type' => ['required', Rule::in(['RESIDENT', 'INSTITUTION', 'OTHER'])],
            'visitForm.visited_resident_id' => ['nullable', 'required_if:visitForm.destination_type,RESIDENT', 'integer', 'exists:residents,id'],
            'visitForm.institution_id' => ['nullable', 'required_if:visitForm.destination_type,INSTITUTION', 'integer', 'exists:institutions,id'],
            'visitForm.visited_name' => ['required_unless:visitForm.destination_type,INSTITUTION', 'nullable', 'string', 'max:255'],
            'visitForm.visited_address' => ['required', 'string', 'max:1000'], 'visitForm.arrived_on' => ['required', 'date', 'before_or_equal:today'],
            'visitForm.notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    private function defaultVisitForm(): array
    {
        return ['village_id' => $this->villageId ?: '', 'resident_id' => '', 'full_name' => '', 'gender' => '', 'identity_type' => 'KTP', 'identity_number' => '',
            'birth_place' => '', 'birth_date' => '', 'age_years' => '', 'occupation' => '', 'citizenship' => 'INDONESIAN_CITIZEN', 'origin_country' => '',
            'origin_address' => '', 'visit_purpose' => 'FAMILY', 'visit_purpose_detail' => '', 'destination_type' => 'RESIDENT', 'visited_resident_id' => '',
            'institution_id' => '', 'visited_name' => '', 'visited_address' => '', 'arrived_on' => now()->format('Y-m-d'), 'notes' => ''];
    }

    private function residentOptions(string $search): array
    {
        if (! $this->villageId || mb_strlen(trim($search)) < 2) {
            return [];
        }

        return $this->residentOptionsQuery($search)->limit(20)->get()->map(fn ($resident) => ['value' => $resident->id, 'label' => $resident->full_name, 'description' => SensitiveData::maskIdentifier($resident->nik)])->all();
    }

    private function residentOptionsQuery(string $search): Builder
    {
        $term = '%'.trim($search).'%';

        return app(AdministrationScope::class)->apply($this->user(), Resident::query(), 'residents.village_id')
            ->where('village_id', $this->villageId)->where('verification_status', 'VERIFIED')->where('life_status', 'ALIVE')
            ->where(fn ($query) => $query->where('full_name', 'like', $term)->orWhere('nik', 'like', $term))->orderBy('full_name');
    }

    private function villageOptions(): array
    {
        if ($this->user()->scope_type === 'village' || mb_strlen(trim($this->villageSearch)) < 2) {
            return [];
        }
        $term = '%'.trim($this->villageSearch).'%';

        return app(AdministrationScope::class)->apply($this->user(), Village::query(), 'villages.id')->where(fn ($query) => $query->where('name', 'like', $term)->orWhere('code', 'like', $term))
            ->limit(20)->get()->map(fn ($village) => ['value' => $village->id, 'label' => $village->name, 'description' => $village->code])->all();
    }

    private function printRoute(): ?string
    {
        if (! $this->villageId || ! $this->user()->hasPermission('administrasi_penduduk.export') || ($this->tab === 'rekap' && ! $this->recap())) {
            return null;
        }

        return route('population-administration-books.print', ['book' => $this->tab, 'village_id' => $this->villageId, 'year' => $this->year, 'month' => $this->month, 'search' => $this->search, 'status' => $this->status]);
    }

    private function detailItems(mixed $detail): array
    {
        if ($detail instanceof TemporaryResidentVisit) {
            return [
                'Nomor Urut' => $detail->sequence,
                'Nama Lengkap' => $detail->full_name,
                'Jenis Kelamin' => $detail->gender === 'MALE' ? 'Laki-laki' : 'Perempuan',
                'Identitas' => $detail->identity_type.' · '.SensitiveData::maskIdentifier($detail->identity_number),
                'Tempat/Tanggal Lahir' => trim(($detail->birth_place ?: '-').', '.($detail->birth_date?->format('d/m/Y') ?: ($detail->age_years !== null ? $detail->age_years.' tahun' : '-'))),
                'Pekerjaan' => $detail->occupation,
                'Kewarganegaraan' => $detail->citizenship === 'FOREIGN_CITIZEN' ? 'WNA · '.($detail->origin_country ?: 'Negara belum dicatat') : 'WNI',
                'Datang Dari' => $detail->origin_address,
                'Maksud dan Tujuan' => trim(str($detail->visit_purpose)->headline().' '.$detail->visit_purpose_detail),
                'Nama yang Dikunjungi' => $detail->visited_name,
                'Alamat yang Dikunjungi' => $detail->visited_address,
                'Tanggal Datang' => $detail->arrived_on?->format('d/m/Y'),
                'Tanggal Pergi' => $detail->departed_on?->format('d/m/Y'),
                'Status' => ['ACTIVE' => 'Masih berkunjung', 'DEPARTED' => 'Sudah pergi', 'CANCELLED' => 'Dibatalkan'][$detail->status] ?? $detail->status,
                'Keterangan' => $detail->status === 'CANCELLED' ? $detail->cancellation_reason : $detail->notes,
            ];
        }

        if ($detail instanceof PopulationRegisterEvent) {
            return [
                'Nomor Urut' => $detail->mutation_sequence,
                'Nama Lengkap/Panggilan' => trim($detail->full_name.' / '.$detail->nickname, ' /'),
                'Tempat/Tanggal Lahir' => trim(($detail->birth_place ?: '-').', '.($detail->birth_date?->format('d/m/Y') ?: '-')),
                'Jenis Kelamin' => $detail->gender === 'MALE' ? 'Laki-laki' : 'Perempuan',
                'Kewarganegaraan' => $detail->citizenship === 'FOREIGN_CITIZEN' ? 'WNA' : 'WNI',
                'Jenis Mutasi' => ['ARRIVAL' => 'Datang', 'DEPARTURE' => 'Pindah', 'DEATH' => 'Meninggal'][$detail->event_type] ?? $detail->event_type,
                'Tanggal Mutasi' => $detail->event_date?->format('d/m/Y'),
                'Datang Dari' => $detail->origin_address,
                'Pindah Ke' => $detail->destination_address,
                'Tempat Meninggal' => $detail->death_place,
                'Keterangan' => $detail->notes,
                'Rekonsiliasi Data Induk' => $detail->source?->reconciliation?->status === 'RECONCILED' ? 'Sudah direkonsiliasi' : 'Belum direkonsiliasi',
            ];
        }

        $ktp = $detail->activeKtpDocument;

        return [
            'Nama Lengkap/Panggilan' => trim($detail->full_name.' / '.$detail->nickname, ' /'),
            'NIK' => SensitiveData::maskIdentifier($detail->nik),
            'Nomor KK' => SensitiveData::maskIdentifier($detail->family_card_number),
            'Jenis Kelamin' => $detail->gender === 'MALE' ? 'Laki-laki' : 'Perempuan',
            'Status Perkawinan' => str($detail->marital_status)->headline(),
            'Tempat/Tanggal Lahir' => trim(($detail->birth_place ?: '-').', '.($detail->birth_date?->format('d/m/Y') ?: '-')),
            'Agama' => str($detail->religion)->headline(),
            'Pendidikan Terakhir' => str($detail->education)->headline(),
            'Pekerjaan' => $detail->occupation,
            'Kemampuan Membaca Huruf' => ['LATIN' => 'L — Latin', 'REGIONAL' => 'D — Daerah', 'ARABIC' => 'A — Arab', 'ARABIC_LATIN' => 'AL — Arab dan Latin', 'ARABIC_REGIONAL' => 'AD — Arab dan Daerah', 'ARABIC_LATIN_REGIONAL' => 'ALD — Arab, Latin, dan Daerah'][$detail->literacy_code] ?? null,
            'Kewarganegaraan' => $detail->citizenship === 'FOREIGN_CITIZEN' ? 'WNA' : 'WNI',
            'Alamat Lengkap' => $detail->current_address,
            'Kedudukan dalam Keluarga' => str($detail->family_relationship)->replace('_', ' ')->headline(),
            'Golongan Darah' => $detail->blood_type,
            'Tempat/Tanggal KTP' => trim(($ktp?->issuedRegency?->name ?: $ktp?->issued_place_manual ?: '-').', '.($ktp?->issued_on?->format('d/m/Y') ?: '-')),
            'Nama Ayah' => $detail->father_name,
            'Nama Ibu' => $detail->mother_name,
            'Mulai Tinggal di Desa' => $detail->residing_since?->format('d/m/Y'),
            'Keterangan' => $detail->notes,
        ];
    }

    private function canManage(): bool
    {
        return PopulationAdministrationBookData::supportsVillageWideAccess($this->user())
            && $this->user()->hasPermission('administrasi_penduduk.manage');
    }

    private function resetList(bool $closeDetail = true): void
    {
        $this->page = 1;
        if ($closeDetail) {
            $this->detailUid = null;
        }
    }

    private function clearResidentSearches(): void
    {
        $this->visitorResidentSearch = $this->selectedVisitorResidentLabel = $this->visitedResidentSearch = $this->selectedVisitedResidentLabel = '';
    }

    private function user(): User
    {
        return auth()->user() ?? abort(401);
    }
}
