<?php

namespace App\Livewire;

use App\Models\BirthRegistration;
use App\Models\CommunityUnit;
use App\Models\DeathRegistration;
use App\Models\DigitalArchive;
use App\Models\District;
use App\Models\FamilyCard;
use App\Models\Hamlet;
use App\Models\HealthProgram;
use App\Models\IncomingLetter;
use App\Models\Institution;
use App\Models\LetterDisposition;
use App\Models\MovementRegistration;
use App\Models\NeighborhoodUnit;
use App\Models\OutgoingLetter;
use App\Models\Permission;
use App\Models\PopulationChangeRequest;
use App\Models\Position;
use App\Models\Province;
use App\Models\Regency;
use App\Models\Resident;
use App\Models\Role;
use App\Models\SpecialPopulationRecord;
use App\Models\SystemReference;
use App\Models\User;
use App\Models\UserActivityLog;
use App\Models\Village;
use App\Support\ProdeskelSections;
use App\Models\VillageAnnouncement;
use App\Models\VillageRevenueBill;
use App\Models\VillageRevenuePayment;
use App\Support\AgendaScope;
use App\Support\ApplicationBranding;
use App\Livewire\Concerns\ManagesCitizenAccountSettings;
use App\Support\PopulationAdministrationBookData;
use App\Support\PopulationData;
use App\Support\SettingsNavigation;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

class Dashboard extends Component
{
    use ManagesCitizenAccountSettings;

    public string $role = 'citizen';

    public string $userName = 'Pengguna';

    public ?string $scopeLabel = null;

    public string $activePage = 'dashboard';

    public bool $embedded = false;

    public string $masterSearch = '';

    public int $masterPage = 1;

    public bool $masterFormOpen = false;

    public ?string $masterEditingUid = null;

    public array $masterForm = [];

    public ?string $masterNotice = null;

    public ?string $masterError = null;

    public int $flash = 0;

    public bool $dashboardAgendasOpen = false;

    #[Locked]
    public ?string $dashboardAgendaUid = null;

    public int $dashboardAgendaPage = 1;

    public function showUpcomingAgendas(): void
    {
        $this->dashboardAgendaQuery();
        $this->dashboardAgendaUid = null;
        $this->dashboardAgendaPage = 1;
        $this->dashboardAgendasOpen = true;
    }

    public function showDashboardAgenda(string $uid): void
    {
        $agenda = $this->dashboardAgendaQuery()->where('uid', $uid)->firstOrFail();
        $this->dashboardAgendaUid = $agenda->uid;
        $this->dashboardAgendasOpen = true;
    }

    public function closeDashboardAgendas(): void
    {
        $this->dashboardAgendasOpen = false;
        $this->dashboardAgendaUid = null;
    }

    private function canReadDashboardAgendas(): bool
    {
        $user = $this->currentUser();

        return $this->role === 'village' && $user?->is_active
            && ($user->hasPermission('agenda_desa.view') || in_array($user->activeRoleCode(), ['ketua_rw', 'ketua_rt'], true))
            && app(AgendaScope::class)->villageFor($user) !== null;
    }

    private function dashboardAgendaQuery(): Builder
    {
        abort_unless($this->canReadDashboardAgendas(), 403);

        return app(AgendaScope::class)->visible($this->currentUser())
            ->with(['responsibleUser', 'village', 'district', 'regency'])->where('status', '!=', 'DRAFT');
    }

    public function mount(?string $initialPage = null, bool $embedded = false): void
    {
        if (! session()->has('smart_village_role')) {
            $this->redirectRoute('home');

            return;
        }

        $this->embedded = $embedded;
        if ($initialPage !== null && $initialPage !== '') {
            $this->activePage = $initialPage;
        } elseif (($queryPage = request()->query('page')) && is_string($queryPage)) {
            $this->activePage = $queryPage;
        }

        $this->role = session('smart_village_role', 'citizen');
        $this->userName = $this->resolveUserName();
        $this->scopeLabel = $embedded ? null : $this->resolveScopeLabel();

        if ($this->role === 'citizen' && $this->activePage === 'citizen_status') {
            $this->activePage = 'citizen_services';
        }

        if (! $embedded && ! in_array($this->activePage, $this->allowedPages(), true)) {
            $this->activePage = 'dashboard';
        }

        if ($this->role === 'citizen') {
            $this->initAccountSettings();
        }
    }

