<?php

namespace App\Livewire;

use App\Models\FamilyCard;
use App\Models\NeighborhoodUnit;
use App\Models\Resident;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class RolePicker extends Component
{
    public string $search = '';

    public array $roles = [
        'super-admin' => [
            'label' => 'Super Admin',
            'subtitle' => 'Kelola seluruh konfigurasi, role, master data, dan audit sistem.',
            'icon' => 'shield',
            'stats' => 'Akses sistem penuh',
            'scope' => ['Super Admin (akses penuh seluruh modul)'],
        ],
        'citizen' => [
            'label' => 'Masyarakat',
            'subtitle' => 'Ajukan layanan dan pantau status administrasi desa.',
            'icon' => 'user',
            'stats' => 'Layanan mandiri warga',
            'scope' => ['Masyarakat / warga desa'],
        ],
        'village' => [
            'label' => 'Desa',
            'subtitle' => 'Kelola data warga, pelayanan, dan administrasi desa.',
            'icon' => 'building',
            'stats' => 'Operasional kantor desa',
            'scope' => [
                'Kepala Desa',
                'Sekretaris Desa',
                'Kaur Tata Usaha',
                'Kasi Pemerintahan',
                'Operator Desa',
                'Petugas Loket',
                'Operator Pelayanan',
            ],
        ],
        'district' => [
            'label' => 'Kecamatan',
            'subtitle' => 'Koordinasi dan rekap data antar desa.',
            'icon' => 'landmark',
            'stats' => 'Koordinasi wilayah kecamatan',
            'scope' => ['Admin Kecamatan'],
        ],
        'regency' => [
            'label' => 'Kabupaten',
            'subtitle' => 'Pantau laporan, statistik, dan rekap lintas desa.',
            'icon' => 'map',
            'stats' => 'Monitoring wilayah',
            'scope' => ['Admin Kabupaten'],
        ],
    ];

    public function selectRole(string $role)
    {
        abort_unless(array_key_exists($role, $this->roles), 404);

        return redirect()->route('login', ['role' => $role]);
    }

    public function render(): View
    {
        $q = trim(mb_strtolower($this->search));

        $filteredRoles = collect($this->roles)->filter(function (array $role) use ($q) {
            if ($q === '') {
                return true;
            }

            // Filter berdasarkan nama peran saja — deskripsi banyak memuat kata umum
            // seperti "desa" sehingga tidak efektif untuk menyaring.
            return str_contains(mb_strtolower($role['label']), $q);
        });

        return view('livewire.role-picker', [
            'filteredRoles' => $filteredRoles,
            'villageSummary' => $this->villageSummary(),
        ]);
    }

    private function villageSummary(): array
    {
        $registeredRws = NeighborhoodUnit::query()
            ->join('hamlets', 'hamlets.id', '=', 'neighborhood_units.hamlet_id')
            ->select('hamlets.village_id', 'neighborhood_units.rw')
            ->distinct();

        $latestUpdate = collect([
            FamilyCard::query()->max('updated_at'),
            Resident::query()->max('updated_at'),
            NeighborhoodUnit::query()->max('updated_at'),
        ])->filter()->max();

        return [
            'updated_at' => $latestUpdate
                ? Carbon::parse($latestUpdate)->locale('id')->translatedFormat('j F Y')
                : 'Belum ada data',
            'items' => [
                ['value' => FamilyCard::query()->where('status', 'ACTIVE')->count(), 'label' => 'Kepala Keluarga'],
                ['value' => Resident::query()->where('verification_status', 'VERIFIED')->where('life_status', 'ALIVE')->count(), 'label' => 'Warga Terdaftar'],
                ['value' => NeighborhoodUnit::query()->count(), 'label' => 'RT'],
                ['value' => DB::query()->fromSub($registeredRws, 'registered_rws')->count(), 'label' => 'RW'],
            ],
        ];
    }
}
