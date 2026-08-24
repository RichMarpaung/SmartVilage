<?php

namespace Tests\Feature;

use App\Livewire\Dashboard;
use App\Livewire\PopulationWorkflowInbox;
use App\Models\BirthRegistration;
use App\Models\FamilyCard;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PopulationWorkflowInboxTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_operator_sees_scoped_pending_work_in_unified_inbox(): void
    {
        $operator = $this->activate('operator_desa');
        $card = FamilyCard::query()->where('village_id', $operator->scope_id)->firstOrFail();
        $member = $card->members()->firstOrFail();
        BirthRegistration::query()->create([
            'registration_number' => 'LHR-INBOX-001', 'family_card_id' => $card->id, 'mother_resident_id' => $member->id, 'child_name' => 'Bayi Inbox',
            'gender' => 'FEMALE', 'birth_place' => 'Makassar', 'birth_date' => '2026-08-01', 'birth_time' => '10:00',
            'birth_order' => 1, 'religion' => 'ISLAM', 'reporter_name' => $operator->name, 'reporter_relationship' => 'PETUGAS', 'status' => 'PENDING', 'submitted_by' => $operator->id,
        ]);

        Livewire::test(PopulationWorkflowInbox::class)
            ->assertSee('Bayi Inbox')
            ->assertSee('Verifikasi data kelahiran')
            ->set('type', 'DEATH')
            ->assertDontSee('Bayi Inbox');
        Livewire::test(Dashboard::class)->call('showPage', 'population_inbox')->assertSet('activePage', 'population_inbox');
    }

    private function activate(string $username): User
    {
        $user = User::query()->where('username', $username)->firstOrFail();
        $this->actingAs($user);
        session(['smart_village_role' => 'village', 'smart_village_role_code' => $username, 'smart_village_user_id' => $user->id]);

        return $user;
    }
}
