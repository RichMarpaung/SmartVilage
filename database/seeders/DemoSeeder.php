<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use RuntimeException;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException('DemoSeeder tidak boleh dijalankan di lingkungan production.');
        }

        $this->call([
            ResidentSeeder::class,
            UserSeeder::class,
        ]);

        if (app()->environment('local')) {
            $this->call([
                ComplaintRoutingDemoSeeder::class,
                OutOfSchoolChildrenDemoSeeder::class,
                PopulationFamilyDemoSeeder::class,
                ComplaintDemoSeeder::class,
                MamujuTengahVillageSeeder::class,
                HamletGeometrySeeder::class,
                MamujuTengahFamilyDemoSeeder::class,
                ResidentIncomeSeeder::class,
                MamujuTengahOpdSeeder::class,
                MamujuTengahVillageAccountSeeder::class,
                MamujuTengahComplaintDemoSeeder::class,
                SocialAssistanceDemoSeeder::class,
                PublicServiceLettersDemoSeeder::class,
                PopulationStatusDemoSeeder::class,
                ApbdesDemoSeeder::class,
            ]);
        }
    }
}
