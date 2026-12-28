<?php

namespace Tests\Feature;

use App\Livewire\ScanLetter;
use App\Models\OutgoingLetter;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\PublicServiceLettersDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class VerifyLetterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->seed(PublicServiceLettersDemoSeeder::class);
    }

    public function test_can_verify_signed_outgoing_letter(): void
    {
        $letter = OutgoingLetter::where('status', 'NUMBERED')->firstOrFail();

        $response = $this->get(route('public-services.verify-letter', ['uid' => $letter->uid]));

        $response->assertOk();
        $response->assertSee('Surat Resmi Terverifikasi');
        $response->assertSee('benar berasal dan diterbitkan secara resmi', false);
        $response->assertSee('Smart Village');
        $response->assertSee('Detail Surat');
        $response->assertSee($letter->letter_number);
        $response->assertSee('WITA');
        $response->assertDontSee(route('outgoing-letters.print', $letter->uid));
        if ($letter->body) {
            $response->assertDontSee($letter->body);
        }
        if ($letter->resident) {
            $response->assertSee($letter->resident->full_name);
        }
    }

    public function test_unverified_status_for_pending_letter(): void
    {
        $letter = OutgoingLetter::where('status', 'PENDING_APPROVAL')->firstOrFail();

        $response = $this->get(route('public-services.verify-letter', ['uid' => $letter->uid]));

        $response->assertOk();
        $response->assertSee('Dokumen Belum Disahkan');
    }

    public function test_returns_404_for_unknown_letter_uid(): void
    {
        $response = $this->get(route('public-services.verify-letter', ['uid' => 'unknown-uid-999']));
        $response->assertNotFound();
    }

    public function test_operator_can_access_scan_letter_menu_and_verify_by_url_or_number(): void
    {
        $operator = User::query()->where('username', 'operator_pelayanan')->firstOrFail();
        $this->actingAs($operator);
        session([
            'smart_village_role' => 'village',
            'smart_village_role_code' => 'operator_pelayanan',
            'smart_village_user_id' => $operator->id,
            'smart_village_user_name' => $operator->name,
        ]);

        $this->get('/pelayanan-publik/scan-surat')
            ->assertOk()
            ->assertSee('Scan &amp; Verifikasi Surat', false)
            ->assertSee('Scan dari Screenshot / Gambar');

        $letter = OutgoingLetter::where('status', 'NUMBERED')->firstOrFail();
        $verifyUrl = route('public-services.verify-letter', ['uid' => $letter->uid]);

        Livewire::test(ScanLetter::class)
            ->set('query', $verifyUrl)
            ->call('verifyInput')
            ->assertRedirect($verifyUrl);

        Livewire::test(ScanLetter::class)
            ->set('query', $letter->letter_number)
            ->call('verifyInput')
            ->assertRedirect($verifyUrl);

        Livewire::test(ScanLetter::class)
            ->set('query', 'TIDAK-ADA-999')
            ->call('verifyInput')
            ->assertSee('Surat tidak ditemukan pada sistem Smart Village');
    }
}
