<?php

namespace Tests\Feature;

use App\Models\CustomaryLeader;
use App\Models\PoliticalParty;
use App\Models\PoliticalPartyCadre;
use App\Models\Resident;
use App\Models\User;
use App\Models\Village;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PoliticsAndCustomsReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_operator_can_print_full_and_filtered_pdf_reports(): void
    {
        $operator = $this->activate('operator_desa');
        $resident = Resident::query()
            ->where('village_id', $operator->scope_id)
            ->where('life_status', 'ALIVE')
            ->firstOrFail();

        $party = PoliticalParty::query()
            ->where('village_id', $operator->scope_id)
            ->firstOrFail();

        PoliticalPartyCadre::create([
            'village_id' => $operator->scope_id,
            'political_party_id' => $party->id,
            'resident_id' => $resident->id,
            'role' => 'KETUA',
            'kta_number' => 'KTA-TEST-01',
            'status' => 'ACTIVE',
            'created_by' => $operator->id,
            'updated_by' => $operator->id,
        ]);

        CustomaryLeader::create([
            'village_id' => $operator->scope_id,
            'resident_id' => $resident->id,
            'customary_institution' => 'Lembaga Adat Tobadak',
            'position' => 'KETUA_ADAT',
            'decree_number' => 'SK-ADAT/99/2026',
            'status' => 'ACTIVE',
            'created_by' => $operator->id,
            'updated_by' => $operator->id,
        ]);

        $this->get(route('politics-customs.report.print', ['section' => 'all']))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->get(route('politics-customs.report.print', ['section' => 'politics', 'party_id' => $party->id]))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->get(route('politics-customs.report.print', ['section' => 'customs', 'position' => 'KETUA_ADAT']))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_operator_can_download_csv_reports_with_masked_nik(): void
    {
        $operator = $this->activate('operator_desa');
        $resident = Resident::query()
            ->where('village_id', $operator->scope_id)
            ->where('life_status', 'ALIVE')
            ->firstOrFail();

        $party = PoliticalParty::query()
            ->where('village_id', $operator->scope_id)
            ->firstOrFail();

        PoliticalPartyCadre::create([
            'village_id' => $operator->scope_id,
            'political_party_id' => $party->id,
            'resident_id' => $resident->id,
            'role' => 'SEKRETARIS',
            'kta_number' => 'KTA-CSV-01',
            'status' => 'ACTIVE',
            'created_by' => $operator->id,
            'updated_by' => $operator->id,
        ]);

        CustomaryLeader::create([
            'village_id' => $operator->scope_id,
            'is_manual_entry' => true,
            'manual_name' => 'Tokoh Adat Uji',
            'manual_reason' => 'Warga luar desa sementara',
            'customary_institution' => 'Dewan Adat Nusantara',
            'position' => 'PEMANGKU_ADAT',
            'decree_number' => 'SK-ADAT/100/2026',
            'status' => 'ACTIVE',
            'created_by' => $operator->id,
            'updated_by' => $operator->id,
        ]);

        $response = $this->get(route('politics-customs.report.download', ['section' => 'all']));
        $response->assertOk();
        $content = $response->streamedContent();

        $this->assertStringContainsString('PARTAI POLITIK', $content);
        $this->assertStringContainsString('KADER & PENGURUS PARTAI POLITIK', $content);
        $this->assertStringContainsString('KETUA ADAT & PEMANGKU ADAT', $content);
        $this->assertStringContainsString($party->name, $content);
        $this->assertStringContainsString($resident->full_name, $content);
        $this->assertStringContainsString('Tokoh Adat Uji', $content);
        $this->assertStringNotContainsString($resident->nik, $content);
    }

    public function test_village_scope_blocks_other_village_report_access(): void
    {
        $operator = $this->activate('operator_desa');
        $otherVillage = Village::query()->where('id', '!=', $operator->scope_id)->firstOrFail();

        $this->get(route('politics-customs.report.print', ['village_id' => $otherVillage->id]))
            ->assertForbidden();

        $this->get(route('politics-customs.report.download', ['village_id' => $otherVillage->id]))
            ->assertForbidden();
    }

    public function test_citizen_cannot_access_politics_and_customs_reports(): void
    {
        $citizen = User::query()->where('role', 'citizen')->first();
        if (! $citizen) {
            $this->markTestSkipped('Tidak ada akun warga di seeder.');
        }

        $this->actingAs($citizen);
        $this->get(route('politics-customs.report.print'))->assertForbidden();
        $this->get(route('politics-customs.report.download'))->assertForbidden();
    }

    public function test_page_renders_report_output_buttons(): void
    {
        $this->activate('operator_desa');

        $this->get('/masyarakat/politik-adat-partisipasi')
            ->assertOk()
            ->assertSee('Cetak Laporan Lengkap (PDF)')
            ->assertSee('Unduh Lengkap (CSV)')
            ->assertSee('Cetak PDF')
            ->assertSee('Unduh CSV');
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
