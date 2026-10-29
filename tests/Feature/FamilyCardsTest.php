<?php

namespace Tests\Feature;

use App\Actions\ManagePopulationChange;
use App\Livewire\Dashboard;
use App\Livewire\FamilyCards;
use App\Models\FamilyCard;
use App\Models\FamilySocioeconomicProfile;
use App\Models\PopulationChangeRequest;
use App\Models\Resident;
use App\Models\User;
use App\Support\SensitiveData;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class FamilyCardsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_family_cards_are_a_population_submodule_and_seeded_residents_are_linked(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $this->actingAs($operator);
        session(['smart_village_role' => 'village', 'smart_village_role_code' => 'operator_desa', 'smart_village_user_name' => $operator->name]);

        $this->assertTrue(Schema::hasTable('family_cards'));
        $this->assertTrue(Schema::hasTable('family_card_documents'));
        $this->assertTrue(Schema::hasTable('family_socioeconomic_profiles'));
        $this->assertTrue(Schema::hasColumn('family_cards', 'postal_code'));
        $this->assertTrue(Schema::hasColumn('residents', 'marriage_registration_status'));
        $this->assertDatabaseHas('family_cards', ['number' => '7312020101900000']);

        Livewire::test(Dashboard::class)
            ->assertSee('Kependudukan')
            ->assertSee('Data Penduduk')
            ->assertSee('Kartu Keluarga')
            ->call('showPage', 'population_family_cards')
            ->assertSet('activePage', 'population_family_cards')
            ->assertSee('Total Kartu Keluarga')
            ->assertSee(SensitiveData::maskIdentifier('7312020101900000'))
            ->assertDontSee('7312020101900000');
    }

    public function test_operator_can_temporarily_reveal_identifiers_from_the_family_card_list(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $card = FamilyCard::query()->where('number', '7312020101900000')->with('head')->firstOrFail();
        $this->actingAs($operator);

        Livewire::test(FamilyCards::class)
            ->assertSet('revealedIdentifierUid', null)
            ->assertSee(SensitiveData::maskIdentifier($card->number))
            ->assertSee(SensitiveData::maskIdentifier($card->head->nik))
            ->assertDontSee($card->number)
            ->assertDontSee($card->head->nik)
            ->call('toggleIdentifiers', $card->uid)
            ->assertSet('revealedIdentifierUid', $card->uid)
            ->assertSee($card->number)
            ->assertSee($card->head->nik)
            ->call('toggleIdentifiers', $card->uid)
            ->assertSet('revealedIdentifierUid', null)
            ->assertSee(SensitiveData::maskIdentifier($card->number))
            ->assertDontSee($card->number)
            ->call('toggleIdentifiers', $card->uid)
            ->set('search', 'tidak ditemukan')
            ->assertSet('revealedIdentifierUid', null);
    }

    public function test_operator_can_record_versioned_family_socioeconomic_data(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $card = FamilyCard::query()->where('number', '7312020101900000')->firstOrFail();
        $this->actingAs($operator);

        Livewire::test(FamilyCards::class)
            ->call('openDetail', $card->uid)
            ->assertSee('Data dasar keluarga belum tersedia')
            ->call('openSocioeconomicProfile')
            ->set('socioeconomicForm.monthly_income', 1500000)
            ->set('socioeconomicForm.monthly_expense', 1400000)
            ->set('socioeconomicForm.dwelling_status', 'FAMILY')
            ->set('socioeconomicForm.drinking_water_source', 'PROTECTED_WELL')
            ->set('socioeconomicForm.sanitation', 'SHARED')
            ->set('socioeconomicForm.electricity_source', 'PLN_SHARED')
            ->set('socioeconomicForm.social_assistance_notes', 'Menerima BPNT')
            ->call('saveSocioeconomicProfile')
            ->assertHasNoErrors()
            ->assertSee('Data Dasar Keluarga berhasil disimpan')
            ->assertSee('Versi 1');

        $profile = FamilySocioeconomicProfile::query()->where('family_card_id', $card->id)->firstOrFail();
        $this->assertSame(1, $profile->version);
        $this->assertSame(1500000, $profile->monthly_income);
        $this->assertSame($card->members()->where('verification_status', 'VERIFIED')->count(), $profile->family_size);
        $this->assertSame($operator->id, $profile->created_by);

        Livewire::test(FamilyCards::class)
            ->call('openDetail', $card->uid)
            ->call('openSocioeconomicProfile')
            ->set('socioeconomicForm.monthly_income', 1750000)
            ->call('saveSocioeconomicProfile')
            ->assertHasNoErrors()
            ->assertSee('Versi 2')
            ->assertSee('Riwayat pendataan (2)');

        $this->assertDatabaseHas('family_socioeconomic_profiles', [
            'family_card_id' => $card->id,
            'version' => 2,
            'monthly_income' => 1750000,
        ]);
    }

    public function test_operator_can_create_update_and_delete_an_empty_family_card(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $this->actingAs($operator);

        Livewire::test(FamilyCards::class)
            ->call('openCreate')
            ->set('familyCardForm.number', '7306010202900000')
            ->set('familyCardForm.address', 'Dusun Katangka')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee(SensitiveData::maskIdentifier('7306010202900000'))
            ->assertDontSee('7306010202900000');

        $card = FamilyCard::query()->where('number', '7306010202900000')->firstOrFail();

        Livewire::test(FamilyCards::class)
            ->call('openEdit', $card->uid)
            ->set('familyCardForm.address', 'Alamat KK Diperbarui')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('Alamat KK Diperbarui', $card->fresh()->address);

        Livewire::test(FamilyCards::class)
            ->call('delete', $card->uid)
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('family_cards', ['id' => $card->id]);
    }

    public function test_family_card_village_select_loads_search_results_lazily(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $card = FamilyCard::query()->where('number', '7312020101900000')->firstOrFail();
        $this->actingAs($operator);

        Livewire::test(FamilyCards::class)
            ->call('openEdit', $card->uid)
            ->assertSet('familyCardVillageSearch', $card->village->name)
            ->assertSet('familyCardForm.village_id', $card->village_id)
            ->assertSee('Desa/kelurahan terpilih')
            ->set('familyCardVillageSearch', 'Ka')
            ->assertSet('familyCardForm.village_id', '')
            ->assertSee($card->village->name)
            ->call('selectFamilyCardVillage', $card->village_id)
            ->assertSet('familyCardForm.village_id', $card->village_id)
            ->assertSet('familyCardVillageSearch', $card->village->name);
    }

    public function test_family_card_search_is_restored_from_a_resident_link_url(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $card = FamilyCard::query()->where('number', '7312020101900000')->firstOrFail();
        $this->actingAs($operator);

        Livewire::withQueryParams([
            'family-search' => $card->number,
        ])->test(FamilyCards::class)
            ->assertSet('search', $card->number)
            ->assertSee(SensitiveData::maskIdentifier($card->number))
            ->assertDontSee($card->number)
            ->assertSet('page', 1);
    }

    public function test_family_card_detail_is_a_url_addressable_page_with_tabs(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $card = FamilyCard::query()->where('number', '7312020101900000')->firstOrFail();
        $this->actingAs($operator);

        Livewire::withQueryParams([
            'family' => $card->uid,
            'family-tab' => 'identity',
        ])->test(FamilyCards::class)
            ->assertSet('detailUid', $card->uid)
            ->assertSet('detailTab', 'identity')
            ->assertSee('Kembali ke Kartu Keluarga')
            ->assertSee('Alamat administratif dan titik koordinat privat keluarga.')
            ->assertDontSee('Total Kartu Keluarga')
            ->call('selectDetailTab', 'members')
            ->assertSet('detailTab', 'members')
            ->assertSee('Penduduk yang terhubung dengan nomor KK ini.')
            ->call('closeDetail')
            ->assertSet('detailUid', null)
            ->assertSet('detailTab', 'summary')
            ->assertSee('Total Kartu Keluarga');
    }

    public function test_operator_can_record_a_leaflet_location_from_family_card_detail(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $card = FamilyCard::query()->where('number', '7312020101900000')->firstOrFail();
        $this->actingAs($operator);

        Livewire::test(FamilyCards::class)
            ->call('openDetail', $card->uid)
            ->call('selectDetailTab', 'identity')
            ->assertSee('Titik rumah belum tercatat')
            ->call('openLocationForm')
            ->assertSet('locationFormOpen', true)
            ->assertSee('Peta dasar berasal dari OpenStreetMap')
            ->set('locationForm.latitude', '-5.1476650')
            ->set('locationForm.longitude', '119.4327320')
            ->assertDontSee('Akurasi (meter)')
            ->assertDontSee('Referensi persetujuan privasi')
            ->call('saveLocation')
            ->assertHasNoErrors()
            ->assertSet('locationFormOpen', false)
            ->assertSet('detailTab', 'identity')
            ->assertSee('Titik aktif');

        $this->assertDatabaseHas('family_card_locations', [
            'family_card_id' => $card->id,
            'privacy_consent_reference' => null,
            'accuracy_meters' => null,
            'is_current' => true,
        ]);
    }

    public function test_family_card_with_members_cannot_be_deleted_and_has_no_print_action(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $card = FamilyCard::query()->where('number', '7312020101900000')->firstOrFail();
        $this->actingAs($operator);

        Livewire::test(FamilyCards::class)
            ->call('openDetail', $card->uid)
            ->assertSee('Penduduk Contoh Jampu')
            ->assertDontSee('Cetak Draf Data Keluarga')
            ->call('delete', $card->uid)
            ->assertSee('masih memiliki anggota');

        $this->get('/kependudukan/kartu-keluarga/'.$card->uid.'/cetak')->assertNotFound();

        $this->assertDatabaseHas('family_cards', ['id' => $card->id]);
    }

    public function test_official_pdf_is_private_until_a_verifier_approves_it(): void
    {
        Storage::fake('local');
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $reviewer = User::query()->where('username', 'kasi_pemerintahan')->firstOrFail();
        $card = FamilyCard::query()->where('number', '7312020101900000')->firstOrFail();
        $this->actingAs($operator);

        Livewire::test(FamilyCards::class)
            ->call('openDetail', $card->uid)
            ->assertDontSee('Cetak Draf Data Keluarga')
            ->call('openDocumentUpload')
            ->set('documentForm.issued_date', '2026-07-16')
            ->set('documentForm.reference_number', 'SIAK-2026-001')
            ->set('documentForm.issuer_name', 'Kepala Disdukcapil Gowa')
            ->set('documentForm.issuer_nip', '197001011990011001')
            ->set('documentFile', UploadedFile::fake()->create('kk-resmi.pdf', 100, 'application/pdf'))
            ->call('saveDocument')
            ->assertHasNoErrors()
            ->assertSee('Menunggu verifikasi');

        $document = $card->documents()->firstOrFail();
        Storage::disk('local')->assertExists($document->pdf_path);
        $this->assertSame('PENDING', $document->verification_status);
        $this->get(route('family-cards.documents.show', $document->uid))->assertNotFound();

        $this->actingAs($reviewer);
        Livewire::test(FamilyCards::class)
            ->call('openDetail', $card->uid)
            ->assertSee('Verifikasi')
            ->call('verifyDocument', $document->uid)
            ->assertHasNoErrors()
            ->assertSee('Dokumen Resmi');

        $this->assertSame('VERIFIED', $document->fresh()->verification_status);
        $this->get(route('family-cards.documents.show', $document->uid))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_operator_can_split_a_family_card_and_select_the_new_head(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $sourceCard = FamilyCard::query()->where('number', '7312020101900000')->firstOrFail();
        $oldHead = $sourceCard->head;
        $wife = Resident::query()->create([
            'nik' => '7312020202920002', 'family_card_number' => $sourceCard->number,
            'full_name' => 'Calon Kepala KK Baru', 'gender' => 'FEMALE', 'birth_place' => 'Soppeng',
            'birth_date' => '1992-02-02', 'religion' => 'ISLAM', 'citizenship' => 'INDONESIAN_CITIZEN',
            'marital_status' => 'MARRIED', 'family_relationship' => 'WIFE', 'occupation' => 'Wiraswasta',
            'education' => 'SENIOR_HIGH', 'current_address' => $sourceCard->address,
            'village_id' => $sourceCard->village_id, 'hamlet_id' => $sourceCard->hamlet_id,
            'neighborhood_unit_id' => $sourceCard->neighborhood_unit_id,
            'resident_status' => 'PERMANENT', 'life_status' => 'ALIVE', 'verification_status' => 'VERIFIED',
        ]);
        $child = Resident::query()->create([
            'nik' => '7312020303150003', 'family_card_number' => $sourceCard->number,
            'full_name' => 'Anak KK Baru', 'gender' => 'MALE', 'birth_place' => 'Soppeng',
            'birth_date' => '2015-03-03', 'religion' => 'ISLAM', 'citizenship' => 'INDONESIAN_CITIZEN',
            'marital_status' => 'SINGLE', 'family_relationship' => 'CHILD', 'occupation' => 'Pelajar',
            'education' => 'ELEMENTARY', 'current_address' => $sourceCard->address,
            'village_id' => $sourceCard->village_id, 'hamlet_id' => $sourceCard->hamlet_id,
            'neighborhood_unit_id' => $sourceCard->neighborhood_unit_id,
            'resident_status' => 'PERMANENT', 'life_status' => 'ALIVE', 'verification_status' => 'VERIFIED',
        ]);
        $this->actingAs($operator);

        Livewire::test(FamilyCards::class)
            ->call('openDetail', $sourceCard->uid)
            ->assertSee('Pecah KK')
            ->call('openSplit')
            ->assertSee('KK asal '.$sourceCard->number)
            ->set('splitForm.number', '7312020303900000')
            ->set('splitForm.member_ids', [(string) $wife->id, (string) $child->id])
            ->set('splitForm.head_resident_id', (string) $wife->id)
            ->set('splitForm.address', 'Dusun Jampu, Desa Jampu')
            ->call('saveSplit')
            ->assertHasNoErrors()
            ->assertSee('Pecah KK berhasil');

        $newCard = FamilyCard::query()->where('number', '7312020303900000')->firstOrFail();
        $this->assertSame($wife->id, $newCard->head_resident_id);
        $this->assertSame('HEAD', $wife->fresh()->family_relationship);
        $this->assertSame($newCard->number, $wife->fresh()->family_card_number);
        $this->assertSame($newCard->number, $child->fresh()->family_card_number);
        $this->assertSame($sourceCard->number, $oldHead->fresh()->family_card_number);
        $this->assertSame($oldHead->id, $sourceCard->fresh()->head_resident_id);
    }

    public function test_new_member_validation_shows_readable_labels_and_clears_after_correction(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $card = FamilyCard::query()->where('number', '7312020101900000')->firstOrFail();
        $this->actingAs($operator);

        Livewire::test(FamilyCards::class)
            ->call('openDetail', $card->uid)
            ->call('openAddMember')
            ->call('chooseMemberMode', 'new')
            ->set('memberForm.nik', '7306010202950002')
            ->set('memberForm.full_name', 'Anak Keluarga')
            ->set('memberForm.gender', 'FEMALE')
            ->set('memberForm.family_relationship', 'CHILD')
            ->set('memberForm.birth_place', 'Gowa')
            ->set('memberForm.religion', 'ISLAM')
            ->set('memberForm.marital_status', 'SINGLE')
            ->call('saveMember')
            ->assertHasErrors(['memberForm.birth_date' => 'required', 'memberForm.education' => 'required', 'memberForm.occupation' => 'required'])
            ->assertSee('Tanggal Lahir wajib diisi.')
            ->assertSee('Pendidikan wajib diisi.')
            ->assertSee('Pekerjaan wajib diisi.')
            ->assertDontSee('Kolom member form')
            ->set('memberForm.birth_date', '2015-02-02')
            ->set('memberForm.education', 'ELEMENTARY')
            ->set('memberForm.occupation', 'Pelajar')
            ->call('saveMember')
            ->assertHasNoErrors();
    }

    public function test_operator_can_add_a_new_resident_from_family_card_detail(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $card = FamilyCard::query()->where('number', '7312020101900000')->firstOrFail();
        $this->actingAs($operator);

        Livewire::test(FamilyCards::class)
            ->call('openDetail', $card->uid)
            ->assertSee('Tambah Anggota')
            ->call('openAddMember')
            ->assertSee('Penduduk Baru')
            ->assertSee('Penduduk Terdaftar')
            ->call('chooseMemberMode', 'new')
            ->assertSee('Data keluarga sudah terisi otomatis')
            ->set('memberForm.nik', '7306010202950002')
            ->set('memberForm.full_name', 'Anak Keluarga')
            ->set('memberForm.gender', 'FEMALE')
            ->set('memberForm.family_relationship', 'CHILD')
            ->set('memberForm.birth_place', 'Gowa')
            ->set('memberForm.birth_date', '2015-02-02')
            ->set('memberForm.religion', 'ISLAM')
            ->set('memberForm.marital_status', 'SINGLE')
            ->set('memberForm.education', 'ELEMENTARY')
            ->set('memberForm.occupation', 'Pelajar')
            ->call('saveMember')
            ->assertHasNoErrors()
            ->assertSee('Anak Keluarga')
            ->assertSee('Menunggu verifikasi');

        $resident = Resident::query()->where('nik', '7306010202950002')->firstOrFail();
        $this->assertSame($card->number, $resident->family_card_number);
        $this->assertSame($card->address, $resident->current_address);
        $this->assertSame('PENDING', $resident->verification_status);
        $this->assertDatabaseHas('population_change_requests', ['resident_id' => $resident->id, 'type' => 'CREATE', 'status' => 'PENDING']);
    }

    public function test_operator_can_find_and_propose_moving_an_existing_resident_to_a_family_card(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $targetCard = FamilyCard::query()->where('number', '7312020101900000')->firstOrFail();
        $sourceResident = Resident::query()->create([
            'nik' => '7306010303900003', 'family_card_number' => '7306010303900000',
            'full_name' => 'Warga KK Lain', 'gender' => 'MALE', 'birth_place' => 'Gowa',
            'birth_date' => '1990-03-03', 'religion' => 'ISLAM', 'citizenship' => 'INDONESIAN_CITIZEN',
            'marital_status' => 'SINGLE', 'family_relationship' => 'OTHER', 'occupation' => 'Petani',
            'education' => 'SENIOR_HIGH', 'current_address' => 'Alamat Lama',
            'village_id' => $targetCard->village_id, 'hamlet_id' => $targetCard->hamlet_id,
            'neighborhood_unit_id' => $targetCard->neighborhood_unit_id,
            'resident_status' => 'PERMANENT', 'life_status' => 'ALIVE', 'verification_status' => 'VERIFIED',
        ]);
        FamilyCard::ensureForResident($sourceResident);
        $this->actingAs($operator);

        Livewire::test(FamilyCards::class)
            ->call('openDetail', $targetCard->uid)
            ->call('openAddMember')
            ->call('chooseMemberMode', 'existing')
            ->set('memberSearch', 'Warga KK Lain')
            ->assertSee('KK asal 7306010303900000')
            ->set('selectedResidentId', (string) $sourceResident->id)
            ->set('memberForm.family_relationship', 'RELATIVE')
            ->call('saveMember')
            ->assertHasNoErrors();

        $request = PopulationChangeRequest::query()->where('resident_id', $sourceResident->id)->where('type', 'UPDATE')->firstOrFail();
        $this->assertSame('7306010303900000', $sourceResident->fresh()->family_card_number);
        $this->assertSame($targetCard->number, $request->proposed_payload['family_card_number']);
        $this->assertSame('RELATIVE', $request->proposed_payload['family_relationship']);
    }

    public function test_operator_can_propose_a_new_family_head_from_the_member_actions(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $reviewer = User::query()->where('username', 'kasi_pemerintahan')->firstOrFail();
        $card = FamilyCard::query()->where('number', '7312020101900000')->firstOrFail();
        $oldHead = $card->head;
        $member = Resident::query()->create([
            'nik' => '7306010404900004', 'family_card_number' => $card->number,
            'full_name' => 'Calon Kepala Keluarga', 'gender' => 'MALE', 'birth_place' => 'Gowa',
            'birth_date' => '1990-04-04', 'religion' => 'ISLAM', 'citizenship' => 'INDONESIAN_CITIZEN',
            'marital_status' => 'MARRIED', 'family_relationship' => 'OTHER', 'occupation' => 'Petani',
            'education' => 'SENIOR_HIGH', 'current_address' => $card->address,
            'village_id' => $card->village_id, 'hamlet_id' => $card->hamlet_id,
            'neighborhood_unit_id' => $card->neighborhood_unit_id,
            'resident_status' => 'PERMANENT', 'life_status' => 'ALIVE', 'verification_status' => 'VERIFIED',
        ]);
        $this->actingAs($operator);

        Livewire::test(FamilyCards::class)
            ->call('openDetail', $card->uid)
            ->call('openManageMember', $member->uid)
            ->assertSee('Kelola Anggota')
            ->set('memberForm.family_relationship', 'HEAD')
            ->call('saveMember')
            ->assertHasNoErrors();

        $request = PopulationChangeRequest::query()->where('resident_id', $member->id)->where('status', 'PENDING')->firstOrFail();
        app(ManagePopulationChange::class)->approve($reviewer, $request);

        $this->assertSame($member->id, $card->fresh()->head_resident_id);
        $this->assertSame('HEAD', $member->fresh()->family_relationship);
        $this->assertSame('OTHER', $oldHead->fresh()->family_relationship);
    }

    public function test_edit_family_card_lists_all_verified_members_as_head_candidates(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $reviewer = User::query()->where('username', 'kasi_pemerintahan')->firstOrFail();
        $card = FamilyCard::query()->where('number', '7312020101900000')->firstOrFail();
        $oldHead = $card->head;
        $member = Resident::query()->create([
            'nik' => '7306010505900005', 'family_card_number' => $card->number,
            'full_name' => 'Anggota Pilihan Kepala', 'gender' => 'FEMALE', 'birth_place' => 'Gowa',
            'birth_date' => '1990-05-05', 'religion' => 'ISLAM', 'citizenship' => 'INDONESIAN_CITIZEN',
            'marital_status' => 'MARRIED', 'family_relationship' => 'WIFE', 'occupation' => 'Guru',
            'education' => 'BACHELOR', 'current_address' => $card->address,
            'village_id' => $card->village_id, 'hamlet_id' => $card->hamlet_id,
            'neighborhood_unit_id' => $card->neighborhood_unit_id,
            'resident_status' => 'PERMANENT', 'life_status' => 'ALIVE', 'verification_status' => 'VERIFIED',
        ]);
        $this->actingAs($operator);

        Livewire::test(FamilyCards::class)
            ->call('openEdit', $card->uid)
            ->assertSee('Anggota Pilihan Kepala')
            ->assertSee('Istri')
            ->set('familyCardForm.head_resident_id', $member->id)
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('menunggu verifikasi');

        $request = PopulationChangeRequest::query()->where('resident_id', $member->id)->where('status', 'PENDING')->firstOrFail();
        $this->assertSame($oldHead->id, $card->fresh()->head_resident_id);

        app(ManagePopulationChange::class)->approve($reviewer, $request);
        $this->assertSame($member->id, $card->fresh()->head_resident_id);
        $this->assertSame('OTHER', $oldHead->fresh()->family_relationship);
    }
}
