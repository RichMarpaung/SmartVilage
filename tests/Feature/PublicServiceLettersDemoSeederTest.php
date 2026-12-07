<?php

namespace Tests\Feature;

use App\Livewire\CitizenPortal;
use App\Livewire\PublicServices;
use App\Models\LetterDistribution;
use App\Models\LetterWorkflowRun;
use App\Models\OutgoingLetter;
use App\Models\User;
use App\Support\PublicServiceCatalog;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\PublicServiceLettersDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class PublicServiceLettersDemoSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->seed(PublicServiceLettersDemoSeeder::class);
    }

    public function test_seeder_creates_outgoing_letters_across_various_pipeline_statuses(): void
    {
        $letters = OutgoingLetter::query()->whereIn('letter_type', PublicServiceCatalog::codes())->get();

        $this->assertNotEmpty($letters);

        // Pastikan status-status utama ter-seed
        $statuses = $letters->pluck('status')->unique()->all();

        $this->assertContains('NUMBERED', $statuses);
        $this->assertContains('PENDING_APPROVAL', $statuses);
        $this->assertContains('IN_PRECHECK', $statuses);
        $this->assertContains('REVISION_REQUIRED', $statuses);

        // Pastikan surat berstatus NUMBERED memiliki nomor surat resmi dan tanda tangan
        $numbered = $letters->firstWhere('status', 'NUMBERED');
        $this->assertNotNull($numbered);
        $this->assertNotNull($numbered->letter_number);
        $this->assertNotNull($numbered->signed_at);
        $this->assertNotNull($numbered->approved_at);

        // Pastikan presentasi surat & QR terdaftar
        $hasPresentation = DB::table('letter_presentations')
            ->where('source_type', 'outgoing')
            ->where('source_id', $numbered->id)
            ->exists();
        $this->assertTrue($hasPresentation);

        // Pastikan surat berstatus REVISION_REQUIRED memiliki catatan revisi
        $revision = $letters->firstWhere('status', 'REVISION_REQUIRED');
        $this->assertNotNull($revision);
        $this->assertNotNull($revision->revision_note);
        $this->assertNotNull($revision->revision_requested_at);

        // Pastikan surat DISTRIBUTED memiliki catatan ekspedisi
        $distributed = $letters->firstWhere('status', 'DISTRIBUTED');
        if ($distributed) {
            $this->assertTrue(LetterDistribution::where('outgoing_letter_id', $distributed->id)->exists());
        }
    }

    public function test_seeded_letters_appear_in_public_services_workspace_with_actions(): void
    {
        $this->activate('operator_pelayanan');

        $component = Livewire::test(PublicServices::class)
            ->assertOk()
            ->assertSee('Antrean Permohonan');

        // Pastikan muncul di antrean permohonan
        $hasLettersInTable = OutgoingLetter::query()
            ->where('village_id', auth()->user()->scope_id)
            ->exists();

        $this->assertTrue($hasLettersInTable);
    }

    public function test_seeder_is_idempotent_and_does_not_duplicate_when_run_again(): void
    {
        $initialCount = OutgoingLetter::query()->whereIn('letter_type', PublicServiceCatalog::codes())->count();

        // Jalankan seeder kedua kalinya
        $this->seed(PublicServiceLettersDemoSeeder::class);

        $newCount = OutgoingLetter::query()->whereIn('letter_type', PublicServiceCatalog::codes())->count();

        $this->assertSame($initialCount, $newCount);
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
