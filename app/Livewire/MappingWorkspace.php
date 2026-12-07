<?php

namespace App\Livewire;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class MappingWorkspace extends Component
{
    public string $activeTab = 'map_unified';

    /**
     * @var array<int, string>
     */
    public array $loadedTabs = [];

    public function mount(?string $tab = null): void
    {
        $tabs = $this->availableTabs();
        abort_unless($tabs !== [], 403);

        $requested = $tab ?: (string) request()->query('tab', '');
        if ($requested !== '' && isset($tabs[$requested])) {
            $this->activeTab = $requested;
        } else {
            $this->activeTab = (string) array_key_first($tabs);
        }

        $this->loadedTabs = [$this->activeTab];
    }

    public function loadTab(string $tab): void
    {
        $tabs = $this->availableTabs();
        abort_unless(isset($tabs[$tab]), 403);
        $this->activeTab = $tab;
        if (! in_array($tab, $this->loadedTabs, true)) {
            $this->loadedTabs[] = $tab;
        }
    }

    public function switchTab(string $tab): void
    {
        $this->loadTab($tab);
    }

    public function render(): View
    {
        $tabs = $this->availableTabs();
        if (! isset($tabs[$this->activeTab])) {
            $this->activeTab = (string) array_key_first($tabs);
        }
        if (! in_array($this->activeTab, $this->loadedTabs, true)) {
            $this->loadedTabs[] = $this->activeTab;
        }

        return view('livewire.mapping-workspace', [
            'tabs' => $tabs,
        ]);
    }

    /**
     * @return array<string, array{key: string, label: string, description: string, icon: string}>
     */
    public static function tabsFor(?User $user): array
    {
        if (! $user instanceof User || $user->isCitizen()) {
            return [];
        }

        $tabs = [];

        if ($user->hasPermission('gis_wilayah.view') || in_array(session('smart_village_role'), ['super-admin', 'village', 'district', 'regency'], true) || in_array($user->scope_type, ['national', 'province', 'regency', 'district', 'village'], true)) {
            $tabs['map_unified'] = [
                'key' => 'map_unified',
                'label' => 'WebGIS Tematik Desa',
                'description' => 'Peta terpadu seluruh layer desa: batas wilayah, bidang tanah, ekonomi, faskes kesehatan, pengaduan, dan sebaran KK.',
                'icon' => 'map',
            ];
        }

        if ($user->hasPermission('gis_penduduk.view')) {
            $tabs['map_families'] = [
                'key' => 'map_families',
                'label' => 'Pemetaan Alamat KK',
                'description' => 'Penitikan koordinat rumah per Kartu Keluarga dan peta tematik kelahiran, kematian, mutasi, serta rawan bencana.',
                'icon' => 'family',
            ];
        }

        if ($user->hasPermission('kesehatan_penduduk.view') || $user->hasPermission('gis_wilayah.view')) {
            $tabs['map_health'] = [
                'key' => 'map_health',
                'label' => 'Faskes & Puskesmas',
                'description' => 'Penitikan koordinat Puskesmas, Pustu, Poskesdes, Polindes, Posyandu, Klinik, dan Rumah Sakit.',
                'icon' => 'heart',
            ];
        }

        if ($user->hasPermission('gis_wilayah.view')) {
            $tabs['map_village_areas'] = [
                'key' => 'map_village_areas',
                'label' => 'Peta Wilayah & Dusun/RT',
                'description' => 'Editor poligon & batas wilayah administrasi desa, dusun, RW, dan RT.',
                'icon' => 'landmark',
            ];
        }

        if ($user->hasPermission('master_data.view') || $user->hasPermission('gis_wilayah.view')) {
            $tabs['map_master'] = [
                'key' => 'map_master',
                'label' => 'Master GIS Batas',
                'description' => 'Kelola dan impor GeoJSON batas wilayah Provinsi, Kabupaten/Kota, Kecamatan, dan Desa.',
                'icon' => 'building',
            ];
        }

        return $tabs;
    }

    /**
     * @return array<string, array{key: string, label: string, description: string, icon: string}>
     */
    private function availableTabs(): array
    {
        return self::tabsFor(auth()->user());
    }
}
