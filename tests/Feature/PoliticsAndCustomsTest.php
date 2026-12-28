<?php

namespace Tests\Feature;

use App\Livewire\PoliticsAndCustoms;
use App\Models\CustomaryLeader;
use App\Models\PoliticalParty;
use App\Models\PoliticalPartyCadre;
use App\Models\Resident;
use App\Models\User;
use App\Models\Village;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class PoliticsAndCustomsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_village_operator_can_access_politics_and_customs_page(): void
    {
        $operator = $this->activate('operator_desa');

        $this->assertSame(
            18,
            PoliticalParty::query()->where('village_id', $operator->scope_id)->count()
        );

        $this->get('/masyarakat/politik-adat-partisipasi')
            ->assertOk()
            ->assertSee('Daftar Partai Politik &amp; Kader', false)
            ->assertSee('Ketua Adat &amp; Pemangku Adat', false)
            ->assertSee('Partai Amanat Nasional')
            ->assertSee('Partai Golongan Karya')
            ->assertSee('Halaman 1 dari 2')
            ->assertDontSee('Hapus Data?')
            ->assertDontSee('Simpan Partai');
    }

    public function test_can_create_political_party_and_manage_cadres(): void
    {
        $operator = $this->activate('operator_pelayanan');
        $resident = Resident::query()
            ->where('village_id', $operator->scope_id)
            ->where('life_status', 'ALIVE')
            ->firstOrFail();

        Livewire::test(PoliticsAndCustoms::class)
            ->call('openCreateParty')
            ->set('partyName', 'Partai Nusantara Sejahtera')
            ->set('partyAbbreviation', 'PNS')
            ->set('partyChairpersonName', 'H. Ahmad')
            ->set('partySecretariatAddress', 'Dusun Tobadak Induk')
            ->set('partyStatus', 'ACTIVE')
            ->call('saveParty')
            ->assertHasNoErrors();

        $party = PoliticalParty::query()->where('name', 'Partai Nusantara Sejahtera')->firstOrFail();
        $this->assertSame((int) $operator->scope_id, (int) $party->village_id);

        Livewire::test(PoliticsAndCustoms::class)
            ->call('openPartyDetail', $party->id)
            ->call('openCreateCadre', $party->id)
            ->call('selectCadreResident', $resident->id)
            ->set('cadreRole', 'KETUA')
            ->set('cadreKtaNumber', 'KTA-001')
            ->set('cadreStatus', 'ACTIVE')
            ->call('saveCadre')
            ->assertHasNoErrors()
            ->assertSee($resident->full_name)
            ->assertSee('1 Kader');

        $cadre = PoliticalPartyCadre::query()->where('political_party_id', $party->id)->firstOrFail();
        $this->assertSame($resident->id, $cadre->resident_id);
        $this->assertSame('KETUA', $cadre->role);

        // Upload dokumen SK kader
        Storage::fake('local');
        $skFile = UploadedFile::fake()->create('sk-kader-ketua.pdf', 120, 'application/pdf');

        Livewire::test(PoliticsAndCustoms::class)
            ->call('openEditCadre', $cadre->id)
            ->set('cadreSkDocument', $skFile)
            ->call('saveCadre')
            ->assertHasNoErrors();

        $cadre->refresh();
        $this->assertNotNull($cadre->sk_document_path);
        $this->assertSame('sk-kader-ketua.pdf', $cadre->sk_document_name);
        Storage::disk('local')->assertExists($cadre->sk_document_path);

        $this->get(route('politics-cadres.sk-document', $cadre->uid))
            ->assertOk();

        Livewire::test(PoliticsAndCustoms::class)
            ->call('confirmDelete', 'cadre', $cadre->id, $resident->full_name)
            ->call('performDelete')
            ->assertHasNoErrors();

        $this->assertSoftDeleted('political_party_cadres', ['id' => $cadre->id]);
    }

    public function test_can_create_and_filter_customary_leaders(): void
    {
        $operator = $this->activate('operator_pelayanan');
        $resident = Resident::query()
            ->where('village_id', $operator->scope_id)
            ->where('life_status', 'ALIVE')
            ->firstOrFail();

        Livewire::test(PoliticsAndCustoms::class)
            ->call('setTab', 'customs')
            ->call('openCreateCustomLeader')
            ->call('selectCustomResident', $resident->id)
            ->set('customInstitution', 'Lembaga Adat Tobadak')
            ->set('customPosition', 'KETUA_ADAT')
            ->set('customDecreeNumber', 'SK-ADAT/01/2026')
            ->set('customStatus', 'ACTIVE')
            ->call('saveCustomLeader')
            ->assertHasNoErrors()
            ->assertSee($resident->full_name)
            ->assertSee('Lembaga Adat Tobadak')
            ->assertSee('Ketua Adat');

        $leader = CustomaryLeader::query()->where('customary_institution', 'Lembaga Adat Tobadak')->firstOrFail();
        $this->assertSame($resident->id, $leader->resident_id);

        // Manual entry requires reason
        Livewire::test(PoliticsAndCustoms::class)
            ->call('setTab', 'customs')
            ->call('openCreateCustomLeader')
            ->set('customIsManual', true)
            ->set('customManualName', 'Puang H. Musa')
            ->set('customInstitution', 'Dewan Adat Mandar')
            ->set('customPosition', 'PENGURUS_LAINNYA')
            ->set('customPositionOther', 'Juru Bicara Adat')
            ->call('saveCustomLeader')
            ->assertHasErrors(['customManualReason']);
    }

    public function test_village_scope_prevents_cross_village_modification(): void
    {
        $operator = $this->activate('operator_pelayanan');
        $otherVillage = Village::query()->where('id', '!=', $operator->scope_id)->firstOrFail();

        $otherParty = PoliticalParty::create([
            'village_id' => $otherVillage->id,
            'name' => 'Partai Desa Lain',
            'status' => 'ACTIVE',
        ]);

        Livewire::test(PoliticsAndCustoms::class)
            ->call('openEditParty', $otherParty->id)
            ->assertNotFound();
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
