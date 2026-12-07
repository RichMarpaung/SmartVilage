<?php

namespace Database\Seeders;

use App\Actions\ManageBumdesTransaction;
use App\Models\Bumdes;
use App\Models\BumdesAsset;
use App\Models\BumdesCashAccount;
use App\Models\BumdesParty;
use App\Models\BumdesProduct;
use App\Models\BumdesUnit;
use App\Models\Resident;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageOrganization;
use Illuminate\Database\Seeder;

class BumdesDemoSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()
            ->where('is_active', true)
            ->whereHas('roles', fn ($q) => $q->where('code', 'super_admin'))
            ->first()
            ?? User::query()->where('is_active', true)->first();

        if (! $admin) {
            return;
        }

        $txManager = app(ManageBumdesTransaction::class);

        $specs = [
            'Tobadak' => [
                'name' => 'BUMDes Tunas Mandiri Tobadak',
                'reg' => 'AHU-004182.AH.01.33.TAHUN 2023',
                'perdes' => 'Perdes Tobadak No. 04 Tahun 2023',
                'address' => 'Jl. Poros Desa Tobadak, Kec. Tobadak',
                'phone' => '081244558801',
                'email' => 'bumdes.tobadak@matakuaat.desa.id',
                'bank' => ['name' => 'Bank Sulbar BUMDes Tobadak', 'bank_name' => 'Bank Sulselbar', 'acc' => '076-201-000182-1'],
                'units' => [
                    ['code' => 'TOKO-TBD', 'name' => 'Gerai Tani & Sembako Tobadak', 'type' => 'PERDAGANGAN'],
                    ['code' => 'AIR-TBD', 'name' => 'Unit Air Bersih Desa', 'type' => 'AIR_BERSIH'],
                ],
                'products' => [
                    ['unit' => 'TOKO-TBD', 'code' => 'BMD-TBD-01', 'name' => 'Beras Premium Lokal 10 kg', 'type' => 'GOODS', 'cat' => 'Pangan Pokok', 'u' => 'karung', 'buy' => 118000, 'sell' => 135000, 'min' => 10, 'stock' => 45],
                    ['unit' => 'TOKO-TBD', 'code' => 'BMD-TBD-02', 'name' => 'Pupuk NPK Phonska Non-Subsidi 25 kg', 'type' => 'GOODS', 'cat' => 'Sarana Tani', 'u' => 'zak', 'buy' => 165000, 'sell' => 185000, 'min' => 5, 'stock' => 28],
                    ['unit' => 'AIR-TBD', 'code' => 'BMD-TBD-03', 'name' => 'Layanan Air Bersih Rumah Tangga', 'type' => 'SERVICE', 'cat' => 'Utilitas Desa', 'u' => 'bulan', 'buy' => 0, 'sell' => 35000, 'min' => 0, 'stock' => 0],
                ],
                'asset' => ['code' => 'AST-BMD-TBD-01', 'name' => 'Mobil Pickup Operasional Gerai', 'val' => 125000000, 'loc' => 'Garasi Kantor BUMDes Tobadak'],
                'capital' => 50000000,
                'expense' => 2400000,
                'pades' => 3500000,
            ],
            'Topoyo' => [
                'name' => 'BUMDes Maju Bersama Topoyo',
                'reg' => 'AHU-005219.AH.01.33.TAHUN 2022',
                'perdes' => 'Perdes Topoyo No. 02 Tahun 2022',
                'address' => 'Jl. Trans Sulawesi, Desa Topoyo, Kec. Topoyo',
                'phone' => '081355669902',
                'email' => 'bumdes.topoyo@matakuaat.desa.id',
                'bank' => ['name' => 'Bank BRI Unit Topoyo', 'bank_name' => 'BRI', 'acc' => '4912-01-008911-53-1'],
                'units' => [
                    ['code' => 'BUMI-TPY', 'name' => 'Sentra Hasil Bumi Topoyo', 'type' => 'PERTANIAN'],
                    ['code' => 'SEWA-TPY', 'name' => 'Jasa Sewa Tenda & Alsintan', 'type' => 'PENYEWAAN'],
                ],
                'products' => [
                    ['unit' => 'BUMI-TPY', 'code' => 'BMD-TPY-01', 'name' => 'Biji Kakao Fermentasi Kering', 'type' => 'GOODS', 'cat' => 'Komoditas Ekspor', 'u' => 'kg', 'buy' => 42000, 'sell' => 52000, 'min' => 50, 'stock' => 240],
                    ['unit' => 'SEWA-TPY', 'code' => 'BMD-TPY-02', 'name' => 'Sewa Hand Tractor (Per Hari)', 'type' => 'SERVICE', 'cat' => 'Alsintan Desa', 'u' => 'hari', 'buy' => 0, 'sell' => 250000, 'min' => 0, 'stock' => 0],
                ],
                'asset' => ['code' => 'AST-BMD-TPY-01', 'name' => 'Gudang Pengeringan & Timbangan Digital', 'val' => 85000000, 'loc' => 'Kompleks Pasar Desa Topoyo'],
                'capital' => 45000000,
                'expense' => 1950000,
                'pades' => 2800000,
            ],
        ];

        foreach ($specs as $villageName => $spec) {
            $village = Village::query()->where('name', $villageName)->first();
            if (! $village) {
                continue;
            }

            $org = VillageOrganization::query()->firstOrCreate(
                ['village_id' => $village->id, 'type' => 'BUMDES'],
                [
                    'name' => $spec['name'],
                    'legal_basis_number' => $spec['perdes'],
                    'established_at' => now()->subYears(2)->toDateString(),
                    'is_active' => true,
                ]
            );

            $bumdes = Bumdes::query()->updateOrCreate(
                ['village_id' => $village->id],
                [
                    'village_organization_id' => $org->id,
                    'name' => $spec['name'],
                    'registration_number' => $spec['reg'],
                    'legal_basis_number' => $spec['perdes'],
                    'established_at' => now()->subYears(2)->toDateString(),
                    'address' => $spec['address'],
                    'phone' => $spec['phone'],
                    'email' => $spec['email'],
                    'status' => 'ACTIVE',
                ]
            );

            $cashMain = BumdesCashAccount::query()->firstOrCreate(
                ['bumdes_id' => $bumdes->id, 'name' => 'Kas Utama'],
                ['type' => 'CASH', 'is_active' => true]
            );
            $bank = BumdesCashAccount::query()->firstOrCreate(
                ['bumdes_id' => $bumdes->id, 'name' => $spec['bank']['name']],
                ['type' => 'BANK', 'bank_name' => $spec['bank']['bank_name'], 'account_number' => $spec['bank']['acc'], 'is_active' => true]
            );

            $managerResident = Resident::query()->where('village_id', $village->id)->first();
            $units = [];
            foreach ($spec['units'] as $u) {
                $units[$u['code']] = BumdesUnit::query()->firstOrCreate(
                    ['bumdes_id' => $bumdes->id, 'code' => $u['code']],
                    [
                        'name' => $u['name'],
                        'business_type' => $u['type'],
                        'manager_resident_id' => $managerResident?->id,
                        'is_active' => true,
                    ]
                );
            }

            $customer = BumdesParty::query()->firstOrCreate(
                ['bumdes_id' => $bumdes->id, 'type' => 'CUSTOMER', 'name' => 'Pelanggan Umum '.$villageName],
                ['phone' => '081200001111', 'address' => 'Desa '.$villageName, 'manual_reason' => 'Pelanggan ritel harian desa', 'is_active' => true]
            );
            $supplier = BumdesParty::query()->firstOrCreate(
                ['bumdes_id' => $bumdes->id, 'type' => 'SUPPLIER', 'name' => 'Mitra Tani & Distributor '.$villageName],
                ['phone' => '081300002222', 'address' => 'Kab. Mamuju Tengah', 'manual_reason' => 'Pemasok utama komoditas desa', 'is_active' => true]
            );

            $createdProducts = [];
            foreach ($spec['products'] as $p) {
                $createdProducts[] = BumdesProduct::query()->firstOrCreate(
                    ['bumdes_id' => $bumdes->id, 'code' => $p['code']],
                    [
                        'bumdes_unit_id' => $units[$p['unit']]->id,
                        'name' => $p['name'],
                        'type' => $p['type'],
                        'category' => $p['cat'],
                        'unit' => $p['u'],
                        'purchase_price' => $p['buy'],
                        'selling_price' => $p['sell'],
                        'minimum_stock' => $p['min'],
                        'current_stock' => $p['stock'],
                        'is_active' => true,
                    ]
                );
            }

            BumdesAsset::query()->firstOrCreate(
                ['bumdes_id' => $bumdes->id, 'code' => $spec['asset']['code']],
                [
                    'bumdes_unit_id' => collect($units)->first()?->id,
                    'name' => $spec['asset']['name'],
                    'ownership' => 'BUMDES',
                    'acquired_at' => now()->subYear()->toDateString(),
                    'acquisition_value' => $spec['asset']['val'],
                    'location' => $spec['asset']['loc'],
                    'condition' => 'GOOD',
                    'person_in_charge' => $managerResident?->full_name ?? 'Direktur BUMDes',
                ]
            );

            if ($bumdes->transactions()->count() === 0) {
                $firstGoods = collect($createdProducts)->firstWhere('type', 'GOODS');
                $firstUnit = collect($units)->first();

                $cap = $txManager->create($admin, $bumdes, [
                    'type' => 'CAPITAL',
                    'bumdes_unit_id' => $firstUnit?->id,
                    'bumdes_cash_account_id' => $bank->id,
                    'transaction_date' => now()->startOfMonth()->toDateString(),
                    'description' => 'Penyertaan modal awal APBDes Tahun '.now()->year,
                    'amount' => $spec['capital'],
                    'paid_amount' => $spec['capital'],
                    'village_reference_number' => 'SP2D-BMD-'.now()->year,
                ]);
                $txManager->post($admin, $cap);

                if ($firstGoods) {
                    $sale = $txManager->create($admin, $bumdes, [
                        'type' => 'SALE',
                        'bumdes_unit_id' => $firstGoods->bumdes_unit_id,
                        'bumdes_party_id' => $customer->id,
                        'bumdes_cash_account_id' => $cashMain->id,
                        'transaction_date' => now()->subDays(4)->toDateString(),
                        'due_date' => now()->addDays(10)->toDateString(),
                        'description' => 'Penjualan ritel '.$firstGoods->name,
                        'paid_amount' => 5 * (float) $firstGoods->selling_price,
                    ], [
                        ['bumdes_product_id' => $firstGoods->id, 'quantity' => 5, 'unit_price' => (float) $firstGoods->selling_price],
                    ]);
                    $txManager->post($admin, $sale);
                }

                $exp = $txManager->create($admin, $bumdes, [
                    'type' => 'EXPENSE',
                    'bumdes_unit_id' => $firstUnit?->id,
                    'bumdes_cash_account_id' => $cashMain->id,
                    'transaction_date' => now()->subDays(2)->toDateString(),
                    'description' => 'Biaya operasional & pemeliharaan unit usaha',
                    'amount' => $spec['expense'],
                    'paid_amount' => $spec['expense'],
                ]);
                $txManager->post($admin, $exp);

                $pades = $txManager->create($admin, $bumdes, [
                    'type' => 'PADES',
                    'bumdes_unit_id' => $firstUnit?->id,
                    'bumdes_cash_account_id' => $bank->id,
                    'transaction_date' => now()->subDay()->toDateString(),
                    'description' => 'Setoran kontribusi PADes ke Rekening Kas Desa',
                    'amount' => $spec['pades'],
                    'paid_amount' => $spec['pades'],
                    'village_reference_number' => 'STS-PADES-'.now()->year,
                ]);
                $txManager->post($admin, $pades);
            }
        }
    }
}
