<?php

namespace Tests\Feature;

use App\Livewire\PopulationResidents;
use App\Models\FamilyCard;
use App\Models\Resident;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ResidentProfilePrintTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_resident_detail_shows_decile_badge_and_prints_profile_pdf(): void
    {
        $operator = User::where('username', 'operator_desa')->firstOrFail();
        $this->actingAs($operator);
        session([
            'smart_village_role' => 'village',
            'smart_village_role_code' => 'operator_desa',
            'smart_village_user_id' => $operator->id,
        ]);

        $resident = Resident::where('village_id', $operator->scope_id)
            ->where('life_status', 'ALIVE')
            ->firstOrFail();

        $card = FamilyCard::ensureForResident($resident);
        $resident->update(['family_card_id' => $card->id]);

        Livewire::test(PopulationResidents::class)
            ->call('openDetail', $resident->uid)
            ->assertSee('Desil Belum Tercatat')
            ->assertSee(route('residents.print-profile', $resident->uid));

        $card->decileRecords()->create([
            'value_type' => 'DECILE',
            'decile' => 2,
            'source_type' => 'DTSEN',
            'source_name' => 'DTSEN Kemensos',
            'source_period' => '2026-Q1',
            'reference_number' => 'REF-DESIL-001',
            'source_date' => now()->toDateString(),
            'evidence_path' => 'family-decile-evidence/sample.pdf',
            'evidence_original_name' => 'sample.pdf',
            'evidence_mime' => 'application/pdf',
            'evidence_size' => 1024,
            'evidence_checksum' => hash('sha256', 'sample'),
            'status' => 'VERIFIED',
            'recorded_by' => $operator->id,
            'recorded_at' => now(),
            'reviewed_by' => $operator->id,
            'reviewed_at' => now(),
        ]);

        Livewire::test(PopulationResidents::class)
            ->call('openDetail', $resident->uid)
            ->assertSee('Desil 2');

        $response = $this->get(route('residents.print-profile', $resident->uid));
        $response->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('content-type'));
    }

    public function test_operator_cannot_print_resident_from_other_village(): void
    {
        $operator = User::where('username', 'operator_desa')->firstOrFail();
        $this->actingAs($operator);
        session([
            'smart_village_role' => 'village',
            'smart_village_role_code' => 'operator_desa',
            'smart_village_user_id' => $operator->id,
        ]);

        $otherVillage = \App\Models\Village::where('id', '!=', $operator->scope_id)->firstOrFail();
        $template = Resident::where('village_id', $operator->scope_id)->firstOrFail();
        $otherResident = $template->replicate(['uid', 'nik']);
        $otherResident->uid = (string) \Illuminate\Support\Str::ulid();
        $otherResident->nik = '7606019999990001';
        $otherResident->village_id = $otherVillage->id;
        $otherResident->family_card_id = null;
        $otherResident->save();

        $this->get(route('residents.print-profile', $otherResident->uid))
            ->assertNotFound();
    }
}
