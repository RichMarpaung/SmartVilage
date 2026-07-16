<?php

namespace App\Livewire;

use App\Models\District;
use App\Models\Hamlet;
use App\Models\Institution;
use App\Models\NeighborhoodUnit;
use App\Models\Position;
use App\Models\Province;
use App\Models\Regency;
use App\Models\SystemReference;
use App\Models\User;
use App\Models\Village;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;

class Dashboard extends Component
{
    public string $role = 'citizen';

    public string $userName = 'Pengguna';

    public ?string $scopeLabel = null;

    #[Url(as: 'page', history: true, except: 'dashboard')]
    public string $activePage = 'dashboard';

    public string $masterSearch = '';

    public int $masterPage = 1;

    public bool $masterFormOpen = false;

    public ?string $masterEditingUid = null;

    public array $masterForm = [];

    public ?string $masterNotice = null;

    public ?string $masterError = null;

    public int $flash = 0;

    public function mount(): void
    {
        if (! session()->has('smart_village_role')) {
            $this->redirectRoute('role-picker');

            return;
        }

        $this->role = session('smart_village_role', 'citizen');
        $this->userName = session('smart_village_user_name', 'Pengguna');
        $this->scopeLabel = $this->resolveScopeLabel();

        if (! in_array($this->activePage, $this->allowedPages(), true)) {
            $this->activePage = 'dashboard';
        }
    }

