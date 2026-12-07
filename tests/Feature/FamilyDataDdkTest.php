<?php

namespace Tests\Feature;

use App\Actions\ImportFamilyData;
use App\Livewire\FamilyCards;
use App\Models\FamilyCard;
use App\Models\FamilyPlanningRecord;
use App\Models\FamilyResilienceRecord;
use App\Models\Resident;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class FamilyDataDdkTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_can_download_family_import_template(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $response = $this->actingAs($operator)->get(route('family-cards.import-template'));

        $response->assertOk();
        $this->assertTrue(str_contains($response->headers->get('content-disposition', ''), 'template-impor-data-dasar-keluarga.xlsx'));
    }

    public function test_can_print_family_profile_pdf(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $card = FamilyCard::query()->firstOrFail();

        $response = $this->actingAs($operator)->get(route('family-cards.print-profile', $card->uid));

        $response->assertOk();
        $this->assertEquals('application/pdf', $response->headers->get('content-type'));
    }

    public function test_livewire_can_save_kb_and_resilience_records(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $card = FamilyCard::query()->firstOrFail();

        $this->actingAs($operator);
        session([
            'smart_village_role' => 'village',
            'smart_village_role_code' => 'operator_desa',
            'smart_village_user_name' => $operator->name,
        ]);

        Livewire::test(FamilyCards::class)
            ->call('openDetail', $card->uid)
            ->assertSet('detailUid', $card->uid)
            ->call('openKbModal')
            ->assertSet('kbModalOpen', true)
            ->set('kbForm.is_pus', true)
            ->set('kbForm.is_acceptor', true)
            ->set('kbForm.contraceptive_type', 'IUD')
            ->set('kbForm.service_date', '2026-05-10')
            ->set('kbForm.service_place', 'Puskesmas Mateng')
            ->set('kbForm.living_children_count', 2)
            ->set('kbForm.deceased_children_count', 0)
            ->set('kbForm.first_marriage_age', 22)
            ->set('kbForm.assessed_at', '2026-05-15')
            ->set('kbForm.notes', 'Akseptor aktif IUD 5 tahun.')
            ->call('saveKb')
            ->assertSet('kbModalOpen', false)
            ->assertHasNoErrors();

        $this->assertDatabaseHas('family_planning_records', [
            'family_card_id' => $card->id,
            'contraceptive_type' => 'IUD',
            'living_children_count' => 2,
        ]);

        Livewire::test(FamilyCards::class)
            ->call('openDetail', $card->uid)
            ->call('openResilienceModal')
            ->assertSet('resilienceModalOpen', true)
            ->set('resilienceForm.welfare_category', 'SEJAHTERA_II')
            ->set('resilienceForm.joins_bkb', true)
            ->set('resilienceForm.joins_bkr', false)
            ->set('resilienceForm.joins_bkl', false)
            ->set('resilienceForm.joins_uppka', true)
            ->set('resilienceForm.joins_pik_r', false)
            ->set('resilienceForm.economic_resilience_status', 'BAIK')
            ->set('resilienceForm.social_resilience_status', 'BAIK')
            ->set('resilienceForm.psychological_resilience_status', 'BAIK')
            ->set('resilienceForm.environmental_resilience_status', 'CUKUP')
            ->set('resilienceForm.assessed_at', '2026-05-15')
            ->set('resilienceForm.resilience_notes', 'Keluarga harmonis dan aktif kegiatan desa.')
            ->call('saveResilience')
            ->assertSet('resilienceModalOpen', false)
            ->assertHasNoErrors();

        $this->assertDatabaseHas('family_resilience_records', [
            'family_card_id' => $card->id,
            'welfare_category' => 'SEJAHTERA_II',
            'joins_bkb' => true,
            'joins_uppka' => true,
        ]);
    }
}
