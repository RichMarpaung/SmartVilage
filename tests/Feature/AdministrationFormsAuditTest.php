<?php

namespace Tests\Feature;

use App\Livewire\DigitalArchives;
use App\Livewire\IncomingLetters;
use App\Livewire\OutgoingLetters;
use App\Livewire\VillageAgendas;
use App\Livewire\VillageAnnouncements;
use App\Models\DigitalArchive;
use App\Models\IncomingLetter;
use App\Models\OutgoingLetter;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageAgenda;
use App\Models\VillageAnnouncement;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AdministrationFormsAuditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('local');

        $admin = User::query()->where('username', 'super_admin')->firstOrFail();
        $this->actingAs($admin);
        session([
            'smart_village_role' => 'super-admin',
            'smart_village_role_code' => 'super_admin',
            'smart_village_user_id' => $admin->id,
            'smart_village_user_name' => $admin->name,
        ]);
    }

    public function test_super_admin_can_select_a_village_with_autocomplete_and_save_every_administration_form(): void
    {
        $village = Village::query()->where('name', 'Jampu')->firstOrFail();
        $responsible = User::query()->where('scope_type', 'village')->where('scope_id', $village->id)->where('is_active', true)->firstOrFail();

        Livewire::test(IncomingLetters::class)
            ->call('openCreate')
            ->set('villageSearch', 'Jampu')
            ->assertSee('Kode wilayah '.$village->code)
            ->call('selectVillage', $village->id)
            ->set('form.sender_name', 'Kantor Kecamatan')
            ->set('form.letter_date', '2026-08-26')
            ->set('form.received_date', '2026-08-27')
            ->set('form.subject', 'Undangan koordinasi')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('Surat masuk berhasil dicatat.');

        Livewire::test(OutgoingLetters::class)
            ->call('openCreate')
            ->set('villageSearch', 'Jampu')
            ->call('selectVillage', $village->id)
            ->assertSet('form.village_id', $village->id)
            ->set('form.recipient_name', 'Camat Liliraja')
            ->set('form.subject', 'Laporan kegiatan desa')
            ->set('form.body', 'Dengan hormat, berikut laporan kegiatan desa.')
            ->set('documentFile', UploadedFile::fake()->image('lampiran.png'))
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('Draft surat keluar berhasil dibuat.');

        Livewire::test(DigitalArchives::class)
            ->call('openCreate')
            ->set('villageSearch', 'Jampu')
            ->call('selectVillage', $village->id)
            ->set('form.title', 'Arsip Administrasi Desa')
            ->set('documentFile', UploadedFile::fake()->create('arsip.pdf', 32, 'application/pdf'))
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('Dokumen berhasil disimpan sebagai arsip digital.');

        Livewire::test(VillageAgendas::class)
            ->call('openCreate')
            ->set('ownerSearch', 'Jampu')
            ->call('selectOwner', $village->id)
            ->set('form.title', 'Rapat Administrasi Desa')
            ->set('form.starts_at', now()->addDay()->format('Y-m-d\TH:i'))
            ->set('form.responsible_user_id', $responsible->id)
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('Draft agenda berhasil dibuat.');

        Livewire::test(VillageAnnouncements::class)
            ->call('openCreate')
            ->set('villageSearch', 'Jampu')
            ->call('selectVillage', $village->id)
            ->set('form.title', 'Pelayanan Administrasi')
            ->set('form.content', 'Pelayanan administrasi dibuka pada hari kerja.')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('Draft pengumuman berhasil dibuat.');

        $this->assertSame($village->id, IncomingLetter::query()->sole()->village_id);
        $this->assertSame($village->id, OutgoingLetter::query()->sole()->village_id);
        $this->assertSame($village->id, DigitalArchive::query()->sole()->village_id);
        $this->assertSame($village->id, VillageAgenda::query()->sole()->village_id);
        $this->assertSame($village->id, VillageAnnouncement::query()->sole()->village_id);
    }
}
