<?php

namespace Tests\Feature;

use App\Models\Hamlet;
use App\Models\NeighborhoodUnit;
use App\Models\OutOfSchoolChild;
use App\Models\Resident;
use App\Models\User;
use App\Models\Village;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class OutOfSchoolChildrenReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_operator_can_print_ats_and_radar_pdf_reports(): void
    {
        $operator = $this->activate('operator_desa');
        $child = $this->createSchoolAgeResident((int) $operator->scope_id);

        OutOfSchoolChild::query()->create([
            'village_id' => $operator->scope_id,
            'resident_id' => $child->id,
            'category' => 'DROPPED_OUT',
            'education_level' => 'SD',
            'last_grade' => 'Kelas 4 SD (Tidak Tamat)',
            'reason' => 'ECONOMIC',
            'follow_up_status' => 'HOME_VISIT',
            'follow_up_plan' => 'RETURN_FORMAL',
            'assessed_at' => today()->format('Y-m-d'),
            'created_by' => $operator->id,
            'updated_by' => $operator->id,
        ]);

        $this->get(route('ats.report.print', ['section' => 'all']))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->get(route('ats.report.print', ['section' => 'ats_records', 'education_level' => 'SD']))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->get(route('ats.report.print', ['section' => 'radar']))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_operator_can_download_ats_csv_with_masked_nik(): void
    {
        $operator = $this->activate('operator_desa');
        $child = $this->createSchoolAgeResident((int) $operator->scope_id, 'Budi Anak Uji');

        OutOfSchoolChild::query()->create([
            'village_id' => $operator->scope_id,
            'resident_id' => $child->id,
            'category' => 'NEVER_SCHOOLED',
            'education_level' => 'SD',
            'last_grade' => 'Belum Pernah Masuk Sekolah',
            'reason' => 'DISTANCE',
            'follow_up_status' => 'IDENTIFIED',
            'follow_up_plan' => 'RETURN_FORMAL',
            'assessed_at' => today()->format('Y-m-d'),
            'created_by' => $operator->id,
            'updated_by' => $operator->id,
        ]);

        $response = $this->get(route('ats.report.download', ['section' => 'ats_records']));
        $response->assertOk();
        $content = $response->streamedContent();

        $this->assertStringContainsString('DATA ANAK TIDAK SEKOLAH (ATS)', $content);
        $this->assertStringContainsString('Budi Anak Uji', $content);
        $this->assertStringNotContainsString($child->nik, $content);
    }

    public function test_village_scope_blocks_other_village_ats_report(): void
    {
        $operator = $this->activate('operator_desa');
        $otherVillage = Village::query()->where('id', '!=', $operator->scope_id)->firstOrFail();

        $this->get(route('ats.report.print', ['village_id' => $otherVillage->id]))
            ->assertForbidden();

        $this->get(route('ats.report.download', ['village_id' => $otherVillage->id]))
            ->assertForbidden();
    }

    private function createSchoolAgeResident(int $villageId, string $name = 'Anak Uji ATS'): Resident
    {
        $hamlet = Hamlet::query()->where('village_id', $villageId)->firstOrFail();
        $rt = NeighborhoodUnit::query()->where('hamlet_id', $hamlet->id)->firstOrFail();

        return Resident::query()->create([
            'uid' => (string) Str::ulid(),
            'nik' => '731202010118'.random_int(1000, 9999),
            'family_card_number' => '7312020101900001',
            'full_name' => $name,
            'gender' => 'MALE',
            'birth_place' => 'Soppeng',
            'birth_date' => today()->subYears(10)->format('Y-m-d'),
            'religion' => 'ISLAM',
            'citizenship' => 'INDONESIAN_CITIZEN',
            'marital_status' => 'SINGLE',
            'family_relationship' => 'CHILD',
            'occupation' => 'Belum/Tidak Bekerja',
            'education' => 'NONE',
            'current_address' => $hamlet->name,
            'village_id' => $villageId,
            'hamlet_id' => $hamlet->id,
            'neighborhood_unit_id' => $rt->id,
            'resident_status' => 'PERMANENT',
            'life_status' => 'ALIVE',
            'father_name' => 'Ayah Uji',
            'mother_name' => 'Ibu Uji',
            'verification_status' => 'VERIFIED',
            'verified_at' => now(),
            'source_type' => 'MANUAL',
        ]);
    }

    private function activate(string $username): User
    {
        $user = User::query()->where('username', $username)->firstOrFail();
        $this->actingAs($user);
        session([
            'smart_village_role' => 'village',
            'smart_village_role_code' => $username,
            'smart_village_user_id' => $user->id,
            'smart_village_user_name' => $user->name,
        ]);

        return $user;
    }
}
