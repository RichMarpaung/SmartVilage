<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RegionSeeder::class,
            LocalAreaSeeder::class,
            RolePermissionSeeder::class,
            ComplaintAgencyRoleSeeder::class,
            MasterDataSeeder::class,
            ComplaintInstitutionSeeder::class,
            VillageRevenueTypeSettingSeeder::class,
            FisheryMasterDataSeeder::class,
            UmkmMasterDataSeeder::class,
            TourismMasterDataSeeder::class,
            StuntingPermissionSeeder::class,
            HealthOperatorRoleSeeder::class,
        ]);

        if (app()->environment(['local', 'testing'])) {
            $this->call(DemoSeeder::class);
        }

        $this->call(PoliticalPartySeeder::class);
    }
}
