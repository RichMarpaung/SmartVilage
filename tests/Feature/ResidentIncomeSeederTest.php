<?php

namespace Tests\Feature;

use App\Models\FamilyCard;
use App\Models\FamilyDecileRecord;
use App\Models\FamilyResilienceRecord;
use App\Models\FamilySocioeconomicProfile;
use App\Models\Resident;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\OutOfSchoolChildrenDemoSeeder;
use Database\Seeders\PopulationFamilyDemoSeeder;
use Database\Seeders\ResidentIncomeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ResidentIncomeSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
        $this->seed(OutOfSchoolChildrenDemoSeeder::class);
        $this->seed(PopulationFamilyDemoSeeder::class);
    }

    public function test_resident_income_seeder_populates_incomes_ddk_and_deciles(): void
    {
        // Jalankan seeder
        $this->seed(ResidentIncomeSeeder::class);

        // Verifikasi penduduk memiliki data pendapatan dan status pekerjaan
        $totalResidents = Resident::query()->count();
        $this->assertGreaterThan(5, $totalResidents);

        $residentsWithIncome = Resident::query()->whereNotNull('monthly_income')->count();
        $this->assertSame($totalResidents, $residentsWithIncome);

        $residentsWithStatus = Resident::query()->whereNotNull('employment_status')->count();
        $this->assertSame($totalResidents, $residentsWithStatus);

        // Verifikasi profil sosial ekonomi keluarga (DDK)
        $totalFamilies = FamilyCard::query()->count();
        $this->assertGreaterThan(1, $totalFamilies);

        $totalProfiles = FamilySocioeconomicProfile::query()->count();
        $this->assertSame($totalFamilies, $totalProfiles);

        $sampleProfile = FamilySocioeconomicProfile::query()->first();
        $this->assertNotNull($sampleProfile);
        $this->assertGreaterThan(0, $sampleProfile->monthly_income);
        $this->assertGreaterThan(0, $sampleProfile->monthly_expense);
        $this->assertContains($sampleProfile->welfare_category, [
            'PRA_SEJAHTERA',
            'SEJAHTERA_I',
            'SEJAHTERA_II',
            'SEJAHTERA_III',
            'SEJAHTERA_III_PLUS',
        ]);

        // Verifikasi catatan desil P3KE
        $totalDeciles = FamilyDecileRecord::query()->where('source_period', '2026')->count();
        $this->assertSame($totalFamilies, $totalDeciles);

        $sampleDecile = FamilyDecileRecord::query()->first();
        $this->assertNotNull($sampleDecile);
        $this->assertSame('DECILE', $sampleDecile->value_type);
        $this->assertSame('VERIFIED', $sampleDecile->status);
        $this->assertGreaterThanOrEqual(1, $sampleDecile->decile);
        $this->assertLessThanOrEqual(10, $sampleDecile->decile);

        // Verifikasi ketahanan keluarga
        $totalResilience = FamilyResilienceRecord::query()->count();
        $this->assertSame($totalFamilies, $totalResilience);
    }

    public function test_resident_income_seeder_is_idempotent(): void
    {
        // Eksekusi pertama
        $this->seed(ResidentIncomeSeeder::class);

        $countResidents = Resident::query()->whereNotNull('monthly_income')->count();
        $countProfiles = FamilySocioeconomicProfile::query()->count();
        $countDeciles = FamilyDecileRecord::query()->count();
        $countResilience = FamilyResilienceRecord::query()->count();

        // Eksekusi kedua
        $this->seed(ResidentIncomeSeeder::class);

        $this->assertSame($countResidents, Resident::query()->whereNotNull('monthly_income')->count());
        $this->assertSame($countProfiles, FamilySocioeconomicProfile::query()->count());
        $this->assertSame($countDeciles, FamilyDecileRecord::query()->count());
        $this->assertSame($countResilience, FamilyResilienceRecord::query()->count());
    }

    public function test_welfare_and_decile_distribution_has_prasejahtera_and_sejahtera(): void
    {
        $this->seed(ResidentIncomeSeeder::class);

        // Pastikan ada representasi keluarga Pra-Sejahtera dan Sejahtera
        $praSejahteraCount = FamilySocioeconomicProfile::query()->where('welfare_category', 'PRA_SEJAHTERA')->count();
        $sejahteraCount = FamilySocioeconomicProfile::query()->where('welfare_category', '!=', 'PRA_SEJAHTERA')->count();

        $this->assertGreaterThan(0, $praSejahteraCount, 'Harus ada keluarga dengan kategori PRA_SEJAHTERA.');
        $this->assertGreaterThan(0, $sejahteraCount, 'Harus ada keluarga dengan kategori SEJAHTERA.');

        // Pastikan ada desil 1-2 (prioritas bansos kemiskinan ekstrem)
        $lowDecileCount = FamilyDecileRecord::query()->whereIn('decile', [1, 2])->count();
        $this->assertGreaterThan(0, $lowDecileCount, 'Harus ada keluarga di desil 1-2 untuk penerima bansos.');
    }
}
