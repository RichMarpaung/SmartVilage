<?php

namespace Tests\Feature;

use App\Actions\ManageIncomingLetter;
use App\Actions\ManageOutgoingLetter;
use App\Actions\ManageVillageRegulation;
use App\Livewire\Dashboard;
use App\Livewire\GeneralAdministrationBooks;
use App\Models\GeneralAgendaEntry;
use App\Models\LetterDistribution;
use App\Models\OutgoingLetter;
use App\Models\PromulgationRegisterEntry;
use App\Models\Role;
use App\Models\User;
use App\Models\Village;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class GeneralAdministrationBooksTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_source_workflows_create_related_register_entries_without_duplicate_data(): void
    {
        $operator = $this->activate('operator_desa');
        $incoming = app(ManageIncomingLetter::class);
        $incoming->register($operator, $incoming->create($operator, [
            'sender_name' => 'Camat Liliraja', 'sender_institution' => 'Kantor Kecamatan',
            'letter_date' => '2026-09-01', 'received_date' => '2026-09-02',
            'subject' => 'Undangan koordinasi', 'summary' => 'Koordinasi pemerintahan.',
            'classification_code' => '005', 'security_level' => 'NORMAL', 'priority' => 'NORMAL',
        ]));

        $head = User::where('username', 'kepala_desa')->firstOrFail();
        $letter = OutgoingLetter::create([
            'village_id' => $operator->scope_id, 'letter_number' => '001/005/DESA/2026',
            'number_year' => 2026, 'number_sequence' => 1, 'letter_date' => '2026-09-03',
            'recipient_name' => 'Camat', 'recipient_institution' => 'Kantor Kecamatan',
            'subject' => 'Penyampaian laporan', 'body' => 'Laporan terlampir.', 'status' => 'NUMBERED',
            'signer_id' => $head->id, 'created_by' => $operator->id,
        ]);
        $outgoing = app(ManageOutgoingLetter::class);
        $outgoing->distribute($operator, $letter, ['channel' => 'HAND_DELIVERY', 'destination' => 'Kantor Kecamatan']);
        $outgoing->distribute($operator, $letter->fresh(), ['channel' => 'EMAIL', 'destination' => 'kecamatan@example.test']);

        $this->assertDatabaseCount('general_agenda_entries', 2);
        $this->assertDatabaseCount('expedition_register_entries', 2);
        $this->assertSame(1, GeneralAgendaEntry::whereNotNull('outgoing_letter_id')->count());
        $this->assertDatabaseHas('general_agenda_entries', ['direction' => 'INCOMING', 'sequence' => 1, 'village_id' => $operator->scope_id]);
        $this->assertDatabaseHas('general_agenda_entries', ['direction' => 'OUTGOING', 'sequence' => 2, 'village_id' => $operator->scope_id]);
        $this->assertDatabaseHas('expedition_register_entries', ['letter_distribution_id' => LetterDistribution::oldest('id')->value('id'), 'sequence' => 1]);
        $this->assertDatabaseMissing('general_agenda_entries', ['incoming_letter_id' => null, 'outgoing_letter_id' => null]);
    }

    public function test_regulation_creates_one_combined_sequence_for_gazette_and_news(): void
    {
        $operator = $this->activate('operator_desa');
        $regulation = app(ManageVillageRegulation::class)->create($operator, [
            'regulation_type' => 'VILLAGE_REGULATION', 'regulation_number' => '3 Tahun 2026',
            'stipulated_at' => '2026-09-01', 'title' => 'Pengelolaan Sampah',
            'summary' => 'Mengatur pengelolaan sampah.', 'agreement_at' => '2026-08-30',
            'village_gazette_number' => '3', 'village_gazette_promulgated_at' => '2026-09-04',
            'village_news_number' => '8', 'village_news_promulgated_at' => '2026-09-05',
        ]);

        $entries = PromulgationRegisterEntry::where('village_regulation_id', $regulation->id)->orderBy('sequence')->get();
        $this->assertCount(2, $entries);
        $this->assertSame(['GAZETTE', 'NEWS'], $entries->pluck('publication_type')->all());
        $this->assertSame([1, 2], $entries->pluck('sequence')->all());
    }

    public function test_books_are_visible_in_dashboard_use_modal_details_and_can_be_printed(): void
    {
        $operator = $this->activate('operator_desa');
        $incoming = app(ManageIncomingLetter::class);
        $letter = $incoming->register($operator, $incoming->create($operator, [
            'sender_name' => 'Sekretariat Daerah', 'letter_date' => '2026-09-01',
            'received_date' => '2026-09-02', 'subject' => 'Pemberitahuan kegiatan',
            'security_level' => 'NORMAL', 'priority' => 'NORMAL',
        ]));
        $entry = GeneralAgendaEntry::where('incoming_letter_id', $letter->id)->sole();

        Livewire::test(Dashboard::class)
            ->assertSee('Buku Desa')
            ->call('showPage', 'village_books')
            ->assertSee('Buku Administrasi Umum')
            ->call('showPage', 'administration_general_books')
            ->assertSet('activePage', 'administration_general_books')
            ->assertSee('Buku Agenda');
        Livewire::test(GeneralAdministrationBooks::class)
            ->assertSee('Pemberitahuan kegiatan')
            ->call('showDetail', $entry->uid)
            ->assertSee('Catatan Nomor 1')
            ->assertSee('Buka Modul Sumber');

        $this->assertPdfResponse($this->get(route('general-administration-books.print', [
            'book' => 'agenda', 'village_id' => $operator->scope_id, 'year' => 2026,
        ])));
        $this->assertDatabaseHas('user_activity_logs', ['action' => 'GENERAL_ADMINISTRATION_BOOK_PRINTED', 'village_id' => $operator->scope_id]);
    }

    public function test_rt_role_and_cross_village_print_are_rejected(): void
    {
        $village = Village::firstOrFail();
        $rt = User::create(['name' => 'Ketua RT Uji', 'email' => 'ketua-rt-uji@example.test', 'username' => 'ketua_rt_uji', 'password' => 'Password123!', 'scope_type' => 'village', 'scope_id' => $village->id, 'is_active' => true]);
        $rt->roles()->attach(Role::where('code', 'ketua_rt')->value('id'));
        $this->actingAs($rt);
        session(['smart_village_role' => 'village', 'smart_village_role_code' => 'ketua_rt', 'smart_village_user_id' => $rt->id]);
        Livewire::test(GeneralAdministrationBooks::class)->assertForbidden();

        $operator = $this->activate('operator_desa');
        $outsideVillage = Village::whereKeyNot($operator->scope_id)->firstOrFail();
        $this->get(route('general-administration-books.print', [
            'book' => 'agenda', 'village_id' => $outsideVillage->id, 'year' => 2026,
        ]))->assertForbidden();
    }

    public function test_agenda_relation_rejects_an_entry_without_exactly_one_same_village_source(): void
    {
        $operator = $this->activate('operator_desa');
        $outsideVillage = Village::whereKeyNot($operator->scope_id)->firstOrFail();
        $incoming = app(ManageIncomingLetter::class)->create($operator, [
            'sender_name' => 'Pengirim', 'letter_date' => '2026-09-01', 'received_date' => '2026-09-02',
            'subject' => 'Surat pengujian relasi', 'security_level' => 'NORMAL', 'priority' => 'NORMAL',
        ]);

        $this->expectException(\LogicException::class);
        GeneralAgendaEntry::create([
            'village_id' => $outsideVillage->id, 'year' => 2026, 'sequence' => 99,
            'direction' => 'INCOMING', 'incoming_letter_id' => $incoming->id, 'event_date' => '2026-09-02',
        ]);
    }

    private function activate(string $username): User
    {
        $user = User::where('username', $username)->firstOrFail();
        $this->actingAs($user);
        session([
            'smart_village_role' => in_array($username, ['super_admin', 'admin_kabupaten', 'admin_kecamatan'], true) ? str_replace('_', '-', $username) : 'village',
            'smart_village_role_code' => $username,
            'smart_village_user_id' => $user->id,
            'smart_village_user_name' => $user->name,
        ]);

        return $user;
    }
}
