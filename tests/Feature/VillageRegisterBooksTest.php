<?php

namespace Tests\Feature;

use App\Livewire\VillageBooksWorkspace;
use App\Livewire\VillageRegisterBooks;
use App\Models\User;
use App\Models\VillageRegisterEntry;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class VillageRegisterBooksTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_missing_village_books_are_available_in_buku_desa_and_support_crud_and_pdf_print(): void
    {
        $user = $this->activate('operator_desa', 'village');

        $this->get('/buku-desa')
            ->assertOk()
            ->assertSee('Buku RAB, Kas Pembantu &amp; Aset', false)
            ->assertSee('Buku Administrasi Pembangunan')
            ->assertSee('Buku Administrasi BPD')
            ->assertSee('Register Pelayanan &amp; Operasional', false)
            ->assertSee('Buku Register NTCR Desa');

        Livewire::test(VillageBooksWorkspace::class)
            ->call('openBook', 'service_register_books')
            ->assertSee('Buku Tamu Desa (F07)');

        Livewire::test(VillageRegisterBooks::class, ['groupKey' => 'development_books'])
            ->assertSet('activeBook', 'D1_RKPDES')
            ->call('openCreate')
            ->set('form.entry_number', 'RKP-01/2026')
            ->set('form.title', 'Pembangunan Drainase Dusun Induk')
            ->set('form.subject_name', 'TPK Desa / Dana Desa')
            ->set('form.amount', '45000000')
            ->set('form.status', 'PLANNED')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('Pembangunan Drainase Dusun Induk')
            ->call('switchBook', 'D7_MUSRENBANG')
            ->assertSet('activeBook', 'D7_MUSRENBANG');

        $entry = VillageRegisterEntry::query()->where('entry_number', 'RKP-01/2026')->firstOrFail();

        $this->get(route('village-register-books.print', [
            'book' => 'D1_RKPDES',
            'village_id' => $user->scope_id,
            'year' => (int) now()->year,
        ]))->assertOk()->assertHeader('content-type', 'application/pdf');

        Livewire::test(VillageBooksWorkspace::class)
            ->call('openBook', 'service_register_books')
            ->assertSee('Buku Tamu Desa (F07)');

        Livewire::test(VillageRegisterBooks::class, ['groupKey' => 'development_books'])
            ->call('showDetail', $entry->uid)
            ->assertSee('Pembangunan Drainase Dusun Induk')
            ->call('deleteEntry', $entry->uid)
            ->assertDontSee('Pembangunan Drainase Dusun Induk');
    }

    private function activate(string $username, string $portalRole): User
    {
        $user = User::query()->where('username', $username)->firstOrFail();
        $this->actingAs($user);
        session([
            'smart_village_role' => $portalRole,
            'smart_village_role_code' => $username,
            'smart_village_user_id' => $user->id,
            'smart_village_user_name' => $user->name,
        ]);

        return $user;
    }
}
