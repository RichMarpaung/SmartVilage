<?php

namespace Tests\Feature;

use App\Actions\RecordFamilyCardLocation;
use App\Livewire\PopulationGis;
use App\Models\FamilyCard;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class PopulationGisTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_operator_records_versioned_private_family_location(): void
    {
        $operator = $this->activate('operator_desa');
        $card = FamilyCard::query()->where('village_id', $operator->scope_id)->firstOrFail();
        $recorder = app(RecordFamilyCardLocation::class);
        $old = $recorder->handle($operator, $card, ['latitude' => -5.147665, 'longitude' => 119.432732]);
        $old->update(['accuracy_meters' => 8, 'privacy_consent_reference' => 'REFERENSI-LAMA']);
        $recorder->handle($operator, $card, ['latitude' => -5.147700, 'longitude' => 119.432800]);

        $this->assertSame(2, $card->locations()->count());
        $this->assertSame(1, $card->locations()->where('is_current', true)->count());
        $this->assertSame('REFERENSI-LAMA', $old->fresh()->privacy_consent_reference);
        $this->assertDatabaseHas('user_activity_logs', ['action' => 'FAMILY_CARD_LOCATION_RECORDED']);
        Livewire::test(PopulationGis::class)
            ->assertSee('Titik hanya dapat dilihat petugas berizin dan tidak dipublikasikan.')
            ->assertSee('Status lokasi')
            ->call('openForm', $card->uid)
            ->assertSee('Peta dasar berasal dari OpenStreetMap')
            ->assertDontSee('Akurasi (meter)')
            ->assertDontSee('Referensi persetujuan privasi')
            ->assertDontSee('REFERENSI-LAMA');
    }

    public function test_operator_can_save_coordinates_from_the_livewire_form(): void
    {
        $operator = $this->activate('operator_desa');
        $card = FamilyCard::query()->where('village_id', $operator->scope_id)->firstOrFail();

        Livewire::test(PopulationGis::class)
            ->call('openForm', $card->uid)
            ->set('form.latitude', '-5.1476650')
            ->set('form.longitude', '119.4327320')
            ->set('form.notes', 'Dipilih melalui peta.')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('formOpen', false)
            ->assertSee('Koordinat baru tersimpan.');

        $this->assertDatabaseHas('family_card_locations', [
            'family_card_id' => $card->id,
            'privacy_consent_reference' => null,
            'accuracy_meters' => null,
            'is_current' => true,
        ]);
        $this->assertNotEmpty(config('administration.maps.tile_url'));
    }

    public function test_role_without_gis_permission_cannot_record_coordinates(): void
    {
        $petugas = $this->activate('petugas_loket');
        $card = FamilyCard::query()->firstOrFail();

        $this->expectException(HttpException::class);
        app(RecordFamilyCardLocation::class)->handle($petugas, $card, ['latitude' => -5, 'longitude' => 119, 'privacy_consent_reference' => 'X']);
    }

    private function activate(string $username): User
    {
        $user = User::query()->where('username', $username)->firstOrFail();
        $this->actingAs($user);
        session(['smart_village_role' => 'village', 'smart_village_role_code' => $username, 'smart_village_user_id' => $user->id]);

        return $user;
    }
}
