<?php

namespace Tests\Feature;

use App\Models\OutgoingLetter;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\PublicServiceLettersDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
        $response->assertSee($letter->letter_number);
        $response->assertSee('WITA');
        if ($letter->resident) {
            $response->assertSee($letter->resident->name);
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
}