    public function isStandaloneModulePage(string $page): bool
    {
        if ($page === 'dashboard') {
            return false;
        }

        if (str_starts_with($page, 'master_') && ! in_array($page, ['master_revenue_types', 'master_gis'], true)) {
            return false;
        }

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function resolveShellData(string $requestedPage = 'dashboard', bool $strictPage = false): array
    {
        $this->role = session('smart_village_role', 'citizen');
        $this->userName = $this->resolveUserName();
        $this->scopeLabel = $this->resolveScopeLabel();

        $page = $requestedPage !== '' ? $requestedPage : 'dashboard';

        if ($page === 'master') {
            $page = $this->masterMenu()[0]['key'] ?? 'dashboard';
        }

        if ($page === 'complaints') {
            $page = 'complaint_list';
        }

        if ($page === 'public_service') {
            $page = 'public_service_dashboard';
        }

        if ($page === 'citizen_complaints') {
            $page = 'citizen_complaints_mine';
        }

        if ($page === 'health') {
            $page = $this->canViewHealth() ? 'health_overview' : ($this->hasPermission('stunting.view') ? 'health_stunting' : 'health');
        }

        if ($this->role === 'citizen' && $page === 'citizen_status') {
            $page = 'citizen_services';
        }

        // Gunakan non-dashboard untuk mengecek allowedPages tanpa memicu query statistik dashboard
        $this->activePage = $page === 'dashboard' ? '__shell_init__' : $page;
        $this->resolvedConfig = null;
        $this->resolvedAllowedPages = null;

        $allowed = $this->allowedPages();

        if (! in_array($page, $allowed, true)) {
            if ($strictPage) {
                abort(404);
            }
            $page = 'dashboard';
        }

        $this->activePage = $page;

        return [
            'activePage' => $this->activePage,
            'role' => $this->role,
            'userName' => $this->userName,
            'scopeLabel' => $this->scopeLabel,
            'config' => $this->config,
            'appLogo' => $this->currentUser() ? app(ApplicationBranding::class)->for($this->currentUser()) : null,
            'pageTitle' => $this->pageTitle(),
            'accountRoleLabel' => $this->accountRoleLabel(),
            'availablePages' => $allowed,
            'isStandaloneModule' => $this->isStandaloneModulePage($this->activePage),
        ];
    }

    /**
     * Label wilayah cakupan pengguna yang sedang login (mis. "Kabupaten Bandung",
     * "Kecamatan Cicalengka", "Desa Sukamaju"). Super Admin memakai cakupan nasional;
     * pengguna tanpa cakupan wilayah mengembalikan null (tidak ditampilkan).
     */
    private function resolveScopeLabel(): ?string
    {
        $user = $this->currentUser();

        if ($user && $user->scope_type && $user->scope_id) {
            if ($user->scope_type === 'community_unit') {
                $unit = CommunityUnit::query()->with('hamlet')->find($user->scope_id);

                return $unit ? 'RW '.$unit->number.($unit->hamlet ? ' · '.$unit->hamlet->name : '') : null;
            }

            if ($user->scope_type === 'neighborhood_unit') {
                $unit = NeighborhoodUnit::query()->with(['communityUnit', 'hamlet'])->find($user->scope_id);

                return $unit ? 'RT '.$unit->rt.' / RW '.($unit->communityUnit?->number ?? $unit->rw).($unit->hamlet ? ' · '.$unit->hamlet->name : '') : null;
            }

            $scopes = [
                'province' => [Province::class, 'Provinsi'],
                'regency' => [Regency::class, 'Kabupaten'],
                'district' => [District::class, 'Kecamatan'],
                'village' => [Village::class, 'Desa'],
            ];

            if (isset($scopes[$user->scope_type])) {
                [$model, $prefix] = $scopes[$user->scope_type];
                $name = $model::query()->whereKey($user->scope_id)->value('name');

                return $name ? $prefix.' '.$name : null;
            }
        }

        return $this->role === 'super-admin' ? 'Cakupan Nasional' : null;
    }

    private ?array $resolvedConfig = null;

    private ?array $resolvedAllowedPages = null;

    private ?User $resolvedUser = null;

    public function getConfigProperty(): array
    {
        if ($this->resolvedConfig !== null) {
            return $this->resolvedConfig;
        }

        return $this->resolvedConfig = $this->roleConfig($this->role);
    }

    public function showPage(string $page): void
    {
        if ($page === 'master') {
            $page = $this->masterMenu()[0]['key'] ?? 'dashboard';
        }

        if ($page === 'complaints') {
            $page = 'complaint_list';
        }

        if ($page === 'public_service') {
            $page = 'public_service_dashboard';
        }

        if ($page === 'citizen_complaints') {
            $page = 'citizen_complaints_mine';
        }

        if ($page === 'health') {
            $page = $this->canViewHealth() ? 'health_overview' : ($this->hasPermission('stunting.view') ? 'health_stunting' : 'health');
        }

        if ($this->role === 'citizen' && $page === 'citizen_status') {
            $page = 'citizen_services';
        }

        $previousPage = $this->activePage;
        $this->activePage = $page;
        $this->resolvedConfig = null;
        $this->resolvedAllowedPages = null;

        if (! in_array($page, $this->allowedPages(), true)) {
            $this->activePage = $previousPage;
            $this->resolvedConfig = null;
            $this->resolvedAllowedPages = null;
            abort(404);
        }

        $this->closeDashboardAgendas();
        $this->resetMasterState();

        if ($this->embedded) {
            $this->redirect(\App\Support\PortalPages::url($page), navigate: true);
        }
    }

    public function updatedMasterSearch(): void
    {
        $this->masterPage = 1;
    }

    public function nextMasterPage(): void
    {
        $table = $this->masterTableData($this->activeMasterKey());

        if ($this->masterPage < $table['lastPage']) {
            $this->masterPage++;
        }
    }

    public function previousMasterPage(): void
    {
        if ($this->masterPage > 1) {
            $this->masterPage--;
        }
    }

    public function openCreateMaster(): void
    {
        $this->authorizeMasterPermission('master_data.create');

        $definition = $this->masterDefinitions()[$this->activeMasterKey()];

        $this->masterEditingUid = null;
        $this->masterForm = collect($definition['fields'])
            ->mapWithKeys(fn (array $field) => [$field['name'] => $field['type'] === 'checkbox' ? true : ''])
            ->all();
        $this->masterFormOpen = true;
        $this->masterNotice = null;
        $this->masterError = null;
        $this->resetValidation();
    }

    public function openEditMaster(string $uid): void
    {
        $this->authorizeMasterPermission('master_data.update');

        $definition = $this->masterDefinitions()[$this->activeMasterKey()];
        $record = $definition['model']::query()->where('uid', $uid)->firstOrFail();

        $this->masterEditingUid = $uid;
        $this->masterForm = collect($definition['fields'])
            ->mapWithKeys(fn (array $field) => [$field['name'] => $record->{$field['name']}])
            ->all();
        $this->masterFormOpen = true;
        $this->masterNotice = null;
        $this->masterError = null;
        $this->resetValidation();
    }

    public function closeMasterForm(): void
    {
        $this->masterFormOpen = false;
        $this->masterEditingUid = null;
        $this->masterForm = [];
        $this->resetValidation();
    }

    public function saveMaster(): void
    {
        $key = $this->activeMasterKey();
        $definition = $this->masterDefinitions()[$key];

        $editingRecord = $this->editingMasterRecord($definition);
        $this->authorizeMasterPermission($editingRecord ? 'master_data.update' : 'master_data.create');
        $attributes = collect($definition['fields'])
            ->mapWithKeys(fn (array $field) => ['masterForm.'.$field['name'] => $field['label']])
            ->all();
        $validated = $this->validate($this->rulesFor($key, $editingRecord?->getKey()), [], $attributes)['masterForm'];
        $payload = $this->normalizePayload($definition, $validated);

        if ($editingRecord) {
            $editingRecord->update($payload);
        } else {
            $definition['model']::query()->create($payload);
        }

        $this->masterNotice = $editingRecord ? 'Data berhasil diperbarui.' : 'Data berhasil ditambahkan.';
        $this->masterError = null;
        $this->flash++;
        $this->closeMasterForm();
    }

    public function deleteMaster(string $uid): void
    {
        $this->authorizeMasterPermission('master_data.delete');

        $definition = $this->masterDefinitions()[$this->activeMasterKey()];

        try {
            $definition['model']::query()->where('uid', $uid)->firstOrFail()->delete();
            $this->masterNotice = 'Data berhasil dihapus.';
            $this->masterError = null;
        } catch (QueryException) {
            $this->masterError = 'Data ini sedang digunakan dan tidak bisa dihapus.';
            $this->masterNotice = null;
        }

        $this->flash++;
    }

    public function render(): View
    {
        $activeMasterKey = $this->activeMasterKey();
        $isRevenueTypeMaster = $this->activePage === 'master_revenue_types';
        $isMasterPage = str_starts_with($this->activePage, 'master_')
            && ! $isRevenueTypeMaster
            && $this->activePage !== 'master_gis'
            && $this->canViewMasterData();
        $villageData = $this->role === 'village' && in_array($this->activePage, ['dashboard', 'village_profile'], true)
            ? $this->villageData()
            : null;

        return view('livewire.dashboard', [
            'embedded' => $this->embedded,
            'isStandaloneModule' => $this->isStandaloneModulePage($this->activePage),
            'activePage' => $this->activePage,
            'role' => $this->role,
            'userName' => $this->userName,
            'scopeLabel' => $this->scopeLabel,
            'config' => $this->config,
            'appLogo' => (! $this->embedded && $this->currentUser()) ? app(ApplicationBranding::class)->for($this->currentUser()) : null,
            'citizenHome' => $this->role === 'citizen' && $this->activePage === 'dashboard' ? $this->citizenHomeData() : null,
            'pageTitle' => $this->embedded ? '' : $this->pageTitle(),
            'accountRoleLabel' => $this->embedded ? '' : $this->accountRoleLabel(),
            'villageData' => $villageData,
            'availablePages' => $this->allowedPages(),
            'canReadDashboardAgendas' => $this->canReadDashboardAgendas(),
            'dashboardAgendaDetail' => $this->dashboardAgendasOpen && $this->dashboardAgendaUid
                ? $this->dashboardAgendaQuery()->where('uid', $this->dashboardAgendaUid)->firstOrFail() : null,
            'dashboardAgendaList' => $this->dashboardAgendasOpen && ! $this->dashboardAgendaUid
                ? $this->dashboardAgendaQuery()->where('status', 'SCHEDULED')->where('starts_at', '>=', now())
                    ->orderBy('starts_at')->paginate(10, ['*'], 'dashboardAgendaPage', max(1, $this->dashboardAgendaPage)) : null,
            'masterData' => $isMasterPage ? $this->masterDataItems() : [],
            'activeMasterKey' => $activeMasterKey,
            'masterDefinition' => $isMasterPage ? $this->masterDefinitions()[$activeMasterKey] : [],
            'masterTable' => $isMasterPage ? $this->masterTableData($activeMasterKey) : [],
            'masterFormOptions' => $isMasterPage ? $this->masterFormOptions($activeMasterKey) : [],
            'canCreateMaster' => $this->hasPermission('master_data.create'),
            'canUpdateMaster' => $this->hasPermission('master_data.update'),
            'canDeleteMaster' => $this->hasPermission('master_data.delete'),
            'headerNotifications' => (! $this->embedded && $this->role !== 'citizen') ? $this->headerNotifications() : [],
        ]);
    }

    private function resetMasterState(): void
    {
        $this->masterSearch = '';
        $this->masterPage = 1;
        $this->masterFormOpen = false;
        $this->masterEditingUid = null;
        $this->masterForm = [];
        $this->masterNotice = null;
        $this->masterError = null;
        $this->resetValidation();
    }

    private function pageTitle(): string
    {
        if ($this->activePage === 'settings_overview' || in_array($this->activePage, array_column(SettingsNavigation::items($this->currentUser()), 'key'), true)) {
            return 'Pengaturan';
        }
        if ($this->activePage === 'mapping' || str_starts_with($this->activePage, 'map_') || $this->activePage === 'gis_desa') {
            return 'Pemetaan & GIS';
        }
        if ($this->activePage === 'citizen_registrations') {
            return 'Registrasi Masyarakat';
        }
        if (in_array($this->activePage, ['administration_profile', 'village_profile'], true)) {
            return 'Profil Desa';
        }
        if ($this->activePage === 'administration_prodeskel') {
            return 'Input Data Prodeskel';
        }
        if ($this->activePage === 'health' || str_starts_with($this->activePage, 'health_')) {
            return match ($this->activePage) {
                'health_programs' => 'Kegiatan & Layanan Kesehatan',
                'health_puskesmas' => 'Kegiatan & Layanan Kesehatan',
                'health_diseases' => 'Penyakit & Pengukuran Warga',
                'health_measurements' => 'Penyakit & Pengukuran Warga',
                'health_stunting' => 'Pemantauan Stunting',
                default => 'Ringkasan Kesehatan',
            };
        }
        if (str_starts_with($this->activePage, 'stunting_')) {
            return 'Stunting';
        }
        if (in_array($this->activePage, ['complaints', 'citizen_complaints'], true) || str_starts_with($this->activePage, 'complaint_') || str_starts_with($this->activePage, 'citizen_complaints_')) {
            return 'Pengaduan Masyarakat';
        }
        if ($this->role !== 'citizen') {
            if (($prodeskel = ProdeskelSections::find($this->activePage)) !== null) {
                return $prodeskel['label'];
            }
            if (str_starts_with($this->activePage, 'agriculture_')) {
                return 'Pertanian';
            }
            if (str_starts_with($this->activePage, 'fishery_')) {
                return 'Perikanan';
            }
            if (str_starts_with($this->activePage, 'umkm_')) {
                return 'UMKM';
            }
            if (str_starts_with($this->activePage, 'tourism_')) {
                return 'Pariwisata Desa';
            }
            if ($this->activePage === 'bansos' || str_starts_with($this->activePage, 'bansos_')) {
                return 'Bantuan Sosial';
            }
            if ($this->activePage === 'ats' || str_starts_with($this->activePage, 'ats_')) {
                return 'Anak Tidak Sekolah';
            }
            if ($this->activePage === 'pertanahan_desa') {
                return 'Pertanahan Desa';
            }
            if ($this->activePage === 'jdih') {
                return 'JDIH Desa';
            }
            if ($this->activePage === 'village_books' || in_array($this->activePage, [
                'administration_regulations',
                'administration_head_decisions',
                'administration_general_books',
                'administration_village_lands',
                'population_administration_books',
                'finance_cash_book',
                'finance_inventory',
                'finance_village_land',
                'finance_extra_books',
                'development_books',
                'bpd_books',
                'service_register_books',
                'additional_ntcr_book',
            ], true)) {
                return 'Buku Desa';
            }

            return str_starts_with($this->activePage, 'master_') ? 'Master Data' : (str_starts_with($this->activePage, 'user_') ? 'Manajemen Pengguna' : (str_starts_with($this->activePage, 'population_') ? 'Kependudukan' : (str_starts_with($this->activePage, 'public_service_') ? 'Pelayanan Publik' : (in_array($this->activePage, ['administration_incoming', 'administration_outgoing', 'administration_archives', 'administration_agendas', 'administration_announcements'], true) ? 'Persuratan & Kearsipan' : (str_starts_with($this->activePage, 'administration_') ? 'Administrasi Desa' : (str_starts_with($this->activePage, 'finance_') ? 'Keuangan Desa' : (str_starts_with($this->activePage, 'bumdes_') ? 'BUM Desa' : 'Dashboard')))))));
        }

        if ($this->role === 'citizen' && in_array($this->activePage, ['citizen_services', 'citizen_status', 'citizen_apply'], true)) {
            return 'Pelayanan Publik';
        }

        if ($this->role === 'citizen' && $this->activePage === 'citizen_health') {
            return 'Kesehatan & Imunisasi';
        }

        if ($this->role === 'citizen' && in_array($this->activePage, ['citizen_bansos', 'citizen_social_assistance'], true)) {
            return 'Bantuan Sosial';
        }

        if ($this->role === 'citizen' && $this->activePage === 'citizen_land_parcels') {
            return 'Pertanahan Desa';
        }

        $activeMenu = collect($this->config['menus'])
            ->flatMap(fn (array $menu) => collect([$menu])->merge($menu['children'] ?? []))
            ->firstWhere('key', $this->activePage);

        return $activeMenu['label'] ?? 'Beranda';
    }

    private function accountRoleLabel(): string
    {
        $user = $this->currentUser();
        $roleCode = session('smart_village_role_code');

        if ($user instanceof User) {
            if ($user->relationLoaded('roles')) {
                $role = $roleCode
                    ? $user->roles->firstWhere('code', $roleCode)
                    : $user->roles->first();

                if ($role?->name) {
                    return $role->name;
                }
            }

            $roleName = $user->roles()
                ->when($roleCode, fn (Builder $query) => $query->where('code', $roleCode))
                ->value('name');

            if ($roleName) {
                return $roleName;
            }
        }

        return $this->config['label'];
    }

    private function activeMasterKey(): string
    {
        return str_starts_with($this->activePage, 'master_') ? $this->activePage : 'master_provinces';
    }

    private function editingMasterRecord(array $definition): ?Model
    {
        if (! $this->masterEditingUid) {
            return null;
        }

        return $definition['model']::query()
            ->where('uid', $this->masterEditingUid)
            ->firstOrFail();
    }

    private function allowedPages(): array
    {
        if ($this->resolvedAllowedPages !== null) {
            return $this->resolvedAllowedPages;
        }

        $pages = collect($this->config['menus'])
            ->flatMap(fn (array $menu) => collect([$menu])
                ->merge($menu['children'] ?? [])
                ->pluck('key'))
            ->push('dashboard')
            ->unique();

        if ($this->canViewPublicServices()) {
            $pages->push(
                'public_service', 'public_service_dashboard', 'public_service_applications', 'public_service_scan', 'population_inbox',
                'public_service_births', 'public_service_deaths', 'public_service_movements',
                'public_service_sktm', 'public_service_domicile', 'public_service_ktp_request',
                'public_service_kk_request', 'public_service_business', 'public_service_heir', 'public_service_marriage_intro'
            );
            foreach (\App\Support\PublicServiceCatalog::all() as $catalogItem) {
                $pages->push($catalogItem['page']);
            }

            // URL versi lama tetap dapat dibuka tanpa menampilkan kembali menu duplikat.
            $pages->push('public_service_documents');
            if ($this->hasPermission('pelayanan_publik.verify')) {
                $pages->push('public_service_verification');
            }
            if ($this->hasPermission('pelayanan_publik.approve')) {
                $pages->push('public_service_approval');
            }
        }

        if ($this->canViewPopulation()) {
            // Kompatibilitas tautan lama sebelum permohonan dikonsolidasikan.
            $pages->push('population_births', 'population_deaths', 'population_movements');
        }

        if ($this->role === 'village') {
            $pages->push('village_profile');
        }

        if ($this->role === 'citizen') {
            $pages->push(
                'citizen_services', 'citizen_status', 'citizen_apply',
                'citizen_health',
                'citizen_bansos', 'citizen_social_assistance',
                'citizen_births', 'citizen_deaths', 'citizen_movements',
                'citizen_sktm', 'citizen_domicile', 'citizen_ktp_request',
                'citizen_kk_request', 'citizen_business', 'citizen_heir',
                'citizen_marriage_intro', 'population_documents', 'citizen_land_parcels'
            );
            foreach (\App\Support\PublicServiceCatalog::all() as $catalogItem) {
                $pages->push($catalogItem['citizen_page']);
            }
        }

        if ($this->canViewAdministration()) {
            // Alias tautan lama setelah konsolidasi menu Administrasi Desa.
            $pages->push('administration_organization', 'administration_officials', 'administration_area_maps');
        }

        if ($this->hasPermission('pengaduan.view')) {
            $pages->push('complaints', 'complaint_list', 'complaint_dashboard', 'complaint_reports', 'citizen_complaints', 'citizen_complaints_mine', 'citizen_complaints_new');
        }

        if ($this->canViewPopulation()) {
            $pages->push('ats', 'ats_dashboard', 'ats_records', 'ats_schooling', 'ats_followups');
        }

        if ($this->canViewHealth()) {
            $pages->push('health', 'health_overview', 'health_programs', 'health_diseases', 'health_puskesmas', 'health_measurements');
        }

        if ($this->hasPermission('stunting.view')) {
            $pages->push('health_stunting');
            foreach (StuntingWorkspace::SECTIONS as $sectionKey => $definition) {
                if ($this->hasPermission('stunting.'.$definition[1])) {
                    $pages->push('stunting_'.$sectionKey);
                }
            }
        }

        if ($this->hasPermission('bansos.view')) {
            $pages->push('bansos', 'bansos_programs', 'bansos_recipients', 'bansos_verification', 'bansos_distributions', 'bansos_reports');
        }

        $accessibleBooks = array_keys(VillageBooksWorkspace::catalogFor($this->currentUser()));
        if ($accessibleBooks !== []) {
            $pages->push('village_books', ...$accessibleBooks);
        }

        if ($this->hasPermission('tanah_di_desa.view') || $this->hasPermission('tanah_kas_desa.view')) {
            $pages->push('pertanahan_desa');
        }
        if ($this->hasPermission('jdih.view')) {
            $pages->push('jdih');
        }

        $mappingTabs = array_keys(MappingWorkspace::tabsFor($this->currentUser()));
        if ($mappingTabs !== []) {
            $pages->push('mapping', 'gis_desa', ...$mappingTabs);
        }
        if ($this->hasPermission('gis_penduduk.view')) {
            $pages->push('population_gis');
        }
        if ($this->hasPermission('profil_desa.view')) {
            $pages->push('administration_prodeskel', ...ProdeskelSections::keys());
        }
        if ($this->hasPermission('lembaga_desa.view')) {
            $pages->push('administration_organizations');
        }

        if ($this->canViewMasterData() || $this->hasPermission('gis_wilayah.view')) {
            $pages->push('master_gis');
        }

        return $this->resolvedAllowedPages = $pages->all();
    }

    private function masterMenu(): array
    {
        if ($this->currentUser()?->activeRoleCode() !== 'super_admin') {
            return [];
        }

        $items = $this->canViewMasterData() ? [
            ['key' => 'master_provinces', 'label' => 'Data Provinsi', 'icon' => 'map'],
            ['key' => 'master_regencies', 'label' => 'Data Kabupaten', 'icon' => 'building'],
            ['key' => 'master_districts', 'label' => 'Data Kecamatan', 'icon' => 'landmark'],
            ['key' => 'master_villages', 'label' => 'Data Desa', 'icon' => 'home'],
            ['key' => 'master_positions', 'label' => 'Jabatan', 'icon' => 'shield'],
            ['key' => 'master_institutions', 'label' => 'Instansi', 'icon' => 'building'],
        ] : [];

        if ($this->hasPermission('pajak_retribusi.view') && ! ($this->hasPermission('pajak_retribusi.configure') || $this->hasPermission('pajak_retribusi.approve_finance_mapping'))) {
            $items[] = ['key' => 'master_revenue_types', 'label' => 'Jenis Pungutan', 'icon' => 'chart'];
        }

        return $items;
    }

    private function populationMenu(): ?array
    {
        $children = [];

        if ($this->hasPermission('population.view')) {
            $children = [
                ['key' => 'population_inbox', 'label' => 'Inbox Verifikasi', 'icon' => 'bell'],
                ['key' => 'population_residents', 'label' => 'Data Penduduk', 'icon' => 'users'],
                ['key' => 'population_family_cards', 'label' => 'Kartu Keluarga', 'icon' => 'file'],
                ['key' => 'population_documents', 'label' => 'Dokumen Penduduk', 'icon' => 'file-plus'],
            ];
        }

        // Permohonan surat memiliki satu pintu utama di Pelayanan Publik. Alias
        // Kependudukan tetap tersedia bagi role lama yang belum memiliki akses modul itu.
        if ($this->hasPermission('population.view') && ! $this->canViewPublicServices()) {
            $children = array_merge($children, [
                ['key' => 'population_births', 'label' => 'Pengajuan Surat Kelahiran', 'icon' => 'spark'],
                ['key' => 'population_deaths', 'label' => 'Pengajuan Surat Kematian', 'icon' => 'file'],
                ['key' => 'population_movements', 'label' => 'Pindah Datang/Keluar', 'icon' => 'arrow-right'],
            ]);
        }

        if ($this->hasPermission('population.view')) {
            $children = array_merge($children, [
                ['key' => 'population_special', 'label' => 'Data Khusus', 'icon' => 'shield'],
                ['key' => 'population_voters', 'label' => 'Data Pemilih', 'icon' => 'users'],
                ['key' => 'population_statistics', 'label' => 'Statistik Kependudukan', 'icon' => 'chart'],
            ]);
        }

        if ($this->hasPermission('population.approve')) {
            $children[] = ['key' => 'population_reconciliations', 'label' => 'Rekonsiliasi Dukcapil', 'icon' => 'check'];
        }

        if ($this->hasPermission('laporan.view')) {
            $children[] = ['key' => 'population_reports', 'label' => 'Laporan Kependudukan', 'icon' => 'file'];
        }

        if ($children === []) {
            return null;
        }

        return [
            'key' => 'population',
            'label' => 'Kependudukan',
            'icon' => 'family',
            'children' => $children,
        ];
    }

    private function settingsMenus(): array
    {
        $items = SettingsNavigation::items($this->currentUser());

        return $items ? [['key' => 'settings', 'label' => 'Pengaturan', 'icon' => 'settings', 'children' => [
            ['key' => 'settings_overview', 'label' => 'Semua Pengaturan', 'icon' => 'settings'], ...$items,
        ]]] : [];
    }

    private function publicServiceMenu(): array
    {
        return [
            'key' => 'public_service',
            'label' => 'Pelayanan Publik',
            'icon' => 'file-plus',
        ];
    }

    private function socialAssistanceMenu(): array
    {
        return [
            'key' => 'bansos',
            'label' => 'Bantuan Sosial',
            'icon' => 'spark',
            'section' => 'Masyarakat',
        ];
    }

    private function complaintMenu(): array
    {
        return [
            'key' => 'complaints',
            'label' => 'Pengaduan Masyarakat',
            'icon' => 'bell',
            'section' => 'Masyarakat',
        ];
    }

    private function villageProfileMenu(): ?array
    {
        if (! $this->hasPermission('profil_desa.view')) {
            return null;
        }

        return [
            'key' => 'administration_profile',
            'label' => 'Profil Desa',
            'icon' => 'building',
            'section' => 'Pemerintahan',
        ];
    }

    private function villageBooksMenu(): ?array
    {
        if (VillageBooksWorkspace::catalogFor($this->currentUser()) === []) {
            return null;
        }

        return [
            'key' => 'village_books',
            'label' => 'Buku Desa',
            'icon' => 'folder',
            'section' => 'Pemerintahan',
        ];
    }

    private function administrationMenu(): ?array
    {
        $user = $this->currentUser();
        $children = collect([
            ['permission' => 'pemerintah_desa.view', 'key' => 'administration_government', 'label' => 'Pemerintah Desa', 'icon' => 'users', 'legacy_labels' => ['Struktur Organisasi', 'Aparat Pemerintah Desa']],
            ['permission' => 'pemerintah_desa.view', 'key' => 'administration_bpd', 'label' => 'BPD', 'icon' => 'landmark'],
            ['permission' => 'lembaga_desa.view', 'key' => 'administration_organizations', 'label' => 'Lembaga & Unit Desa', 'icon' => 'building'],
            ['permission' => 'wilayah_administrasi.view', 'key' => 'administration_regions', 'label' => 'Wilayah Administrasi', 'icon' => 'map', 'legacy_labels' => ['Wilayah & Peta Desa']],
            ['permission' => 'pajak_retribusi.view', 'key' => 'administration_revenues', 'label' => 'Pajak & Retribusi', 'icon' => 'chart'],
            ['permission' => 'laporan_administrasi.view', 'key' => 'administration_reports', 'label' => 'Laporan Administrasi', 'icon' => 'chart'],
            ['permission' => 'audit_administrasi.view', 'key' => 'administration_audit', 'label' => 'Audit Trail', 'icon' => 'shield'],
        ])->filter(fn (array $item) => $user?->hasPermission($item['permission']))
            ->map(function (array $item): array {
                unset($item['permission']);

                return $item;
            })->values()->all();

        if ($children === []) {
            return null;
        }

        return [
            'key' => 'administration',
            'label' => 'Administrasi Desa',
            'icon' => 'folder',
            'children' => $children,
        ];
    }

    private function correspondenceMenu(): ?array
    {
        $user = $this->currentUser();
        $children = collect([
            ['permission' => 'surat_masuk.view', 'key' => 'administration_incoming', 'label' => 'Surat Masuk & Disposisi', 'icon' => 'file'],
            ['permission' => 'surat_keluar.view', 'key' => 'administration_outgoing', 'label' => 'Surat Keluar', 'icon' => 'file-plus'],
            ['permission' => 'surat_keluar.view', 'key' => 'public_service_scan', 'label' => 'Scan / Verifikasi Surat', 'icon' => 'qr-code'],
            ['permission' => 'arsip_digital.view', 'key' => 'administration_archives', 'label' => 'Arsip Digital & Dokumen', 'icon' => 'folder'],
            ['permission' => 'agenda_desa.view', 'key' => 'administration_agendas', 'label' => 'Agenda Desa', 'icon' => 'calendar'],
            ['permission' => 'pengumuman.view', 'key' => 'administration_announcements', 'label' => 'Pengumuman', 'icon' => 'bell'],
        ])->filter(fn (array $item) => $user?->hasPermission($item['permission']))
            ->map(function (array $item): array {
                unset($item['permission']);

                return $item;
            })->values()->all();

        if ($children === []) {
            return null;
        }

        return [
            'key' => 'correspondence',
            'label' => 'Persuratan & Kearsipan',
            'icon' => 'mail',
            'children' => $children,
        ];
    }

    private function financeMenu(): ?array
    {
        $user = $this->currentUser();
        $children = collect([
            ['permission' => 'apbdes.view', 'key' => 'finance_budget', 'label' => 'APBDes & Ringkasan', 'icon' => 'chart'],
            ['permission' => 'pendapatan_keuangan.view', 'key' => 'finance_receipts', 'label' => 'Penerimaan', 'icon' => 'arrow-right'],
            ['permission' => 'pengeluaran_keuangan.view', 'key' => 'finance_expenses', 'label' => 'Pengeluaran', 'icon' => 'arrow-right'],
            ['permission' => 'laporan_keuangan.view', 'key' => 'finance_reports', 'label' => 'Laporan', 'icon' => 'folder'],
            ['permission' => 'aset_desa.view', 'key' => 'finance_assets', 'label' => 'Register Aset Desa', 'icon' => 'folder'],
        ])->filter(fn (array $item) => $user?->hasPermission($item['permission']))
            ->map(function (array $item): array {
                unset($item['permission']);

                return $item;
            })->values()->all();

        if ($children === []) {
            return null;
        }

        return [
            'key' => 'finance',
            'label' => 'Keuangan Desa',
            'icon' => 'chart',
            'children' => $children,
        ];
    }

    private function bumdesMenu(): array
    {
        return [
            'key' => 'bumdes',
            'label' => 'BUM Desa',
            'icon' => 'building',
            'children' => collect([
                ['key' => 'bumdes_dashboard', 'label' => 'Dashboard', 'icon' => 'chart', 'permission_any' => ['bumdes.manage', 'bumdes.finance', 'bumdes.approve', 'bumdes.audit', 'bumdes.export']],
                ['key' => 'bumdes_profile', 'label' => 'Profil & Unit Usaha', 'icon' => 'building'],
                ['key' => 'bumdes_parties', 'label' => 'Pelanggan & Supplier', 'icon' => 'users'],
                ['key' => 'bumdes_products', 'label' => 'Produk & Jasa', 'icon' => 'folder'],
                ['key' => 'bumdes_inventory', 'label' => 'Persediaan', 'icon' => 'folder'],
                ['key' => 'bumdes_sales', 'label' => 'Penjualan', 'icon' => 'arrow-right'],
                ['key' => 'bumdes_purchases', 'label' => 'Pembelian', 'icon' => 'file-plus'],
                ['key' => 'bumdes_cash', 'label' => 'Kas & Bank', 'icon' => 'chart', 'permission_any' => ['bumdes.finance', 'bumdes.approve', 'bumdes.audit', 'bumdes.export']],
                ['key' => 'bumdes_assets', 'label' => 'Aset BUM Desa', 'icon' => 'folder', 'permission_any' => ['bumdes.manage', 'bumdes.approve', 'bumdes.audit']],
                ['key' => 'bumdes_reports', 'label' => 'Laporan', 'icon' => 'file', 'permission_any' => ['bumdes.finance', 'bumdes.approve', 'bumdes.audit', 'bumdes.export']],
                ['key' => 'bumdes_audit', 'label' => 'Audit Trail', 'icon' => 'shield', 'permission_any' => ['bumdes.audit']],
            ])->filter(fn (array $item) => ! isset($item['permission_any']) || collect($item['permission_any'])->contains(fn (string $permission) => $this->hasPermission($permission)))
                ->map(function (array $item): array {
                    unset($item['permission_any']);

                    return $item;
                })->values()->all(),
        ];
    }

    private function agricultureMenu(): array
    {
        return [
            'key' => 'agriculture', 'label' => 'Pertanian', 'icon' => 'leaf',
            'children' => [
                ['key' => 'agriculture_dashboard', 'label' => 'Dashboard', 'icon' => 'chart'],
                ['key' => 'agriculture_farmers', 'label' => 'Data Petani', 'icon' => 'users'],
                ['key' => 'agriculture_groups', 'label' => 'Kelompok Tani', 'icon' => 'building'],
                ['key' => 'agriculture_lands', 'label' => 'Lahan Pertanian', 'icon' => 'map'],
                ['key' => 'agriculture_seasons', 'label' => 'Musim Tanam', 'icon' => 'calendar'],
                ['key' => 'agriculture_cultivations', 'label' => 'Tanam & Panen', 'icon' => 'leaf'],
                ['key' => 'agriculture_assistance', 'label' => 'Bantuan Pertanian', 'icon' => 'spark'],
                ['key' => 'agriculture_reports', 'label' => 'Laporan', 'icon' => 'file'],
            ],
        ];
    }

    private function fisheryMenu(): array
    {
        return [
            'key' => 'fishery', 'label' => 'Perikanan', 'icon' => 'spark',
            'children' => [
                ['key' => 'fishery_dashboard', 'label' => 'Dashboard', 'icon' => 'chart'],
                ['key' => 'fishery_actors', 'label' => 'Pelaku Perikanan', 'icon' => 'users'],
                ['key' => 'fishery_groups', 'label' => 'Kelompok Perikanan', 'icon' => 'building'],
                ['key' => 'fishery_vessels', 'label' => 'Armada & Alat Tangkap', 'icon' => 'folder'],
                ['key' => 'fishery_facilities', 'label' => 'Unit Budidaya', 'icon' => 'map'],
                ['key' => 'fishery_capture', 'label' => 'Produksi Tangkap', 'icon' => 'chart'],
                ['key' => 'fishery_culture', 'label' => 'Produksi Budidaya', 'icon' => 'leaf'],
                ['key' => 'fishery_assistance', 'label' => 'Bantuan Perikanan', 'icon' => 'spark'],
                ['key' => 'fishery_reports', 'label' => 'Laporan', 'icon' => 'file'],
            ],
        ];
    }

    private function umkmMenu(): array
    {
        return [
            'key' => 'umkm', 'label' => 'UMKM', 'icon' => 'building',
            'children' => collect([
                ['key' => 'umkm_dashboard', 'label' => 'Dashboard', 'icon' => 'chart'],
                ['key' => 'umkm_businesses', 'label' => 'Data Usaha', 'icon' => 'building'],
                ['key' => 'umkm_trainings', 'label' => 'Pembinaan & Pelatihan', 'icon' => 'spark'],
                ['key' => 'umkm_reports', 'label' => 'Laporan', 'icon' => 'file', 'permission' => 'umkm.export'],
                ['key' => 'umkm_audit', 'label' => 'Audit Trail', 'icon' => 'shield', 'permission' => 'umkm.audit'],
            ])->filter(fn (array $item) => ! isset($item['permission']) || $this->hasPermission($item['permission']))
                ->map(function (array $item): array {
                    unset($item['permission']);

                    return $item;
                })->values()->all(),
        ];
    }

    private function tourismMenu(): array
    {
        return [
            'key' => 'tourism', 'label' => 'Pariwisata Desa', 'icon' => 'map',
            'children' => collect([
                ['key' => 'tourism_dashboard', 'label' => 'Dashboard', 'icon' => 'chart'],
                ['key' => 'tourism_destinations', 'label' => 'Destinasi', 'icon' => 'map'],
                ['key' => 'tourism_attractions', 'label' => 'Atraksi', 'icon' => 'spark'],
                ['key' => 'tourism_visits', 'label' => 'Kunjungan', 'icon' => 'users'],
                ['key' => 'tourism_reports', 'label' => 'Laporan', 'icon' => 'file', 'permission' => 'pariwisata.export'],
                ['key' => 'tourism_audit', 'label' => 'Audit Trail', 'icon' => 'shield', 'permission' => 'pariwisata.audit'],
            ])->filter(fn (array $item) => ! isset($item['permission']) || $this->hasPermission($item['permission']))
                ->map(function (array $item): array {
                    unset($item['permission']);

                    return $item;
                })->values()->all(),
        ];
    }

    private function healthMenu(): array
    {
        $children = [];

        if ($this->canViewHealth()) {
            $children = [
                ['key' => 'health_overview', 'label' => 'Ringkasan Kesehatan', 'icon' => 'chart'],
                ['key' => 'health_programs', 'label' => 'Kegiatan & Layanan', 'icon' => 'spark'],
                ['key' => 'health_diseases', 'label' => 'Penyakit Masyarakat', 'icon' => 'alert'],
            ];
        }

        if ($this->hasPermission('stunting.view')) {
            $children[] = ['key' => 'health_stunting', 'label' => 'Pemantauan Stunting', 'icon' => 'users'];
        }

        return [
            'key' => 'health',
            'label' => 'Kesehatan',
            'icon' => 'heart',
            'section' => 'Masyarakat',
            'children' => $children,
        ];
    }

    private function stuntingMenu(): array
    {
        return ['key' => 'stunting', 'label' => 'Stunting', 'icon' => 'users', 'children' => collect(StuntingWorkspace::SECTIONS)
            ->filter(fn ($definition) => $this->hasPermission('stunting.'.$definition[1]))
            ->map(fn ($definition, $key) => ['key' => 'stunting_'.$key, 'label' => $definition[0], 'icon' => 'file'])->values()->all()];
    }

    private function outOfSchoolMenu(): array
    {
        return [
            'key' => 'ats',
            'label' => 'Anak Tidak Sekolah',
            'icon' => 'users',
            'section' => 'Masyarakat',
        ];
    }

    private function masterDataItems(): array
    {
        return [
            'master_provinces' => [
                'label' => 'Data Provinsi',
                'description' => 'Master provinsi untuk struktur wilayah nasional.',
                'count' => Province::count(),
                'samples' => Province::query()->orderBy('code')->limit(8)->pluck('name')->all(),
            ],
            'master_regencies' => [
                'label' => 'Data Kabupaten',
                'description' => 'Master kabupaten/kota yang terhubung ke provinsi.',
                'count' => Regency::count(),
                'samples' => Regency::query()->orderBy('code')->limit(8)->pluck('name')->all(),
            ],
            'master_districts' => [
                'label' => 'Data Kecamatan',
                'description' => 'Master kecamatan yang terhubung ke kabupaten/kota.',
                'count' => District::count(),
                'samples' => District::query()->orderBy('code')->limit(8)->pluck('name')->all(),
            ],
            'master_villages' => [
                'label' => 'Data Desa',
                'description' => 'Master desa/kelurahan sebagai dasar layanan wilayah.',
                'count' => Village::count(),
                'samples' => Village::query()->orderBy('code')->limit(8)->pluck('name')->all(),
            ],
            'master_positions' => [
                'label' => 'Jabatan',
                'description' => 'Master jabatan perangkat dan petugas operasional.',
                'count' => Position::count(),
                'samples' => Position::query()->orderBy('name')->limit(8)->pluck('name')->all(),
            ],
            'master_institutions' => [
                'label' => 'Instansi',
                'description' => 'Master instansi yang terlibat dalam administrasi layanan.',
                'count' => Institution::count(),
                'samples' => Institution::query()->orderBy('name')->limit(8)->pluck('name')->all(),
            ],
            'master_references' => [
                'label' => 'Referensi Sistem',
                'description' => 'Master referensi konfigurasi dasar aplikasi.',
                'count' => SystemReference::count(),
                'samples' => SystemReference::query()->orderBy('key')->limit(8)->pluck('key')->all(),
            ],
        ];
    }

    private function masterDefinitions(): array
    {
        return [
            'master_provinces' => [
                'label' => 'Data Provinsi',
                'description' => 'Master provinsi untuk struktur wilayah nasional.',
                'model' => Province::class,
                'order' => 'code',
                'search' => ['code', 'name'],
                'columns' => [
                    ['label' => 'Kode', 'value' => fn (Province $record) => $record->code],
                    ['label' => 'Nama Provinsi', 'value' => fn (Province $record) => $record->name],
                ],
                'fields' => [
                    ['name' => 'code', 'label' => 'Kode', 'type' => 'text', 'required' => true, 'unique' => ['provinces', 'code']],
                    ['name' => 'name', 'label' => 'Nama Provinsi', 'type' => 'text', 'required' => true],
                ],
            ],
            'master_regencies' => [
                'label' => 'Data Kabupaten',
                'description' => 'Master kabupaten/kota yang terhubung ke provinsi.',
                'model' => Regency::class,
                'with' => ['province'],
                'order' => 'code',
                'search' => ['code', 'name', 'type'],
                'columns' => [
                    ['label' => 'Kode', 'value' => fn (Regency $record) => $record->code],
                    ['label' => 'Kabupaten/Kota', 'value' => fn (Regency $record) => $record->name],
                    ['label' => 'Tipe', 'value' => fn (Regency $record) => str($record->type)->title()],
                    ['label' => 'Provinsi', 'value' => fn (Regency $record) => $record->province?->name ?? '-'],
                ],
                'fields' => [
                    ['name' => 'province_id', 'label' => 'Provinsi', 'type' => 'select', 'required' => true, 'options' => 'provinces'],
                    ['name' => 'code', 'label' => 'Kode', 'type' => 'text', 'required' => true, 'unique' => ['regencies', 'code']],
                    ['name' => 'name', 'label' => 'Nama Kabupaten/Kota', 'type' => 'text', 'required' => true],
                    ['name' => 'type', 'label' => 'Tipe', 'type' => 'select', 'required' => true, 'staticOptions' => ['kabupaten' => 'Kabupaten', 'kota' => 'Kota']],
                ],
            ],
            'master_districts' => [
                'label' => 'Data Kecamatan',
                'description' => 'Master kecamatan yang terhubung ke kabupaten/kota.',
                'model' => District::class,
                'with' => ['regency'],
                'order' => 'code',
                'search' => ['code', 'name'],
                'columns' => [
                    ['label' => 'Kode', 'value' => fn (District $record) => $record->code],
                    ['label' => 'Kecamatan', 'value' => fn (District $record) => $record->name],
                    ['label' => 'Kabupaten/Kota', 'value' => fn (District $record) => $record->regency?->name ?? '-'],
                ],
                'fields' => [
                    ['name' => 'regency_id', 'label' => 'Kabupaten/Kota', 'type' => 'select', 'required' => true, 'options' => 'regencies'],
                    ['name' => 'code', 'label' => 'Kode', 'type' => 'text', 'required' => true, 'unique' => ['districts', 'code']],
                    ['name' => 'name', 'label' => 'Nama Kecamatan', 'type' => 'text', 'required' => true],
                ],
            ],
            'master_villages' => [
                'label' => 'Data Desa',
                'description' => 'Master desa/kelurahan sebagai dasar layanan wilayah.',
                'model' => Village::class,
                'with' => ['district'],
                'order' => 'code',
                'search' => ['code', 'name', 'type'],
                'columns' => [
                    ['label' => 'Kode', 'value' => fn (Village $record) => $record->code],
                    ['label' => 'Desa/Kelurahan', 'value' => fn (Village $record) => $record->name],
                    ['label' => 'Tipe', 'value' => fn (Village $record) => str($record->type)->title()],
                    ['label' => 'Kecamatan', 'value' => fn (Village $record) => $record->district?->name ?? '-'],
                ],
                'fields' => [
                    ['name' => 'district_id', 'label' => 'Kecamatan', 'type' => 'select', 'required' => true, 'options' => 'districts'],
                    ['name' => 'code', 'label' => 'Kode', 'type' => 'text', 'required' => true, 'unique' => ['villages', 'code']],
                    ['name' => 'name', 'label' => 'Nama Desa/Kelurahan', 'type' => 'text', 'required' => true],
                    ['name' => 'type', 'label' => 'Tipe', 'type' => 'select', 'required' => true, 'staticOptions' => ['desa' => 'Desa', 'kelurahan' => 'Kelurahan']],
                ],
            ],
            'master_positions' => $this->codedDefinition('Jabatan', 'Master jabatan perangkat dan petugas operasional.', Position::class, 'positions', [
                ['label' => 'Deskripsi', 'value' => fn (Position $record) => $record->description ?: '-'],
                ['label' => 'Status', 'value' => fn (Position $record) => $record->is_active ? 'Aktif' : 'Nonaktif'],
            ], [
                ['name' => 'description', 'label' => 'Deskripsi', 'type' => 'textarea', 'required' => false],
                ['name' => 'is_active', 'label' => 'Aktif', 'type' => 'checkbox', 'required' => false],
            ]),
            'master_institutions' => $this->codedDefinition('Instansi', 'Master instansi yang terlibat dalam administrasi layanan.', Institution::class, 'institutions', [
                ['label' => 'Tipe', 'value' => fn (Institution $record) => $record->type ?: '-'],
                ['label' => 'Status', 'value' => fn (Institution $record) => $record->is_active ? 'Aktif' : 'Nonaktif'],
            ], [
                ['name' => 'type', 'label' => 'Tipe', 'type' => 'text', 'required' => false],
                ['name' => 'is_active', 'label' => 'Aktif', 'type' => 'checkbox', 'required' => false],
            ]),
            'master_references' => [
                'label' => 'Referensi Sistem',
                'description' => 'Master referensi konfigurasi dasar aplikasi.',
                'model' => SystemReference::class,
                'order' => 'key',
                'search' => ['key', 'value', 'description'],
                'columns' => [
                    ['label' => 'Key', 'value' => fn (SystemReference $record) => $record->key],
                    ['label' => 'Value', 'value' => fn (SystemReference $record) => $record->value],
                    ['label' => 'Deskripsi', 'value' => fn (SystemReference $record) => $record->description ?: '-'],
                    ['label' => 'Status', 'value' => fn (SystemReference $record) => $record->is_active ? 'Aktif' : 'Nonaktif'],
                ],
                'fields' => [
                    ['name' => 'key', 'label' => 'Kode Referensi', 'type' => 'text', 'required' => true, 'unique' => ['system_references', 'key']],
                    ['name' => 'value', 'label' => 'Nilai Referensi', 'type' => 'text', 'required' => true],
                    ['name' => 'description', 'label' => 'Deskripsi', 'type' => 'textarea', 'required' => false],
                    ['name' => 'is_active', 'label' => 'Aktif', 'type' => 'checkbox', 'required' => false],
                ],
            ],
        ];
    }

    private function codedDefinition(string $label, string $description, string $model, string $table, array $extraColumns, array $extraFields): array
    {
        return [
            'label' => $label,
            'description' => $description,
            'model' => $model,
            'order' => 'name',
            'search' => ['name'],
            'autoCode' => true,
            'columns' => [
                ['label' => 'Nama', 'value' => fn (Model $record) => $record->name],
                ...$extraColumns,
            ],
            'fields' => [
                ['name' => 'name', 'label' => 'Nama', 'type' => 'text', 'required' => true],
                ...$extraFields,
            ],
        ];
    }

    private function masterTableData(string $key): array
    {
        $definition = $this->masterDefinitions()[$key];
        $query = $definition['model']::query();

        if (isset($definition['with'])) {
            $query->with($definition['with']);
        }

        if ($this->masterSearch !== '') {
            $query->where(function (Builder $query): void {
                foreach ($this->masterDefinitions()[$this->activeMasterKey()]['search'] as $column) {
                    $query->orWhere($column, 'like', '%'.$this->masterSearch.'%');
                }
            });
        }

        $perPage = 12;
        $total = (clone $query)->count();
        $lastPage = max(1, (int) ceil($total / $perPage));
        $this->masterPage = min($this->masterPage, $lastPage);

        $records = $query
            ->orderBy($definition['order'])
            ->offset(($this->masterPage - 1) * $perPage)
            ->limit($perPage)
            ->get();

        return [
            'total' => $total,
            'page' => $this->masterPage,
            'lastPage' => $lastPage,
            'from' => $total === 0 ? 0 : (($this->masterPage - 1) * $perPage) + 1,
            'to' => min($this->masterPage * $perPage, $total),
            'columns' => collect($definition['columns'])->pluck('label')->all(),
            'rows' => $records->map(fn (Model $record) => [
                'uid' => $record->uid,
                'values' => collect($definition['columns'])
                    ->map(fn (array $column) => (string) $column['value']($record))
                    ->all(),
            ])->all(),
        ];
    }

    private function masterFormOptions(string $key): array
    {
        $definition = $this->masterDefinitions()[$key];
        $options = [];

        foreach ($definition['fields'] as $field) {
            if (isset($field['staticOptions'])) {
                $options[$field['name']] = $field['staticOptions'];
            }

            if (isset($field['options'])) {
                $options[$field['name']] = $this->lookupOptions($field['options'], $this->masterForm[$field['name']] ?? null);
            }
        }

        return $options;
    }

    private function lookupOptions(string $type, mixed $selected = null): array
    {
        $lookups = [
            'provinces' => [Province::class, 'name', 200],
            'regencies' => [Regency::class, 'name', 750],
            'districts' => [District::class, 'name', 1000],
            'villages' => [Village::class, 'name', 1000],
            'hamlets' => [Hamlet::class, 'name', 1000],
        ];

        [$model, $labelColumn, $limit] = $lookups[$type];
        $records = $model::query()
            ->orderBy($labelColumn)
            ->limit($limit)
            ->get(['id', $labelColumn]);

        if ($selected && ! $records->contains('id', (int) $selected)) {
            $selectedRecord = $model::query()->find($selected, ['id', $labelColumn]);

            if ($selectedRecord) {
                $records->prepend($selectedRecord);
            }
        }

        return $records->mapWithKeys(fn (Model $record) => [$record->getKey() => $record->{$labelColumn}])->all();
    }

    private function rulesFor(string $key, ?int $ignoreId): array
    {
        $definition = $this->masterDefinitions()[$key];
        $rules = [];

        foreach ($definition['fields'] as $field) {
            $fieldRules = [];

            if ($field['type'] === 'checkbox') {
                $fieldRules[] = 'boolean';
            } else {
                $fieldRules[] = $field['required'] ? 'required' : 'nullable';
                $fieldRules[] = 'string';
                $fieldRules[] = 'max:255';
            }

            if (isset($field['options']) && ! isset($field['staticOptions'])) {
                $fieldRules = [$field['required'] ? 'required' : 'nullable', 'integer', Rule::exists($this->optionTable($field['options']), 'id')];
            }

            if (isset($field['staticOptions'])) {
                $fieldRules = [$field['required'] ? 'required' : 'nullable', Rule::in(array_keys($field['staticOptions']))];
            }

            if (isset($field['unique'])) {
                [$table, $column] = $field['unique'];
                $fieldRules[] = Rule::unique($table, $column)->ignore($ignoreId);
            }

            $rules['masterForm.'.$field['name']] = $fieldRules;
        }

        return $rules;
    }

    private function optionTable(string $option): string
    {
        return [
            'provinces' => 'provinces',
            'regencies' => 'regencies',
            'districts' => 'districts',
            'villages' => 'villages',
            'hamlets' => 'hamlets',
        ][$option];
    }

    private function normalizePayload(array $definition, array $validated): array
    {
        if (! $this->masterEditingUid) {
            $validated['uid'] = (string) Str::ulid();
        }

        if (($definition['autoCode'] ?? false) && ! $this->masterEditingUid) {
            $validated['code'] = (string) Str::uuid();
        }

        foreach ($definition['fields'] as $field) {
            if ($field['type'] === 'checkbox') {
                $validated[$field['name']] = (bool) ($validated[$field['name']] ?? false);
            }
        }

        return $validated;
    }

    private function citizenStats(): array
    {
        $user = auth()->user();
        if (! $user || ! $user->isCitizen()) {
            return [
                ['label' => 'Pengajuan Aktif', 'value' => '0', 'tone' => 'green', 'icon' => 'file'],
                ['label' => 'Surat Selesai', 'value' => '0', 'tone' => 'blue', 'icon' => 'check'],
                ['label' => 'Perlu Perbaikan', 'value' => '0', 'tone' => 'amber', 'icon' => 'alert'],
                ['label' => 'Anggota Keluarga', 'value' => '0', 'tone' => 'rose', 'icon' => 'family'],
            ];
        }

        $queries = [BirthRegistration::query(), DeathRegistration::query(), MovementRegistration::query()];
        $pending = collect($queries)->sum(fn (Builder $query) => (clone $query)->where('submitted_by', $user->id)->whereIn('status', ['PENDING', 'VERIFIED'])->count());
        $approved = collect($queries)->sum(fn (Builder $query) => (clone $query)->where('submitted_by', $user->id)->where('status', 'APPROVED')->count());
        $rejected = collect($queries)->sum(fn (Builder $query) => (clone $query)->where('submitted_by', $user->id)->where('status', 'REJECTED')->count());
        $family = $user->resident ? $user->resident->newQuery()->where('family_card_number', $user->resident->family_card_number)->where('verification_status', 'VERIFIED')->count() : 0;

        return [
            ['label' => 'Pengajuan Aktif', 'value' => (string) $pending, 'tone' => 'green', 'icon' => 'file', 'page' => 'citizen_services'],
            ['label' => 'Surat Selesai', 'value' => (string) $approved, 'tone' => 'blue', 'icon' => 'check', 'page' => 'citizen_services'],
            ['label' => 'Perlu Perbaikan', 'value' => (string) $rejected, 'tone' => 'amber', 'icon' => 'alert', 'page' => 'citizen_services'],
            ['label' => 'Anggota Keluarga', 'value' => (string) $family, 'tone' => 'rose', 'icon' => 'family', 'page' => 'citizen_profile'],
        ];
    }

    private function citizenHomeData(): array
    {
        $user = auth()->user();
        $resident = $user?->resident?->loadMissing([
            'village.district.regency.province',
            'hamlet',
            'neighborhoodUnit',
            'familyCard.head',
            'specialPopulationRecords' => fn ($query) => $query->activeDisability()->orderBy('classification'),
        ]);

        if (! $user || ! $user->isCitizen()) {
            return [
                'resident' => null,
                'recentSubmissions' => collect(),
                'profileCompletion' => 0,
                'missingProfileFields' => [],
                'familyMembers' => collect(),
                'account' => null,
                'upcomingHealthPrograms' => collect(),
                'unreadHealthNotificationsCount' => 0,
            ];
        }

        $births = BirthRegistration::query()->where('submitted_by', $user->id)->latest()->limit(5)->get()->map(fn (BirthRegistration $item) => [
            'type' => 'Surat Kelahiran', 'subject' => $item->child_name, 'number' => $item->registration_number,
            'status' => $item->status, 'date' => $item->created_at, 'page' => 'citizen_births', 'icon' => 'spark',
        ]);
        $deaths = DeathRegistration::query()->where('submitted_by', $user->id)->with('resident')->latest()->limit(5)->get()->map(fn (DeathRegistration $item) => [
            'type' => 'Surat Kematian', 'subject' => $item->resident?->full_name ?? 'Penduduk', 'number' => $item->registration_number,
            'status' => $item->status, 'date' => $item->created_at, 'page' => 'citizen_deaths', 'icon' => 'file',
        ]);
        $movements = MovementRegistration::query()->where('submitted_by', $user->id)->latest()->limit(5)->get()->map(fn (MovementRegistration $item) => [
            'type' => 'Surat Pindah Keluar', 'subject' => $item->full_name, 'number' => $item->registration_number,
            'status' => $item->status, 'date' => $item->created_at, 'page' => 'citizen_movements', 'icon' => 'arrow-right',
        ]);
        $letters = OutgoingLetter::query()
            ->where(function ($q) use ($user) {
                $q->where('created_by', $user->id)
                    ->when($user->resident_id, fn ($sub) => $sub->orWhere('resident_id', $user->resident_id));
            })
            ->whereIn('letter_type', ['SKTM', 'DOMICILE', 'KTP_REQUEST', 'KK_REQUEST', 'BUSINESS', 'HEIR', 'MARRIAGE_INTRO'])
            ->latest()
            ->limit(5)
            ->get()
            ->map(fn (OutgoingLetter $item) => [
                'type' => match ($item->letter_type) {
                    'SKTM' => 'SKTM',
                    'DOMICILE' => 'Domisili',
                    'KTP_REQUEST' => 'Pengantar KTP-el',
                    'KK_REQUEST' => 'Pengantar KK',
                    'BUSINESS' => 'Surat Ket. Usaha',
                    'HEIR' => 'Ahli Waris',
                    'MARRIAGE_INTRO' => 'Pengantar Nikah',
                    default => 'Surat Pelayanan',
                },
                'subject' => $item->recipient_name,
                'number' => $item->letter_number ?: 'Draft',
                'status' => $item->serviceStatus(),
                'date' => $item->created_at,
                'page' => match ($item->letter_type) {
                    'SKTM' => 'citizen_sktm',
                    'DOMICILE' => 'citizen_domicile',
                    'KTP_REQUEST' => 'citizen_ktp_request',
                    'KK_REQUEST' => 'citizen_kk_request',
                    'BUSINESS' => 'citizen_business',
                    'HEIR' => 'citizen_heir',
                    'MARRIAGE_INTRO' => 'citizen_marriage_intro',
                    default => 'citizen_sktm',
                },
                'icon' => 'file',
            ]);

        [$profileCompletion, $missingProfileFields] = PopulationData::profileCompleteness($resident);
        $familyMembers = $resident ? $resident->newQuery()
            ->where('family_card_number', $resident->family_card_number)
            ->where('verification_status', 'VERIFIED')
            ->orderByRaw("CASE WHEN family_relationship = 'HEAD' THEN 0 ELSE 1 END")
            ->orderBy('birth_date')
            ->get() : collect();

        $upcomingHealthPrograms = $resident?->village_id
            ? HealthProgram::query()
                ->whereIn('status', ['OPEN', 'ONGOING'])
                ->whereDate('event_date', '>=', now()->toDateString())
                ->where(function (Builder $q) use ($resident): void {
                    $q->where(function (Builder $v) use ($resident): void {
                        $v->where('village_id', $resident->village_id)
                            ->where(fn (Builder $h) => $h->whereNull('hamlet_id')->when($resident->hamlet_id, fn (Builder $inner) => $inner->orWhere('hamlet_id', $resident->hamlet_id)));
                    })->when($resident->village?->district_id, fn (Builder $d) => $d->orWhere(fn (Builder $inner) => $inner->whereNull('village_id')->where('district_id', $resident->village->district_id)));
                })
                ->orderBy('event_date')
                ->limit(3)
                ->get()
            : collect();

        $unreadHealthNotificationsCount = $user->unreadNotifications()
            ->where('type', \App\Notifications\HealthProgramPublishedNotification::class)
            ->count();

        return [
            'account' => $user,
            'resident' => $resident,
            'familyMembers' => $familyMembers,
            'recentSubmissions' => $births->concat($deaths)->concat($movements)->concat($letters)->sortByDesc('date')->take(5)->values(),
            'profileCompletion' => $profileCompletion,
            'missingProfileFields' => $missingProfileFields,
            'upcomingHealthPrograms' => $upcomingHealthPrograms,
            'unreadHealthNotificationsCount' => $unreadHealthNotificationsCount,
        ];
    }

    private function villageData(): array
    {
        $user = $this->currentUser();
        $villageId = match ($user?->scope_type) {
            'village' => $user?->scope_id,
            'community_unit' => CommunityUnit::query()->find($user?->scope_id)?->hamlet?->village_id,
            'neighborhood_unit' => NeighborhoodUnit::query()->find($user?->scope_id)?->hamlet?->village_id,
            default => null,
        };

        if (! $villageId) {
            return [
                'village' => null, 'stats' => [], 'recentSubmissions' => collect(),
                'gender' => ['male' => 0, 'female' => 0], 'verifiedResidents' => 0, 'operators' => collect(),
                'administrationStats' => [],
                'upcomingAgendas' => collect(), 'activeAnnouncements' => collect(),
                'canCreatePopulation' => false, 'canVerifyPopulation' => false, 'canApprovePopulation' => false, 'roleName' => 'Perangkat Desa',
            ];
        }

        return $this->computeVillageData($villageId, $user);
    }

    private function computeVillageData(int $villageId, $user): array
    {
        $village = Village::query()->with([
            'district.regency.province',
            'hamlets' => fn ($query) => $query->withCount(['neighborhoodUnits', 'residents'])->with('neighborhoodUnits'),
        ])->find($villageId);

        if (! $village) {
            return [
                'village' => null, 'stats' => [], 'recentSubmissions' => collect(),
                'gender' => ['male' => 0, 'female' => 0], 'verifiedResidents' => 0, 'operators' => collect(),
                'administrationStats' => [],
                'upcomingAgendas' => collect(), 'activeAnnouncements' => collect(),
                'canCreatePopulation' => false, 'canVerifyPopulation' => false, 'canApprovePopulation' => false, 'roleName' => 'Perangkat Desa',
            ];
        }

        $canCreatePopulation = $user->hasPermission('population.create');
        $canVerifyPopulation = $user->hasPermission('population.verify');
        $canApprovePopulation = $user->hasPermission('population.approve');
        $residents = Resident::query()->where('village_id', $village->id);
        $births = BirthRegistration::query()->whereHas('familyCard', fn (Builder $query) => $query->where('village_id', $village->id));
        $deaths = DeathRegistration::query()->whereHas('resident', fn (Builder $query) => $query->where('village_id', $village->id));
        $movements = MovementRegistration::query()->where(fn (Builder $query) => $query
            ->where(fn (Builder $query) => $query->where('movement_type', 'ARRIVAL')->where('destination_village_id', $village->id))
            ->orWhere(fn (Builder $query) => $query->where('movement_type', 'DEPARTURE')->where('origin_village_id', $village->id)));
        $changes = PopulationChangeRequest::query()->whereHas('resident', fn (Builder $query) => $query->where('village_id', $village->id));
        $specialRecords = SpecialPopulationRecord::query()->where(fn (Builder $query) => $query
            ->whereHas('resident', fn (Builder $query) => $query->where('village_id', $village->id))
            ->orWhereHas('familyCard', fn (Builder $query) => $query->where('village_id', $village->id)));

        $monthStart = now()->startOfMonth();
        $monthEnd = now()->endOfMonth();
        $regAggSql = "
            COUNT(CASE WHEN status = 'PENDING' THEN 1 END) as pending_cnt,
            COUNT(CASE WHEN status = 'VERIFIED' AND approval_required = 1 THEN 1 END) as approval_cnt,
            COUNT(CASE WHEN status = 'APPROVED' AND reviewed_at BETWEEN ? AND ? THEN 1 END) as completed_cnt
        ";
        $birthAgg = (clone $births)->selectRaw($regAggSql, [$monthStart, $monthEnd])->first();
        $deathAgg = (clone $deaths)->selectRaw($regAggSql, [$monthStart, $monthEnd])->first();
        $movementAgg = (clone $movements)->selectRaw($regAggSql, [$monthStart, $monthEnd])->first();
        $changeAgg = (clone $changes)->selectRaw("
            COUNT(CASE WHEN status = 'PENDING' THEN 1 END) as pending_cnt,
            COUNT(CASE WHEN status = 'APPROVED' AND reviewed_at BETWEEN ? AND ? THEN 1 END) as completed_cnt
        ", [$monthStart, $monthEnd])->first();
        $specialAgg = (clone $specialRecords)->selectRaw("
            COUNT(CASE WHEN status = 'PENDING' THEN 1 END) as pending_cnt,
            COUNT(CASE WHEN status IN ('VERIFIED', 'APPROVED') AND verified_at BETWEEN ? AND ? THEN 1 END) as completed_cnt
        ", [$monthStart, $monthEnd])->first();

        $pendingVerification = (int) ($birthAgg->pending_cnt ?? 0)
            + (int) ($deathAgg->pending_cnt ?? 0)
            + (int) ($movementAgg->pending_cnt ?? 0)
            + (int) ($changeAgg->pending_cnt ?? 0)
            + (int) ($specialAgg->pending_cnt ?? 0);
        $pendingApproval = (int) ($birthAgg->approval_cnt ?? 0)
            + (int) ($deathAgg->approval_cnt ?? 0)
            + (int) ($movementAgg->approval_cnt ?? 0);
        $pending = $canApprovePopulation && ! $canVerifyPopulation
            ? $pendingApproval
            : ($canVerifyPopulation && ! $canCreatePopulation ? $pendingVerification : $pendingVerification + $pendingApproval);
        $completedThisMonth = (int) ($birthAgg->completed_cnt ?? 0)
            + (int) ($deathAgg->completed_cnt ?? 0)
            + (int) ($movementAgg->completed_cnt ?? 0)
            + (int) ($changeAgg->completed_cnt ?? 0)
            + (int) ($specialAgg->completed_cnt ?? 0);

        $recentBirths = (clone $births)->latest()->limit(5)->get()->map(fn (BirthRegistration $item) => [
            'type' => 'Kelahiran', 'subject' => $item->child_name, 'number' => $item->registration_number,
            'status' => $item->status, 'date' => $item->created_at, 'page' => $this->canViewPublicServices() ? 'public_service_births' : 'population_births', 'icon' => 'spark',
        ]);
        $recentDeaths = (clone $deaths)->with('resident')->latest()->limit(5)->get()->map(fn (DeathRegistration $item) => [
            'type' => 'Kematian', 'subject' => $item->resident?->full_name ?? 'Penduduk', 'number' => $item->registration_number,
            'status' => $item->status, 'date' => $item->created_at, 'page' => $this->canViewPublicServices() ? 'public_service_deaths' : 'population_deaths', 'icon' => 'file',
        ]);
        $recentMovements = (clone $movements)->latest()->limit(5)->get()->map(fn (MovementRegistration $item) => [
            'type' => $item->movement_type === 'ARRIVAL' ? 'Pindah Datang' : 'Pindah Keluar', 'subject' => $item->full_name,
            'number' => $item->registration_number, 'status' => $item->status, 'date' => $item->created_at,
            'page' => $this->canViewPublicServices() ? 'public_service_movements' : 'population_movements', 'icon' => 'arrow-right',
        ]);
        $recentChanges = (clone $changes)->with('resident')->latest()->limit(5)->get()->map(fn (PopulationChangeRequest $item) => [
            'type' => 'Perubahan Data', 'subject' => $item->resident?->full_name ?? 'Penduduk',
            'number' => $item->source_reference ?: $item->uid, 'status' => $item->status, 'date' => $item->created_at,
            'page' => 'population_residents', 'icon' => 'settings',
        ]);
        $recentSpecialRecords = (clone $specialRecords)->with(['resident', 'familyCard'])->latest()->limit(5)->get()->map(fn (SpecialPopulationRecord $item) => [
            'type' => 'Pendataan Khusus', 'subject' => $item->resident?->full_name ?? ($item->familyCard ? 'KK '.$item->familyCard->number : 'Penduduk'),
            'number' => $item->reference_number ?: $item->uid, 'status' => $item->status, 'date' => $item->created_at,
            'page' => 'population_special', 'icon' => 'users',
        ]);

        $residentAgg = (clone $residents)
            ->where('verification_status', 'VERIFIED')
            ->where('life_status', 'ALIVE')
            ->selectRaw("
                COUNT(*) as total_cnt,
                COUNT(CASE WHEN gender = 'MALE' THEN 1 END) as male_cnt,
                COUNT(CASE WHEN gender = 'FEMALE' THEN 1 END) as female_cnt
            ")
            ->first();
        $verifiedResidentsCount = (int) ($residentAgg->total_cnt ?? 0);
        $maleResidentsCount = (int) ($residentAgg->male_cnt ?? 0);
        $femaleResidentsCount = (int) ($residentAgg->female_cnt ?? 0);

        $visibleScheduledAgendas = app(AgendaScope::class)->visible($user)
            ->where('status', 'SCHEDULED')
            ->where('starts_at', '>=', now());

        $administrationStats = [];
        if ($user->hasPermission('administrasi_dashboard.view')) {
            $incomingAgg = IncomingLetter::query()->where('village_id', $village->id)->selectRaw("
                COUNT(CASE WHEN received_date BETWEEN ? AND ? THEN 1 END) as month_cnt,
                COUNT(CASE WHEN status = 'RECEIVED' THEN 1 END) as received_cnt
            ", [$monthStart, $monthEnd])->first();
            $outgoingAgg = OutgoingLetter::query()->where('village_id', $village->id)->selectRaw("
                COUNT(CASE WHEN status IN ('DRAFT', 'REVISION_REQUIRED') THEN 1 END) as draft_cnt,
                COUNT(CASE WHEN status IN ('IN_PRECHECK', 'IN_REVIEW', 'PENDING_APPROVAL', 'APPROVED', 'SIGNED', 'NUMBERED') THEN 1 END) as active_cnt
            ")->first();
            $digitalArchives = DigitalArchive::query()->where('village_id', $village->id);
            $archiveAgg = (clone $digitalArchives)->selectRaw("
                COUNT(*) as total_cnt,
                COUNT(CASE WHEN ocr_status = 'REVIEW_REQUIRED' THEN 1 END) as ocr_cnt,
                COUNT(CASE WHEN date(retention_until) <= ? AND status NOT IN ('DESTRUCTION_PROPOSED') THEN 1 END) as retention_cnt
            ", [now()->toDateString()])->first();
            $dispositionDurations = LetterDisposition::query()->whereNotNull('completed_at')
                ->whereHas('incomingLetter', fn (Builder $query) => $query->where('village_id', $village->id))
                ->whereBetween('completed_at', [$monthStart, $monthEnd])->get()
                ->map(fn (LetterDisposition $item) => $item->created_at->diffInMinutes($item->completed_at) / 60);
            $administrationStats = [
                ['label' => 'Surat Masuk Bulan Ini', 'value' => (int) ($incomingAgg->month_cnt ?? 0)],
                ['label' => 'Belum Diregistrasi', 'value' => (int) ($incomingAgg->received_cnt ?? 0)],
                ['label' => 'Disposisi Aktif', 'value' => LetterDisposition::query()->whereHas('incomingLetter', fn (Builder $query) => $query->where('village_id', $village->id))->whereIn('status', ['PENDING', 'READ', 'IN_PROGRESS'])->count()],
                ['label' => 'Tugas Disposisi Saya', 'value' => LetterDisposition::query()->where('to_user_id', $user->id)->whereIn('status', ['PENDING', 'READ', 'IN_PROGRESS'])->count()],
                ['label' => 'Draft Surat Keluar', 'value' => (int) ($outgoingAgg->draft_cnt ?? 0)],
                ['label' => 'Surat Keluar Diproses', 'value' => (int) ($outgoingAgg->active_cnt ?? 0)],
                ['label' => 'Arsip Digital', 'value' => (int) ($archiveAgg->total_cnt ?? 0)],
                ['label' => 'Perlu Review OCR', 'value' => (int) ($archiveAgg->ocr_cnt ?? 0)],
                ['label' => 'Retensi Jatuh Tempo', 'value' => (int) ($archiveAgg->retention_cnt ?? 0)],
                ['label' => 'Agenda Mendatang', 'value' => (clone $visibleScheduledAgendas)->count()],
                ['label' => 'Pengumuman Aktif', 'value' => VillageAnnouncement::query()->where('village_id', $village->id)->where('status', 'PUBLISHED')->where(fn (Builder $query) => $query->whereNull('starts_at')->orWhere('starts_at', '<=', now()))->where(fn (Builder $query) => $query->whereNull('ends_at')->orWhere('ends_at', '>', now()))->count()],
                ['label' => 'Rata-rata SLA Disposisi (jam)', 'value' => $dispositionDurations->isEmpty() ? 0 : round($dispositionDurations->average(), 1)],
            ];
            if ($user->hasPermission('pajak_retribusi.view')) {
                $openBills = VillageRevenueBill::query()->where('village_id', $village->id)->whereNotIn('status', ['PAID', 'CANCELLED']);
                $administrationStats[] = ['label' => 'Tagihan Belum Lunas', 'value' => (clone $openBills)->count()];
                $administrationStats[] = ['label' => 'Penerimaan Bulan Ini (Rp)', 'value' => (float) VillageRevenuePayment::query()->where('status', '!=', 'VOIDED')->whereHas('bill', fn (Builder $query) => $query->where('village_id', $village->id))->whereBetween('paid_at', [$monthStart, $monthEnd])->sum('amount')];
            }
        }

        return [
            'village' => $village,
            'stats' => [
                ['label' => 'Penduduk Aktif', 'value' => $verifiedResidentsCount, 'icon' => 'users', 'tone' => 'emerald'],
                ['label' => 'Kartu Keluarga', 'value' => FamilyCard::query()->where('village_id', $village->id)->where('status', 'ACTIVE')->count(), 'icon' => 'family', 'tone' => 'sky'],
                ['label' => $canApprovePopulation && ! $canVerifyPopulation ? 'Menunggu Persetujuan' : ($canVerifyPopulation && ! $canCreatePopulation ? 'Menunggu Verifikasi' : 'Perlu Diproses'), 'value' => $pending, 'icon' => 'clock', 'tone' => 'amber'],
                ['label' => 'Selesai Bulan Ini', 'value' => $completedThisMonth, 'icon' => 'check', 'tone' => 'violet'],
            ],
            'recentSubmissions' => $recentBirths->concat($recentDeaths)->concat($recentMovements)->concat($recentChanges)->concat($recentSpecialRecords)->sortByDesc('date')->take(5)->values(),
            'gender' => [
                'male' => $maleResidentsCount,
                'female' => $femaleResidentsCount,
            ],
            'verifiedResidents' => $verifiedResidentsCount,
            'operators' => User::query()->where('scope_type', 'village')->where('scope_id', $village->id)->where('is_active', true)->with('roles')->orderBy('name')->get(),
            'administrationStats' => $administrationStats,
            'upcomingAgendas' => (clone $visibleScheduledAgendas)->with(['responsibleUser', 'village', 'district', 'regency'])->orderBy('starts_at')->limit(5)->get(),
            'activeAnnouncements' => VillageAnnouncement::query()->where('village_id', $village->id)->where('status', 'PUBLISHED')->where(fn (Builder $query) => $query->whereNull('starts_at')->orWhere('starts_at', '<=', now()))->where(fn (Builder $query) => $query->whereNull('ends_at')->orWhere('ends_at', '>', now()))->latest('published_at')->limit(3)->get(),
            'canCreatePopulation' => $canCreatePopulation,
            'canVerifyPopulation' => $canVerifyPopulation,
            'canApprovePopulation' => $canApprovePopulation,
            'roleName' => $user->roles->first()?->name ?? 'Perangkat Desa',
        ];
    }

    private function roleConfig(string $role): array
    {
        $isDashboard = $this->activePage === 'dashboard';

        return match ($role) {
            'super-admin' => [
                'label' => 'Super Admin',
                'eyebrow' => 'Pusat Kendali Sistem',
                'title' => 'Kelola seluruh konfigurasi Mata KUAAT',
                'subtitle' => 'Pantau master data, pengguna, role, permission, dan konfigurasi lintas wilayah dari satu dashboard.',
                'menus' => $this->nonCitizenMenus(
                    dashboardItem: ['key' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'shield', 'section' => 'Overview'],
                    includeCitizenRegistrations: true,
                    alwaysIncludeMaster: true,
                    includeUserManagement: true,
                ),
                'stats' => $isDashboard ? [
                    ['label' => 'Provinsi', 'value' => number_format(Province::count(), 0, ',', '.'), 'tone' => 'green', 'icon' => 'map'],
                    ['label' => 'Kab/Kota', 'value' => number_format(Regency::count(), 0, ',', '.'), 'tone' => 'blue', 'icon' => 'building'],
                    ['label' => 'Role Sistem', 'value' => number_format(Role::count(), 0, ',', '.'), 'tone' => 'amber', 'icon' => 'shield'],
                    ['label' => 'Permission', 'value' => number_format(Permission::count(), 0, ',', '.'), 'tone' => 'rose', 'icon' => 'lock'],
                ] : [],
                'activities' => $isDashboard ? $this->superAdminActivities() : [],
                'quickLinks' => [
                    ['label' => 'Kelola Master', 'page' => 'master_provinces'],
                    ['label' => 'Kelola Role', 'page' => 'user_roles'],
                    ['label' => 'Kelola Pengguna', 'page' => 'user_accounts'],
                    ['label' => 'Audit Sistem', 'page' => 'user_activities'],
                ],
            ],
            'citizen' => [
                'label' => 'Masyarakat',
                'eyebrow' => 'Portal Layanan Warga',
                'title' => 'Selamat datang di layanan digital desa',
                'subtitle' => 'Ajukan surat, cek status, dan akses informasi administrasi tanpa harus menunggu di kantor desa.',
                'menus' => [
                    ['key' => 'dashboard', 'label' => 'Beranda', 'icon' => 'home'],
                    ['key' => 'citizen_services', 'label' => 'Pelayanan Publik', 'icon' => 'file-plus'],
                    ['key' => 'citizen_health', 'label' => 'Kesehatan & Imunisasi', 'icon' => 'heart'],
                    ['key' => 'citizen_bansos', 'label' => 'Bantuan Sosial', 'icon' => 'gift'],
                    ['key' => 'citizen_land_parcels', 'label' => 'Pertanahan Desa', 'icon' => 'map'],
                    ...($this->hasPermission('pengaduan.view') ? [[
                        'key' => 'citizen_complaints',
                        'label' => 'Pengaduan Masyarakat',
                        'icon' => 'bell',
                    ]] : []),
                    ['key' => 'citizen_profile', 'label' => 'Profil Saya', 'icon' => 'user'],
                    ['key' => 'citizen_help', 'label' => 'Bantuan', 'icon' => 'help'],
                ],
                'stats' => $isDashboard ? $this->citizenStats() : [],
                'activities' => [
                    'Ajukan surat kelahiran, kematian, dan pindah keluar secara daring.',
                    'Pantau setiap perubahan status melalui Status Pengajuan.',
                    'Data keluarga dibatasi otomatis berdasarkan nomor KK akun.',
                ],
                'quickLinks' => ['Ajukan Surat Kelahiran', 'Lihat Status', 'Perbarui Profil', 'Hubungi Desa'],
            ],
            'village' => [
                'label' => 'Desa',
                'eyebrow' => 'Dashboard Operasional Desa',
                'title' => 'Kelola layanan dan administrasi desa',
                'subtitle' => 'Pantau data kependudukan, permohonan surat, dan aktivitas pelayanan dalam dashboard yang mudah dipindai.',
                'menus' => $this->nonCitizenMenus(
                    dashboardItem: ['key' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'home', 'section' => 'Overview'],
                    includeCitizenRegistrations: auth()->user()?->activeRoleCode() === 'operator_desa',
                    alwaysIncludeMaster: false,
                ),
                'stats' => [],
                'activities' => [],
                'quickLinks' => [],
            ],
            'district' => (function () use ($isDashboard) {
                $districtDashboard = $isDashboard ? $this->regionalDashboardData('district') : ['stats' => [], 'activities' => []];
                $isPuskesmas = $this->currentUser()?->activeRoleCode() === 'operator_puskesmas';

                return [
                    'label' => $isPuskesmas ? 'Puskesmas' : 'Kecamatan',
                    'eyebrow' => $isPuskesmas ? 'Layanan Kesehatan & Puskesmas' : 'Koordinasi Wilayah Kecamatan',
                    'title' => $isPuskesmas ? 'Kelola layanan Puskesmas, imunisasi & kesehatan warga' : 'Koordinasikan layanan antar desa',
                    'subtitle' => $isPuskesmas
                        ? 'Pantau penyakit masyarakat, kunjungan Puskesmas, jadwal imunisasi/Posyandu, stunting, dan peta faskes di seluruh desa wilayah kerja.'
                        : 'Pantau dan rekap data layanan seluruh desa di wilayah kecamatan dalam satu ringkasan.',
                    'menus' => $this->nonCitizenMenus(
                        dashboardItem: ['key' => 'dashboard', 'label' => 'Ringkasan', 'icon' => 'home', 'section' => 'Overview'],
                        includeCitizenRegistrations: false,
                        alwaysIncludeMaster: false,
                    ),
                    'stats' => $districtDashboard['stats'],
                    'activities' => $districtDashboard['activities'],
                    'quickLinks' => $isPuskesmas
                        ? [['label' => 'Kelola Kesehatan & Imunisasi', 'page' => 'health'], ['label' => 'Peta Faskes & WebGIS', 'page' => 'mapping'], ['label' => 'Pengaduan Kesehatan', 'page' => 'complaint_list']]
                        : [['label' => 'Lihat Data Desa', 'page' => 'administration_profile'], ['label' => 'Cek Statistik', 'page' => 'population_statistics']],
                ];
            })(),
            'regency' => (function () use ($isDashboard) {
                $regencyDashboard = $isDashboard ? $this->regionalDashboardData('regency') : ['stats' => [], 'activities' => []];

                return [
                    'label' => 'Kabupaten',
                    'eyebrow' => 'Monitoring Administrasi Desa',
                    'title' => 'Pantau kinerja layanan lintas desa',
                    'subtitle' => 'Lihat kondisi layanan, statistik penduduk, dan rekap administrasi desa dalam satu ringkasan kabupaten.',
                    'menus' => $this->nonCitizenMenus(
                        dashboardItem: ['key' => 'dashboard', 'label' => 'Monitoring Desa', 'icon' => 'map', 'section' => 'Overview'],
                        includeCitizenRegistrations: false,
                        alwaysIncludeMaster: false,
                    ),
                    'stats' => $regencyDashboard['stats'],
                    'activities' => $regencyDashboard['activities'],
                    'quickLinks' => [['label' => 'Lihat Data Desa', 'page' => 'administration_profile'], ['label' => 'Cek Statistik', 'page' => 'population_statistics']],
                ];
            })(),
            default => $this->roleConfig('citizen'),
        };
    }

    private function configs(): array
    {
        return [
            $this->role => $this->roleConfig($this->role),
            'citizen' => $this->roleConfig('citizen'),
        ];
    }

    /**
     * @param  array<string, mixed>  $dashboardItem
     * @return array<int, array<string, mixed>>
     */
    private function nonCitizenMenus(
        array $dashboardItem,
        bool $includeCitizenRegistrations,
        bool $alwaysIncludeMaster,
        bool $includeUserManagement = false,
    ): array {
        $build = function () use ($dashboardItem, $includeCitizenRegistrations, $alwaysIncludeMaster, $includeUserManagement): array {
            $villageProfile = $this->villageProfileMenu();
            $prodeskelMenu = $this->hasPermission('profil_desa.view')
                ? ['key' => 'administration_prodeskel', 'label' => 'Input Data Prodeskel', 'icon' => 'clipboard', 'section' => 'Pemerintahan']
                : null;
            $administration = $this->canViewAdministration() ? $this->administrationMenu() : null;
            $correspondence = $this->canViewAdministration() ? $this->correspondenceMenu() : null;
            $villageBooks = $this->villageBooksMenu();
            $pertanahanMenu = ($this->hasPermission('tanah_di_desa.view') || $this->hasPermission('tanah_kas_desa.view'))
                ? ['key' => 'pertanahan_desa', 'label' => 'Pertanahan Desa', 'icon' => 'map', 'section' => 'Pemerintahan']
                : null;
            $jdihMenu = $this->hasPermission('jdih.view')
                ? ['key' => 'jdih', 'label' => 'JDIH', 'icon' => 'file', 'section' => 'Pemerintahan']
                : null;
            $population = $this->canViewPopulation() ? $this->populationMenu() : null;
            $finance = $this->canViewFinance() ? $this->financeMenu() : null;
            $includeProdeskel = $this->hasPermission('profil_desa.view');

            return [
                $dashboardItem,
                ...($villageProfile ? [$villageProfile] : []),
                ...($prodeskelMenu ? [$prodeskelMenu] : []),
                ...($administration ? [$administration] : []),
                ...($correspondence ? [$correspondence] : []),
                ...($villageBooks ? [$villageBooks] : []),
                ...($pertanahanMenu ? [$pertanahanMenu] : []),
                ...($jdihMenu ? [$jdihMenu] : []),
                ...($population ? [$population] : []),
                ...($this->canViewPublicServices() ? [$this->publicServiceMenu()] : []),
                ...($finance ? [$finance] : []),
                ...($this->hasPermission('bumdes.view') ? [$this->bumdesMenu()] : []),
                ...($this->hasPermission('pertanian.view') ? [$this->agricultureMenu()] : []),
                ...($this->hasPermission('perikanan.view') ? [$this->fisheryMenu()] : []),
                ...($this->hasPermission('umkm.view') ? [$this->umkmMenu()] : []),
                ...($this->hasPermission('pariwisata.view') ? [$this->tourismMenu()] : []),
                ...$this->prodeskelInfrastructureMenus(),
                ...($this->hasPermission('pengaduan.view') ? [$this->complaintMenu()] : []),
                ...($this->hasPermission('anak_tidak_sekolah.view') ? [$this->outOfSchoolMenu()] : []),
                ...($this->canViewHealth() ? [$this->healthMenu()] : []),
                ...($this->hasPermission('bansos.view') ? [$this->socialAssistanceMenu()] : []),
                ...($includeCitizenRegistrations ? [['key' => 'citizen_registrations', 'label' => 'Registrasi Masyarakat', 'icon' => 'users', 'section' => 'Masyarakat']] : []),
                ...($this->hasPermission('politik_adat.view') ? ProdeskelSections::menusForSection('MASYARAKAT') : []),
                ...(($alwaysIncludeMaster || $this->canViewMasterArea()) ? [[
                    'key' => 'master',
                    'label' => 'Master',
                    'icon' => 'folder',
                    'section' => 'Wilayah & Sistem',
                    'children' => $this->masterMenu(),
                ]] : []),
                ...(MappingWorkspace::tabsFor($this->currentUser()) !== [] ? [[
                    'key' => 'mapping',
                    'label' => 'Pemetaan & GIS',
                    'icon' => 'map',
                    'section' => 'Wilayah & Sistem',
                ]] : []),
                ...($includeUserManagement ? [[
                    'key' => 'user_management',
                    'label' => 'Manajemen Pengguna',
                    'icon' => 'lock',
                    'section' => 'Wilayah & Sistem',
                    'children' => [
                        ['key' => 'user_accounts', 'label' => 'Pengguna', 'icon' => 'users'],
                        ['key' => 'user_login_audits', 'label' => 'Audit Login', 'icon' => 'clock'],
                        ['key' => 'user_activities', 'label' => 'Aktivitas Pengguna', 'icon' => 'file'],
                    ],
                ]] : []),
                ...$this->settingsMenus(),
            ];
        };

        $user = $this->currentUser();
        if (app()->runningUnitTests() || ! $user instanceof User) {
            return $build();
        }

        $roleCode = session('smart_village_role_code', $this->role);
        $cacheKey = 'portal_menus_v8_'.$user->id.'_'.$this->role.'_'.$roleCode.'_'.($user->updated_at?->timestamp ?? 0);

        return Cache::remember($cacheKey, 60, $build);
    }

    /** @return array<int, array<string, mixed>> */
    private function prodeskelInfrastructureMenus(): array
    {
        return collect(ProdeskelSections::menusForSection('PRASARANA & SARANA'))
            ->map(function (array $menu): ?array {
                if (isset($menu['children']) && is_array($menu['children'])) {
                    $children = array_values(array_filter(
                        $menu['children'],
                        fn (array $child): bool => ($child['key'] ?? '') === 'prodeskel_education'
                            ? $this->hasPermission('lembaga_pendidikan.view')
                            : $this->hasPermission('prasarana_sarana.view')
                    ));
                    if ($children === []) {
                        return null;
                    }
                    $menu['children'] = $children;

                    return $menu;
                }

                $perm = ($menu['key'] ?? '') === 'prodeskel_education' ? 'lembaga_pendidikan.view' : 'prasarana_sarana.view';

                return $this->hasPermission($perm) ? $menu : null;
            })
            ->filter()
            ->values()
            ->all();
    }

    private function regionalDashboardData(string $scopeType): array
    {
        $user = $this->currentUser();
        if (! $user instanceof User || $user->scope_type !== $scopeType || ! $user->scope_id) {
            return ['stats' => [], 'activities' => []];
        }

        $villageIds = Village::query()
            ->when($scopeType === 'district', fn (Builder $query) => $query->where('district_id', $user->scope_id))
            ->when($scopeType === 'regency', fn (Builder $query) => $query->whereHas('district', fn (Builder $query) => $query->where('regency_id', $user->scope_id)))
            ->select('villages.id');
        $villageCount = (clone $villageIds)->count();
        $residents = Resident::query()->whereIn('village_id', clone $villageIds)->where('verification_status', 'VERIFIED')->where('life_status', 'ALIVE')->count();

        $births = BirthRegistration::query()->whereHas('familyCard', fn (Builder $query) => $query->whereIn('village_id', clone $villageIds));
        $deaths = DeathRegistration::query()->whereHas('resident', fn (Builder $query) => $query->whereIn('village_id', clone $villageIds));
        $movements = MovementRegistration::query()->where(fn (Builder $query) => $query
            ->whereIn('origin_village_id', clone $villageIds)
            ->orWhereIn('destination_village_id', clone $villageIds));
        $services = [$births, $deaths, $movements];
        $completedThisMonth = collect($services)->sum(fn (Builder $query) => (clone $query)->where('status', 'APPROVED')->whereBetween('approved_at', [now()->startOfMonth(), now()->endOfMonth()])->count());
        $pending = collect($services)->sum(fn (Builder $query) => (clone $query)->whereIn('status', ['PENDING', 'VERIFIED'])->count());

        $activities = UserActivityLog::query()
            ->with('actor')
            ->whereIn('village_id', clone $villageIds)
            ->latest('occurred_at')
            ->limit(3)
            ->get()
            ->map(fn (UserActivityLog $activity): array => [
                'text' => $activity->description ?: str($activity->action)->replace('_', ' ')->headline()->toString(),
                'time' => ($activity->occurred_at ?: $activity->created_at)?->diffForHumans() ?? 'Waktu tidak tercatat',
                'actor' => $activity->actor?->name ?? 'Sistem',
            ])->all();

        if ($activities === []) {
            $activities[] = ['text' => 'Belum ada aktivitas operasional pada cakupan wilayah ini.', 'time' => 'Menunggu aktivitas pertama', 'actor' => 'Sistem'];
        }

        return [
            'stats' => [
                ['label' => $scopeType === 'district' ? 'Desa Dibina' : 'Desa Terpantau', 'value' => number_format($villageCount, 0, ',', '.'), 'tone' => 'green', 'icon' => 'building'],
                ['label' => 'Penduduk Aktif', 'value' => number_format($residents, 0, ',', '.'), 'tone' => 'blue', 'icon' => 'users'],
                ['label' => 'Selesai Bulan Ini', 'value' => number_format($completedThisMonth, 0, ',', '.'), 'tone' => 'amber', 'icon' => 'check'],
                ['label' => 'Perlu Tindak Lanjut', 'value' => number_format($pending, 0, ',', '.'), 'tone' => 'rose', 'icon' => 'bell'],
            ],
            'activities' => $activities,
        ];
    }

    private function superAdminActivities(): array
    {
        $activities = UserActivityLog::query()
            ->with('actor')
            ->latest('occurred_at')
            ->limit(3)
            ->get()
            ->map(fn (UserActivityLog $activity): array => [
                'text' => $activity->description ?: str($activity->action)->replace('_', ' ')->headline()->toString(),
                'time' => ($activity->occurred_at ?: $activity->created_at)?->diffForHumans() ?? 'Waktu tidak tercatat',
                'actor' => $activity->actor?->name ?? 'Sistem',
            ])->all();

        return $activities ?: [[
            'text' => 'Belum ada aktivitas pengguna yang tercatat.',
            'time' => 'Menunggu aktivitas pertama',
            'actor' => 'Sistem',
        ]];
    }

    private function canViewPopulation(): bool
    {
        $user = $this->currentUser();

        return $user instanceof User && ($user->hasPermission('population.view') || (PopulationAdministrationBookData::supportsVillageWideAccess($user) && $user->hasPermission('administrasi_penduduk.view')));
    }

    private function canViewPublicServices(): bool
    {
        $user = $this->currentUser();

        return $user instanceof User && ! $user->isCitizen() && $user->hasPermission('pelayanan_publik.view');
    }

    private function canViewMasterData(): bool
    {
        $user = $this->currentUser();

        return $user instanceof User
            && $user->activeRoleCode() === 'super_admin'
            && $user->hasPermission('master_data.view');
    }

    private function canViewMasterArea(): bool
    {
        return $this->masterMenu() !== [];
    }

    private function canViewAdministration(): bool
    {
        $user = $this->currentUser();

        return $user instanceof User && $user->hasPermission('administrasi_desa.view');
    }

    private function canViewFinance(): bool
    {
        $user = $this->currentUser();

        return $user instanceof User
            && $user->hasPermission('keuangan_desa.view')
            && collect([
                'apbdes.view', 'pendapatan_keuangan.view', 'pengeluaran_keuangan.view',
                'kas_desa.view', 'laporan_keuangan.view', 'aset_desa.view', 'inventaris_desa.view', 'tanah_kas_desa.view',
            ])->contains(fn (string $permission) => $user->hasPermission($permission));
    }

    private function canViewHealth(): bool
    {
        $user = $this->currentUser();

        return $user instanceof User
            && ! $user->isCitizen()
            && (
                $user->hasPermission('kesehatan_penduduk.view')
                || $user->hasPermission('stunting.view')
                || ($user->hasActiveRole('operator_dinas') && $user->institution?->code === 'dinas_kesehatan')
            );
    }

    private function hasPermission(string $permission): bool
    {
        $user = $this->currentUser();

        return $user instanceof User && $user->hasPermission($permission);
    }

    private function authorizeMasterPermission(string $permission): void
    {
        abort_unless(str_starts_with($this->activePage, 'master_') && $this->hasPermission($permission), 403);
    }

    private function resolveUserName(): string
    {
        $user = $this->currentUser();

        if ($user) {
            $name = $user->displayName();
            if (session('smart_village_user_name') !== $name) {
                session(['smart_village_user_name' => $name]);
            }

            return $name;
        }

        return session('smart_village_user_name', 'Pengguna');
    }

    /**
     * @return list<array{title: string, detail: string, count: int, action: string, target: string, tone: string}>
     */
    private function headerNotifications(): array
    {
        $user = $this->currentUser();
        if (! $user) {
            return [];
        }

        $items = [];

        if ($this->hasPermission('pengaduan.view')) {
            $openComplaints = app(\App\Support\ComplaintScope::class)
                ->apply($user, \App\Models\Complaint::query())
                ->whereIn('status', ['SUBMITTED', 'VERIFIED', 'ASSIGNED'])
                ->count();
            if ($openComplaints > 0) {
                $items[] = [
                    'title' => 'Pengaduan Perlu Tindak Lanjut',
                    'detail' => $openComplaints.' pengaduan menunggu verifikasi atau penugasan.',
                    'count' => $openComplaints,
                    'action' => 'page',
                    'target' => 'complaint_list',
                    'tone' => 'rose',
                ];
            }
        }

        if ($this->canViewPublicServices() || $this->hasPermission('population.view')) {
            $scope = app(\App\Support\AdministrationScope::class);
            $status = ($this->hasPermission('population.approve') || $this->hasPermission('pelayanan_publik.approve'))
                && ! ($this->hasPermission('population.verify') || $this->hasPermission('pelayanan_publik.verify'))
                ? 'VERIFIED'
                : 'PENDING';

            $pendingServices = BirthRegistration::query()->where('status', $status)->whereHas('familyCard', fn (Builder $q) => $scope->apply($user, $q, 'village_id'))->count()
                + DeathRegistration::query()->where('status', $status)->whereHas('resident', fn (Builder $q) => $scope->apply($user, $q, 'village_id'))->count()
                + $scope->apply($user, MovementRegistration::query(), 'village_id')->where('status', $status)->count();

            if ($pendingServices > 0) {
                $targetPage = $this->canViewPublicServices() ? 'public_service_applications' : 'population_inbox';
                $items[] = [
                    'title' => $status === 'VERIFIED' ? 'Permohonan Menunggu Pengesahan' : 'Permohonan Menunggu Verifikasi',
                    'detail' => $pendingServices.' berkas layanan kependudukan perlu diproses.',
                    'count' => $pendingServices,
                    'action' => 'page',
                    'target' => $targetPage,
                    'tone' => 'amber',
                ];
            }
        }

        if ($this->hasPermission('registrasi_warga.view')) {
            $pendingRegistrations = app(\App\Support\AdministrationScope::class)
                ->apply($user, \App\Models\CitizenRegistration::query(), 'village_id')
                ->where('status', 'PENDING')
                ->count();
            if ($pendingRegistrations > 0) {
                $items[] = [
                    'title' => 'Registrasi Akun Warga Baru',
                    'detail' => $pendingRegistrations.' pendaftaran warga menunggu verifikasi.',
                    'count' => $pendingRegistrations,
                    'action' => 'page',
                    'target' => 'citizen_registrations',
                    'tone' => 'sky',
                ];
            }
        }

        if ($this->canReadDashboardAgendas()) {
            $upcomingAgendas = $this->dashboardAgendaQuery()
                ->where('status', 'SCHEDULED')
                ->where('starts_at', '>=', now())
                ->count();
            if ($upcomingAgendas > 0) {
                $items[] = [
                    'title' => 'Agenda Desa Terjadwal',
                    'detail' => $upcomingAgendas.' agenda desa mendatang.',
                    'count' => $upcomingAgendas,
                    'action' => 'agendas',
                    'target' => '',
                    'tone' => 'emerald',
                ];
            }
        }

        return $items;
    }

    private function currentUser(): ?User
    {
        if (($user = auth()->user()) instanceof User) {
            return $this->resolvedUser = $user;
        }

        if ($this->resolvedUser !== null) {
            return $this->resolvedUser;
        }

        if ($userId = session('smart_village_user_id')) {
            return $this->resolvedUser = User::query()->find($userId);
        }

        if ($email = session('smart_village_user_email')) {
            return $this->resolvedUser = User::query()->where('email', $email)->first();
        }

        return null;
    }
}