    /**
     * Label wilayah cakupan pengguna yang sedang login (mis. "Kabupaten Bandung",
     * "Kecamatan Cicalengka", "Desa Sukamaju"). Super Admin memakai cakupan nasional;
     * pengguna tanpa cakupan wilayah mengembalikan null (tidak ditampilkan).
     */
    private function resolveScopeLabel(): ?string
    {
        $user = ($userId = session('smart_village_user_id')) ? User::find($userId) : null;

        if ($user && $user->scope_type && $user->scope_id) {
            $scopes = [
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

    public function getConfigProperty(): array
    {
        return $this->configs()[$this->role] ?? $this->configs()['citizen'];
    }

    public function showPage(string $page): void
    {
        if ($page === 'master') {
            $page = 'master_provinces';
        }

        abort_unless(in_array($page, $this->allowedPages(), true), 404);

        $this->activePage = $page;
        $this->resetMasterState();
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
        $validated = $this->validate($this->rulesFor($key, $editingRecord?->getKey()))['masterForm'];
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

        return view('livewire.dashboard', [
            'config' => $this->config,
            'masterData' => $this->masterDataItems(),
            'activeMasterKey' => $activeMasterKey,
            'masterDefinition' => $this->masterDefinitions()[$activeMasterKey],
            'masterTable' => $this->masterTableData($activeMasterKey),
            'masterFormOptions' => $this->masterFormOptions($activeMasterKey),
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
        return collect($this->config['menus'])
            ->flatMap(fn (array $menu) => collect([$menu])
                ->merge($menu['children'] ?? [])
                ->pluck('key'))
            ->push('dashboard')
            ->unique()
            ->all();
    }

    private function masterMenu(): array
    {
        return [
            ['key' => 'master_provinces', 'label' => 'Data Provinsi', 'icon' => 'map'],
            ['key' => 'master_regencies', 'label' => 'Data Kabupaten', 'icon' => 'building'],
            ['key' => 'master_districts', 'label' => 'Data Kecamatan', 'icon' => 'landmark'],
            ['key' => 'master_villages', 'label' => 'Data Desa', 'icon' => 'home'],
            ['key' => 'master_hamlets', 'label' => 'Data Dusun', 'icon' => 'folder'],
            ['key' => 'master_neighborhoods', 'label' => 'Data RT/RW', 'icon' => 'users'],
            ['key' => 'master_positions', 'label' => 'Jabatan', 'icon' => 'shield'],
            ['key' => 'master_institutions', 'label' => 'Instansi', 'icon' => 'building'],
            ['key' => 'master_references', 'label' => 'Referensi Sistem', 'icon' => 'settings'],
        ];
    }

    private function populationMenu(): array
    {
        return [
            'key' => 'population',
            'label' => 'Kependudukan',
            'icon' => 'family',
            'children' => [
                ['key' => 'population_residents', 'label' => 'Data Penduduk', 'icon' => 'users'],
                ['key' => 'population_family_cards', 'label' => 'Kartu Keluarga', 'icon' => 'file'],
            ],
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
            'master_hamlets' => [
                'label' => 'Data Dusun',
                'description' => 'Master dusun lokal untuk pengelompokan warga desa.',
                'count' => Hamlet::count(),
                'samples' => Hamlet::query()->orderBy('name')->limit(8)->pluck('name')->all(),
            ],
            'master_neighborhoods' => [
                'label' => 'Data RT/RW',
                'description' => 'Master RT/RW lokal untuk alamat dan pelaporan warga.',
                'count' => NeighborhoodUnit::count(),
                'samples' => NeighborhoodUnit::query()
                    ->orderBy('rw')
                    ->orderBy('rt')
                    ->limit(8)
                    ->get()
                    ->map(fn (NeighborhoodUnit $unit) => 'RT '.$unit->rt.' / RW '.$unit->rw)
                    ->all(),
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
            'master_hamlets' => [
                'label' => 'Data Dusun',
                'description' => 'Master dusun lokal untuk pengelompokan warga desa.',
                'model' => Hamlet::class,
                'with' => ['village'],
                'order' => 'name',
                'search' => ['name'],
                'columns' => [
                    ['label' => 'Dusun', 'value' => fn (Hamlet $record) => $record->name],
                    ['label' => 'Desa/Kelurahan', 'value' => fn (Hamlet $record) => $record->village?->name ?? '-'],
                ],
                'fields' => [
                    ['name' => 'village_id', 'label' => 'Desa/Kelurahan', 'type' => 'select', 'required' => true, 'options' => 'villages'],
                    ['name' => 'name', 'label' => 'Nama Dusun', 'type' => 'text', 'required' => true],
                ],
            ],
            'master_neighborhoods' => [
                'label' => 'Data RT/RW',
                'description' => 'Master RT/RW lokal untuk alamat dan pelaporan warga.',
                'model' => NeighborhoodUnit::class,
                'with' => ['hamlet'],
                'order' => 'rw',
                'search' => ['rt', 'rw'],
                'columns' => [
                    ['label' => 'RT', 'value' => fn (NeighborhoodUnit $record) => $record->rt],
                    ['label' => 'RW', 'value' => fn (NeighborhoodUnit $record) => $record->rw],
                    ['label' => 'Dusun', 'value' => fn (NeighborhoodUnit $record) => $record->hamlet?->name ?? '-'],
                ],
                'fields' => [
                    ['name' => 'hamlet_id', 'label' => 'Dusun', 'type' => 'select', 'required' => true, 'options' => 'hamlets'],
                    ['name' => 'rt', 'label' => 'RT', 'type' => 'text', 'required' => true],
                    ['name' => 'rw', 'label' => 'RW', 'type' => 'text', 'required' => true],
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
                    ['name' => 'key', 'label' => 'Key', 'type' => 'text', 'required' => true, 'unique' => ['system_references', 'key']],
                    ['name' => 'value', 'label' => 'Value', 'type' => 'text', 'required' => true],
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

    private function configs(): array
    {
        return [
            'super-admin' => [
                'label' => 'Super Admin',
                'eyebrow' => 'Pusat Kendali Sistem',
                'title' => 'Kelola seluruh konfigurasi Smart Village',
                'subtitle' => 'Pantau master data, pengguna, role, permission, dan konfigurasi lintas wilayah dari satu dashboard.',
                'menus' => [
                    ['key' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'shield'],
                    [
                        'key' => 'master',
                        'label' => 'Master',
                        'icon' => 'folder',
                        'children' => $this->masterMenu(),
                    ],
                    ...($this->canViewPopulation() ? [$this->populationMenu()] : []),
                    [
                        'key' => 'user_management',
                        'label' => 'Manajemen Pengguna',
                        'icon' => 'lock',
                        'children' => [
                            ['key' => 'user_accounts', 'label' => 'Pengguna', 'icon' => 'users'],
                            ['key' => 'user_roles', 'label' => 'Role & Hak Akses', 'icon' => 'shield'],
                            ['key' => 'user_permissions', 'label' => 'Permission', 'icon' => 'lock'],
                            ['key' => 'user_login_audits', 'label' => 'Audit Login', 'icon' => 'clock'],
                            ['key' => 'user_activities', 'label' => 'Aktivitas Pengguna', 'icon' => 'file'],
                        ],
                    ],
                ],
                'stats' => [
                    ['label' => 'Provinsi', 'value' => number_format(Province::count(), 0, ',', '.'), 'tone' => 'green', 'icon' => 'map'],
                    ['label' => 'Kab/Kota', 'value' => number_format(Regency::count(), 0, ',', '.'), 'tone' => 'blue', 'icon' => 'building'],
                    ['label' => 'Role Sistem', 'value' => '11', 'tone' => 'amber', 'icon' => 'shield'],
                    ['label' => 'Permission', 'value' => '56', 'tone' => 'rose', 'icon' => 'lock'],
                ],
                'activities' => [
                    'Master wilayah nasional telah tersedia sampai desa/kelurahan.',
                    'Role dan permission awal sistem sudah terkonfigurasi.',
                    'Akun awal operasional tersedia untuk setiap level akses.',
                ],
                'quickLinks' => ['Kelola Master', 'Kelola Role', 'Kelola Pengguna', 'Audit Sistem'],
            ],
            'citizen' => [
                'label' => 'Masyarakat',
                'eyebrow' => 'Portal Layanan Warga',
                'title' => 'Selamat datang di layanan digital desa',
                'subtitle' => 'Ajukan surat, cek status, dan akses informasi administrasi tanpa harus menunggu di kantor desa.',
                'menus' => [
                    ['label' => 'Beranda', 'icon' => 'home', 'active' => true],
                    ['label' => 'Ajukan Surat', 'icon' => 'file-plus', 'active' => false],
                    ['label' => 'Status Pengajuan', 'icon' => 'clock', 'active' => false],
                    ['label' => 'Profil Saya', 'icon' => 'user', 'active' => false],
                    ['label' => 'Bantuan', 'icon' => 'help', 'active' => false],
                ],
                'stats' => [
                    ['label' => 'Pengajuan Aktif', 'value' => '3', 'tone' => 'green', 'icon' => 'file'],
                    ['label' => 'Surat Selesai', 'value' => '12', 'tone' => 'blue', 'icon' => 'check'],
                    ['label' => 'Estimasi Tercepat', 'value' => '1 hari', 'tone' => 'amber', 'icon' => 'spark'],
                    ['label' => 'Notifikasi', 'value' => '5', 'tone' => 'rose', 'icon' => 'bell'],
                ],
                'activities' => [
                    'Surat keterangan domisili sedang diverifikasi.',
                    'Pengajuan SKTM diterima oleh operator desa.',
                    'Profil keluarga terakhir diperbarui kemarin.',
                ],
                'quickLinks' => ['Ajukan Surat Baru', 'Lihat Status', 'Perbarui Profil', 'Hubungi Desa'],
            ],
            'village' => [
                'label' => 'Desa',
                'eyebrow' => 'Dashboard Operasional Desa',
                'title' => 'Kelola layanan dan administrasi desa',
                'subtitle' => 'Pantau data kependudukan, permohonan surat, dan aktivitas pelayanan dalam dashboard yang mudah dipindai.',
                'menus' => [
                    ['key' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'home'],
                    [
                        'key' => 'master',
                        'label' => 'Master',
                        'icon' => 'folder',
                        'children' => $this->masterMenu(),
                    ],
                    ['label' => 'Profil Desa', 'icon' => 'building', 'active' => false],
                    ...($this->canViewPopulation() ? [$this->populationMenu()] : []),
                    ['label' => 'Administrasi', 'icon' => 'folder', 'active' => false],
                    ['label' => 'Surat Menyurat', 'icon' => 'mail', 'active' => false],
                ],
                'stats' => [
                    ['label' => 'Total Penduduk', 'value' => '2.450', 'tone' => 'green', 'icon' => 'users'],
                    ['label' => 'Total KK', 'value' => '680', 'tone' => 'blue', 'icon' => 'family'],
                    ['label' => 'Surat Bulan Ini', 'value' => '42', 'tone' => 'amber', 'icon' => 'file'],
                    ['label' => 'Layanan Aktif', 'value' => '18', 'tone' => 'rose', 'icon' => 'spark'],
                ],
                'activities' => [
                    'Data penduduk baru ditambahkan oleh operator.',
                    'Surat keterangan usaha selesai diterbitkan.',
                    'Rekap layanan harian siap dikirim ke kecamatan.',
                ],
                'quickLinks' => ['Tambah Penduduk', 'Cetak Surat', 'Validasi Pengajuan', 'Lihat Rekap'],
            ],
            'district' => [
                'label' => 'Kecamatan',
                'eyebrow' => 'Koordinasi Wilayah Kecamatan',
                'title' => 'Koordinasikan layanan antar desa',
                'subtitle' => 'Pantau dan rekap data layanan seluruh desa di wilayah kecamatan dalam satu ringkasan.',
                'menus' => [
                    ['key' => 'dashboard', 'label' => 'Ringkasan', 'icon' => 'home'],
                    [
                        'key' => 'master',
                        'label' => 'Master',
                        'icon' => 'folder',
                        'children' => $this->masterMenu(),
                    ],
                    ['label' => 'Data Desa', 'icon' => 'building', 'active' => false],
                    ...($this->canViewPopulation() ? [$this->populationMenu()] : []),
                    ['label' => 'Rekap Layanan', 'icon' => 'file', 'active' => false],
                    ['label' => 'Statistik', 'icon' => 'chart', 'active' => false],
                ],
                'stats' => [
                    ['label' => 'Desa Dibina', 'value' => '12', 'tone' => 'green', 'icon' => 'building'],
                    ['label' => 'Rekap Masuk', 'value' => '64', 'tone' => 'blue', 'icon' => 'file'],
                    ['label' => 'Layanan Selesai', 'value' => '92%', 'tone' => 'amber', 'icon' => 'check'],
                    ['label' => 'Perlu Tindak Lanjut', 'value' => '4', 'tone' => 'rose', 'icon' => 'bell'],
                ],
                'activities' => [
                    'Desa Sukamaju mengirim rekap layanan mingguan.',
                    'Dua desa memperbarui data kependudukan.',
                    'Rekap administrasi kecamatan sedang disusun.',
                ],
                'quickLinks' => ['Lihat Data Desa', 'Unduh Rekap', 'Kirim Pengingat', 'Cek Statistik'],
            ],
            'regency' => [
                'label' => 'Kabupaten',
                'eyebrow' => 'Monitoring Administrasi Desa',
                'title' => 'Pantau kinerja layanan lintas desa',
                'subtitle' => 'Lihat kondisi layanan, statistik penduduk, dan rekap administrasi desa dalam satu ringkasan kabupaten.',
                'menus' => [
                    ['key' => 'dashboard', 'label' => 'Monitoring Desa', 'icon' => 'map'],
                    [
                        'key' => 'master',
                        'label' => 'Master',
                        'icon' => 'folder',
                        'children' => $this->masterMenu(),
                    ],
                    ['label' => 'Statistik Penduduk', 'icon' => 'chart', 'active' => false],
                    ...($this->canViewPopulation() ? [$this->populationMenu()] : []),
                    ['label' => 'Laporan Layanan', 'icon' => 'file', 'active' => false],
                    ['label' => 'Rekap Administrasi', 'icon' => 'folder', 'active' => false],
                ],
                'stats' => [
                    ['label' => 'Desa Terpantau', 'value' => '48', 'tone' => 'green', 'icon' => 'map'],
                    ['label' => 'Laporan Masuk', 'value' => '126', 'tone' => 'blue', 'icon' => 'file'],
                    ['label' => 'Layanan Selesai', 'value' => '89%', 'tone' => 'amber', 'icon' => 'check'],
                    ['label' => 'Perlu Tinjauan', 'value' => '7', 'tone' => 'rose', 'icon' => 'bell'],
                ],
                'activities' => [
                    'Desa Mekar Jaya mengirim rekap layanan bulanan.',
                    'Tiga desa memperbarui statistik kependudukan.',
                    'Laporan administrasi triwulan sedang dikompilasi.',
                ],
                'quickLinks' => ['Lihat Peta Desa', 'Unduh Rekap', 'Cek Laporan', 'Kirim Pengingat'],
            ],
        ];
    }

    private function canViewPopulation(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->hasPermission('population.view');
    }
}
