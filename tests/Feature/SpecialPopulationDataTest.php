<?php

namespace Tests\Feature;

use App\Actions\ManageSpecialPopulationRecord;
use App\Livewire\Dashboard;
use App\Livewire\SpecialPopulationData;
use App\Models\FamilyCard;
use App\Models\FamilySocioeconomicProfile;
use App\Models\Resident;
use App\Models\SpecialPopulationRecord;
use App\Models\User;
use App\Support\SensitiveData;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class SpecialPopulationDataTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_special_population_is_a_population_submodule(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $this->actingAs($operator);
        session(['smart_village_role' => 'village', 'smart_village_role_code' => 'operator_desa', 'smart_village_user_name' => $operator->name]);

        $this->assertTrue(Schema::hasTable('special_population_records'));
        $this->assertTrue(Schema::hasTable('family_socioeconomic_profiles'));
        $this->assertTrue(Schema::hasColumns('special_population_records', [
            'category', 'resident_id', 'family_card_id', 'classification', 'status',
            'verified_by', 'approved_by', 'valid_from', 'valid_until',
        ]));

        Livewire::test(Dashboard::class)
            ->assertSee('Data Khusus')
            ->call('showPage', 'population_special')
            ->assertSet('activePage', 'population_special')
            ->assertSee('Data Penduduk Khusus')
            ->assertSee('Penduduk Miskin')
            ->assertSee('Disabilitas')
            ->assertSee('Lansia');
    }

    public function test_poverty_data_follows_verification_and_determination_workflow(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $reviewer = User::query()->where('username', 'kasi_pemerintahan')->firstOrFail();
        $head = User::query()->where('username', 'kepala_desa')->firstOrFail();
        $card = FamilyCard::query()->where('number', '7312020101900000')->firstOrFail();
        $profile = FamilySocioeconomicProfile::query()->create([
            'family_card_id' => $card->id,
            'version' => 1,
            'assessed_at' => '2026-07-01',
            'valid_until' => '2027-07-01',
            'source' => 'Pendataan Desa',
            'enumerator_name' => $operator->name,
            'family_size' => 1,
            'monthly_income' => 1200000,
            'monthly_expense' => 1100000,
            'dwelling_status' => 'OWNED',
            'drinking_water_source' => 'PROTECTED_WELL',
            'sanitation' => 'PRIVATE',
            'electricity_source' => 'PLN_METER',
            'created_by' => $operator->id,
        ]);

        $this->actingAs($operator);
        Livewire::test(SpecialPopulationData::class)
            ->call('openCreate')
            ->call('selectSubject', $card->id)
            ->assertSet('form.family_socioeconomic_profile_id', $profile->id)
            ->assertSee('Data Dasar Keluarga terhubung')
            ->set('form.classification', 'POOR')
            ->set('form.source', 'Musyawarah Desa')
            ->set('form.reference_number', 'MD-2026-001')
            ->set('form.valid_from', '2026-01-01')
            ->set('form.valid_until', '2026-12-31')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('KK '.SensitiveData::maskIdentifier('7312020101900000'))
            ->assertDontSee('KK 7312020101900000');

        $record = SpecialPopulationRecord::query()->where('category', 'POVERTY')->firstOrFail();
        $this->assertSame('PENDING', $record->status);
        $this->assertSame($card->id, $record->family_card_id);
        $this->assertSame($profile->id, $record->family_socioeconomic_profile_id);
        $this->assertNull($record->resident_id);

        $this->actingAs($reviewer);
        Livewire::test(SpecialPopulationData::class)
            ->call('openReview', $record->uid)
            ->call('verify')
            ->assertHasNoErrors();
        $this->assertSame('VERIFIED', $record->fresh()->status);
        $this->assertSame($reviewer->id, $record->fresh()->verified_by);

        $this->actingAs($head);
        Livewire::test(SpecialPopulationData::class)
            ->call('openReview', $record->uid)
            ->call('approve')
            ->assertHasNoErrors();
        $this->assertSame('APPROVED', $record->fresh()->status);
        $this->assertSame($head->id, $record->fresh()->approved_by);
    }

    public function test_disability_is_linked_to_a_resident_and_supports_multiple_types(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $reviewer = User::query()->where('username', 'kasi_pemerintahan')->firstOrFail();
        $head = User::query()->where('username', 'kepala_desa')->firstOrFail();
        $resident = Resident::query()->where('nik', '7312020101900001')->firstOrFail();
        $workflow = app(ManageSpecialPopulationRecord::class);

        $physical = $workflow->submit($operator, $this->payload([
            'category' => 'DISABILITY',
            'resident_id' => $resident->id,
            'classification' => 'PHYSICAL',
            'severity' => 'MODERATE',
            'needs_companion' => true,
            'assistive_device' => 'Kursi roda',
        ]));
        $visual = $workflow->submit($operator, $this->payload([
            'category' => 'DISABILITY',
            'resident_id' => $resident->id,
            'classification' => 'VISUAL',
            'severity' => 'MILD',
        ]));

        $this->assertNotSame($physical->id, $visual->id);
        $this->assertCount(2, $resident->specialPopulationRecords()->where('category', 'DISABILITY')->get());

        $workflow->verify($reviewer, $physical);
        $workflow->approve($head, $physical);
        $this->assertTrue($resident->fresh()->has_disability);
    }

    public function test_elderly_eligibility_is_derived_from_birth_date(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $base = Resident::query()->where('nik', '7312020101900001')->firstOrFail();
        $elderly = $this->cloneResident($base, '7306010101500002', 'Warga Lansia', '1950-01-01');
        $underage = $this->cloneResident($base, '7306010101000003', 'Belum Lansia', '2000-01-01');
        $this->actingAs($operator);

        Livewire::test(SpecialPopulationData::class)
            ->call('selectCategory', 'ELDERLY')
            ->call('openCreate')
            ->set('subjectSearch', 'Warga Lansia')
            ->assertSee('Warga Lansia')
            ->call('selectSubject', $elderly->id)
            ->set('form.lives_alone', true)
            ->set('form.needs_home_visit', true)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('special_population_records', [
            'resident_id' => $elderly->id,
            'category' => 'ELDERLY',
            'lives_alone' => true,
            'needs_home_visit' => true,
        ]);

        Livewire::test(SpecialPopulationData::class)
            ->call('selectCategory', 'ELDERLY')
            ->call('openCreate')
            ->set('subjectSearch', 'Belum Lansia')
            ->assertDontSee('Belum Lansia');

        try {
            app(ManageSpecialPopulationRecord::class)->submit($operator, $this->payload([
                'category' => 'ELDERLY',
                'resident_id' => $underage->id,
                'classification' => 'ELDERLY_PROFILE',
                'severity' => null,
            ]));
            $this->fail('Penduduk yang belum memenuhi usia lansia seharusnya ditolak.');
        } catch (ValidationException $exception) {
            $this->assertSame('Penduduk belum memenuhi batas usia lansia.', $exception->validator->errors()->first('form.resident_id'));
        }
    }

    private function payload(array $overrides): array
    {
        return [
            'category' => 'DISABILITY',
            'resident_id' => null,
            'family_card_id' => null,
            'classification' => 'PHYSICAL',
            'severity' => 'MILD',
            'source' => 'Pendataan Desa',
            'reference_number' => null,
            'assessed_at' => '2026-07-17',
            'valid_from' => null,
            'valid_until' => null,
            'lives_alone' => false,
            'needs_companion' => false,
            'companion_name' => null,
            'assistive_device' => null,
            'accessibility_needs' => null,
            'mobility_condition' => null,
            'needs_home_visit' => false,
            'emergency_contact' => null,
            'notes' => null,
            ...$overrides,
        ];
    }

    private function cloneResident(Resident $base, string $nik, string $name, string $birthDate): Resident
    {
        $attributes = $base->getAttributes();
        unset($attributes['id'], $attributes['uid'], $attributes['created_at'], $attributes['updated_at'], $attributes['deleted_at']);

        return Resident::query()->create([
            ...$attributes,
            'nik' => $nik,
            'full_name' => $name,
            'birth_date' => $birthDate,
            'family_relationship' => 'OTHER',
        ]);
    }
}
