<?php

namespace Tests\Feature;

use App\Models\FamilyCard;
use App\Models\Resident;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\OutOfSchoolChildrenDemoSeeder;
use Database\Seeders\PopulationFamilyDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PopulationFamilyDemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_at_least_five_complete_families_and_updates_existing_resident_photos(): void
    {
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
        $this->seed(OutOfSchoolChildrenDemoSeeder::class);
        $this->seed(PopulationFamilyDemoSeeder::class);

        $familyNumbers = [
            '7312021005180001',
            '7312021208160002',
            '7312021503140003',
            '7312022007190004',
            '7312022511150005',
        ];

        foreach ($familyNumbers as $number) {
            $card = FamilyCard::query()->where('number', $number)->with(['head', 'members'])->first();
            $this->assertNotNull($card);
            $this->assertNotNull($card->head);
            $this->assertSame('HEAD', $card->head->family_relationship);
            $this->assertTrue($card->members->contains('family_relationship', 'HEAD'));
            $this->assertTrue($card->members->contains('family_relationship', 'WIFE'));
            $this->assertTrue($card->members->contains('family_relationship', 'CHILD'));
        }

        // Verify existing residents (Penduduk Contoh Jampu & ATS demo children) also received photos
        $existingSample = Resident::query()->where('nik', '7312020101900001')->firstOrFail();
        $this->assertNotNull($existingSample->photo_path);
        Storage::disk('local')->assertExists($existingSample->photo_path);

        $allResidents = Resident::withTrashed()->get();
        $this->assertGreaterThanOrEqual(22, $allResidents->count());
        foreach ($allResidents as $resident) {
            $this->assertNotNull($resident->photo_path, "Foto belum terisi untuk {$resident->full_name}");
            Storage::disk('local')->assertExists($resident->photo_path);
        }

        // Verify resident photo endpoint serves the seeded photo successfully
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $this->actingAs($operator)
            ->get(route('residents.photo', $existingSample->uid))
            ->assertOk();
    }
}
