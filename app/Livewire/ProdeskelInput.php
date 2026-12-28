<?php

namespace App\Livewire;

use App\Actions\ManageVillageProdeskelEntry;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageProdeskelEntry;
use App\Support\AdministrationScope;
use App\Support\ProdeskelTemplateCatalog;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

class ProdeskelInput extends Component
{
    public int $villageId = 0;

    public int $year;

    public string $activeTab = 'sda_geo';

    public ?string $notice = null;

    #[Locked]
    public bool $canManage = false;

    /**
     * @var array<string, array<string, mixed>>
     */
    public array $sections = [
        'sda_geo' => [],
        'sda_commodities' => [],
        'sdm_extra' => [],
        'potential_analysis' => [],
        'pdrb_economy' => [],
        'education_health_extra' => [],
        'security_politics' => [],
    ];

    public function mount(): void
    {
        $user = $this->user();
        abort_unless($user->hasPermission('profil_desa.view'), 403);
        $this->canManage = $user->hasPermission('profil_desa.manage');
        $this->year = (int) now()->year;

        $village = app(AdministrationScope::class)
            ->apply($user, Village::query(), 'villages.id')
            ->orderBy('name')
            ->first();

        $this->villageId = (int) ($village?->id ?? 0);
        $this->loadEntry();
    }

    public function updatedVillageId(): void
    {
        $this->notice = null;
        $this->loadEntry();
    }

    public function updatedYear(): void
    {
        $this->notice = null;
        $this->loadEntry();
    }

    public function setTab(string $tab): void
    {
        if (array_key_exists($tab, $this->sections)) {
            $this->activeTab = $tab;
            $this->notice = null;
        }
    }

    public function saveActiveSection(ManageVillageProdeskelEntry $manager): void
    {
        abort_unless($this->canManage, 403);
        abort_unless($this->villageId > 0, 422);

        $sectionKey = $this->activeTab;
        abort_unless(array_key_exists($sectionKey, $this->sections), 422);

        $manager->saveSection(
            $this->user(),
            $this->villageId,
            $this->year,
            $sectionKey,
            $this->sections[$sectionKey] ?? [],
        );

        $this->notice = 'Data bagian '.$this->tabLabels()[$sectionKey].' tahun '.$this->year.' berhasil disimpan.';
    }

    public function render(): View
    {
        $user = $this->user();
        $villages = app(AdministrationScope::class)
            ->apply($user, Village::query()->with('district'), 'villages.id')
            ->orderBy('name')
            ->get(['id', 'uid', 'name', 'type', 'district_id']);

        $selectedVillage = $villages->firstWhere('id', $this->villageId);

        return view('livewire.prodeskel-input', [
            'villages' => $villages,
            'selectedVillage' => $selectedVillage,
            'tabs' => $this->tabLabels(),
            'years' => range((int) now()->year + 1, 2022),
            'catalog' => ProdeskelTemplateCatalog::class,
        ]);
    }

    private function loadEntry(): void
    {
        $defaults = [
            'sda_geo' => [],
            'sda_commodities' => [],
            'sdm_extra' => [],
            'potential_analysis' => [],
            'pdrb_economy' => [],
            'education_health_extra' => [],
            'security_politics' => [],
        ];

        if ($this->villageId <= 0) {
            $this->sections = $defaults;

            return;
        }

        abort_unless(app(AdministrationScope::class)->allowsVillage($this->user(), $this->villageId), 403);

        $entry = VillageProdeskelEntry::query()
            ->where('village_id', $this->villageId)
            ->where('year', $this->year)
            ->first();

        $payload = is_array($entry?->payload) ? $entry->payload : [];

        foreach ($defaults as $key => $empty) {
            $this->sections[$key] = is_array($payload[$key] ?? null) ? $payload[$key] : $empty;
        }
    }

    /**
     * @return array<string, string>
     */
    private function tabLabels(): array
    {
        return [
            'sda_geo' => 'Iklim, Orbitasi & Lingkungan',
            'sda_commodities' => 'Komoditas SDA & Wisata',
            'sdm_extra' => 'Etnis & Angkatan Kerja',
            'potential_analysis' => 'Analisa Potensi & Tipologi',
            'pdrb_economy' => 'PDRB & Pendapatan Perkapita',
            'education_health_extra' => 'Pendidikan & Wabah/Penyakit',
            'security_politics' => 'Keamanan, Politik & Klasifikasi',
        ];
    }

    private function user(): User
    {
        /** @var User $user */
        $user = auth()->user();

        return $user;
    }
}
