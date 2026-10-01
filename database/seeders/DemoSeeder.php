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
            $this->call(ComplaintRoutingDemoSeeder::class);
        }
    }
}
