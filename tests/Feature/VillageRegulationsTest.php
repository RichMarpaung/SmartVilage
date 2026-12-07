<?php

namespace Tests\Feature;

use App\Livewire\Dashboard;
use App\Livewire\VillageRegulations;
use App\Models\Permission;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageRegulation;
use App\Support\PermissionCatalog;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class VillageRegulationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_operator_can_record_every_column_from_the_village_regulation_book(): void
    {
        $operator = $this->activate('operator_desa');

        Livewire::test(VillageRegulations::class)
            ->call('openCreate')
            ->set('form.regulation_type', 'VILLAGE_REGULATION')
            ->set('form.regulation_number', '3 Tahun 2026')
            ->set('form.stipulated_at', '2026-09-05')
            ->set('form.title', 'Pengelolaan Sampah Desa')
            ->set('form.summary', 'Mengatur pemilahan, pengangkutan, dan pengolahan sampah desa.')
            ->set('form.agreement_at', '2026-09-02')
            ->set('form.reported_number', '180/12/DS-2026')
            ->set('form.reported_at', '2026-09-06')
            ->set('form.village_gazette_number', '3')
            ->set('form.village_gazette_promulgated_at', '2026-09-05')
            ->set('form.village_news_number', '12')
            ->set('form.village_news_promulgated_at', '2026-09-05')
            ->set('form.notes', 'Telah disosialisasikan kepada masyarakat.')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('Catatan Buku Peraturan di Desa berhasil ditambahkan.');

        $this->assertDatabaseHas('village_regulations', [
            'village_id' => $operator->scope_id,
            'regulation_type' => 'VILLAGE_REGULATION',
            'regulation_number' => '3 Tahun 2026',
            'title' => 'Pengelolaan Sampah Desa',
            'summary' => 'Mengatur pemilahan, pengangkutan, dan pengolahan sampah desa.',
            'reported_number' => '180/12/DS-2026',
            'village_gazette_number' => '3',
            'village_news_number' => '12',
            'notes' => 'Telah disosialisasikan kepada masyarakat.',
            'created_by' => $operator->id,
            'updated_by' => $operator->id,
        ]);
        $regulation = VillageRegulation::query()->sole();
        $this->assertSame('2026-09-05', $regulation->stipulated_at->toDateString());
        $this->assertSame('2026-09-02', $regulation->agreement_at->toDateString());
        $this->assertSame('2026-09-06', $regulation->reported_at->toDateString());
        $this->assertSame('2026-09-05', $regulation->village_gazette_promulgated_at->toDateString());
        $this->assertSame('2026-09-05', $regulation->village_news_promulgated_at->toDateString());
        $this->assertDatabaseHas('user_activity_logs', [
            'actor_id' => $operator->id,
            'action' => 'VILLAGE_REGULATION_CREATED',
            'subject_type' => (new VillageRegulation)->getMorphClass(),
        ]);
    }

    public function test_super_admin_can_select_a_village_and_save_a_regulation(): void
    {
        $this->activate('super_admin');
        $village = Village::query()->where('name', 'Jampu')->firstOrFail();

        Livewire::test(VillageRegulations::class)
            ->call('openCreate')
            ->set('villageSearch', 'Jampu')
            ->call('selectVillage', $village->id)
            ->assertSet('form.village_id', $village->id)
            ->set('form.regulation_type', 'VILLAGE_REGULATION')
            ->set('form.regulation_number', '6 Tahun 2026')
            ->set('form.stipulated_at', '2026-09-05')
            ->set('form.title', 'Pengelolaan Lingkungan Desa')
            ->set('form.summary', 'Mengatur pengelolaan lingkungan desa.')
            ->set('form.agreement_at', '2026-09-03')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('Catatan Buku Peraturan di Desa berhasil ditambahkan.');

        $this->assertDatabaseHas('village_regulations', [
            'village_id' => $village->id,
            'regulation_number' => '6 Tahun 2026',
        ]);
    }

    public function test_detail_uses_a_modal_and_the_official_register_can_be_printed(): void
    {
        $operator = $this->activate('operator_desa');
        $regulation = VillageRegulation::query()->create([
            'village_id' => $operator->scope_id,
            'regulation_type' => 'VILLAGE_REGULATION',
            'regulation_number' => '7 Tahun 2026',
            'stipulated_at' => '2026-09-05',
            'title' => 'Ketertiban Umum Desa',
            'summary' => 'Mengatur ketertiban umum di wilayah desa.',
            'agreement_at' => '2026-09-03',
            'created_by' => $operator->id,
            'updated_by' => $operator->id,
        ]);

        Livewire::test(VillageRegulations::class)
            ->call('showDetail', $regulation->uid)
            ->assertSee('Tutup detail')
            ->assertSee('Ketertiban Umum Desa');

        $response = $this->get(route('village-regulations.print'));
        $response->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());
        $this->assertDatabaseHas('user_activity_logs', [
            'actor_id' => $operator->id,
            'village_id' => $operator->scope_id,
            'action' => 'VILLAGE_REGULATION_BOOK_PRINTED',
        ]);
    }

    public function test_register_table_uses_the_population_table_pagination_pattern(): void
    {
        $operator = $this->activate('operator_desa');
        foreach (range(1, 13) as $number) {
            VillageRegulation::query()->create([
                'village_id' => $operator->scope_id,
                'regulation_type' => 'HEAD_REGULATION',
                'regulation_number' => $number.' Tahun 2026',
                'stipulated_at' => sprintf('2026-08-%02d', $number),
                'title' => 'Peraturan Kepala Desa '.$number,
                'summary' => 'Uraian singkat peraturan nomor '.$number.'.',
                'created_by' => $operator->id,
                'updated_by' => $operator->id,
            ]);
        }

        Livewire::test(VillageRegulations::class)
            ->assertSet('page', 1)
            ->assertViewHas('table', fn (array $table) => $table['rows']->count() === 12
                && $table['total'] === 13
                && $table['lastPage'] === 2
                && $table['from'] === 1
                && $table['to'] === 12)
            ->assertSee('Halaman')
            ->assertSee('Sebelumnya')
            ->assertSee('Berikutnya')
            ->call('nextPage')
            ->assertSet('page', 2)
            ->assertViewHas('table', fn (array $table) => $table['rows']->count() === 1
                && $table['from'] === 13
                && $table['to'] === 13)
            ->call('previousPage')
            ->assertSet('page', 1);
    }

    public function test_agreement_date_is_required_only_for_village_regulations(): void
    {
        $this->activate('operator_desa');

        Livewire::test(VillageRegulations::class)
            ->call('openCreate')
            ->set('form.regulation_number', '4 Tahun 2026')
            ->set('form.stipulated_at', '2026-09-05')
            ->set('form.title', 'Ketertiban Lingkungan')
            ->set('form.summary', 'Mengatur ketertiban lingkungan desa.')
            ->call('save')
            ->assertHasErrors(['form.agreement_at' => 'required_if'])
            ->assertSee('Data belum tersimpan: Tanggal kesepakatan Pemerintah Desa dan BPD wajib diisi untuk Peraturan Desa.')
            ->set('form.regulation_type', 'HEAD_REGULATION')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('village_regulations', [
            'regulation_type' => 'HEAD_REGULATION',
            'agreement_at' => null,
        ]);
    }

    public function test_register_numbers_and_dates_must_be_entered_as_pairs(): void
    {
        $this->activate('operator_desa');

        Livewire::test(VillageRegulations::class)
            ->call('openCreate')
            ->set('form.regulation_type', 'HEAD_REGULATION')
            ->set('form.regulation_number', '5 Tahun 2026')
            ->set('form.stipulated_at', '2026-09-05')
            ->set('form.title', 'Jam Pelayanan')
            ->set('form.summary', 'Mengatur jam pelayanan kantor desa.')
            ->set('form.reported_number', '180/13/DS-2026')
            ->set('form.village_gazette_promulgated_at', '2026-09-05')
            ->set('form.village_news_number', '13')
            ->call('save')
            ->assertHasErrors([
                'form.reported_at' => 'required_with',
                'form.village_gazette_number' => 'required_with',
                'form.village_news_promulgated_at' => 'required_with',
            ]);
    }

    public function test_permissions_roles_menu_and_user_management_catalog_are_synchronized(): void
    {
        $this->assertDatabaseHas('permissions', ['code' => 'peraturan_desa.view', 'module' => 'peraturan_desa']);
        $this->assertDatabaseHas('permissions', ['code' => 'peraturan_desa.manage', 'module' => 'peraturan_desa']);

        foreach (['admin_kabupaten', 'admin_kecamatan', 'kepala_desa', 'sekretaris_desa', 'kaur_tata_usaha', 'operator_desa'] as $role) {
            $user = User::query()->where('username', $role)->firstOrFail();
            $this->activateUser($user, $role);
            $this->assertTrue($user->hasPermission('peraturan_desa.view'), $role.' seharusnya dapat melihat register.');
        }

        foreach (['sekretaris_desa', 'kaur_tata_usaha', 'operator_desa'] as $role) {
            $user = User::query()->where('username', $role)->firstOrFail();
            $this->activateUser($user, $role);
            $this->assertTrue($user->hasPermission('peraturan_desa.manage'), $role.' seharusnya dapat mengelola register.');
        }

        $head = User::query()->where('username', 'kepala_desa')->firstOrFail();
        $this->activateUser($head, 'kepala_desa');
        $this->assertFalse($head->hasPermission('peraturan_desa.manage'));
        Livewire::test(Dashboard::class)
            ->assertSee('Buku Desa')
            ->call('showPage', 'village_books')
            ->assertSee('Buku Peraturan di Desa')
            ->call('showPage', 'administration_regulations')
            ->assertSee('Buku Peraturan di Desa');

        $serviceOperator = User::query()->where('username', 'operator_pelayanan')->firstOrFail();
        $this->activateUser($serviceOperator, 'operator_pelayanan');
        $this->assertFalse($serviceOperator->hasPermission('administrasi_desa.view'));
        $this->assertFalse($serviceOperator->hasPermission('peraturan_desa.view'));
        Livewire::test(Dashboard::class)->assertDontSee('Administrasi Desa');

        $permission = Permission::query()->where('code', 'peraturan_desa.manage')->firstOrFail();
        $this->assertSame('Buku Peraturan di Desa', PermissionCatalog::module($permission->module)['label']);
    }

    public function test_village_scope_prevents_access_to_another_villages_register(): void
    {
        $operator = $this->activate('operator_desa');
        $outsideVillage = Village::query()->whereKeyNot($operator->scope_id)->firstOrFail();
        $outsideAuthor = User::query()->where('username', 'super_admin')->firstOrFail();
        $regulation = VillageRegulation::query()->create([
            'village_id' => $outsideVillage->id,
            'regulation_type' => 'HEAD_REGULATION',
            'regulation_number' => '1 Tahun 2026',
            'stipulated_at' => '2026-01-02',
            'title' => 'Peraturan dari Desa Lain',
            'summary' => 'Tidak boleh terlihat di luar cakupan desa.',
            'created_by' => $outsideAuthor->id,
            'updated_by' => $outsideAuthor->id,
        ]);

        $component = Livewire::test(VillageRegulations::class)
            ->assertDontSee('Peraturan dari Desa Lain');

        $component->call('showDetail', $regulation->uid)->assertNotFound();
    }

    private function activate(string $username): User
    {
        $user = User::query()->where('username', $username)->firstOrFail();
        $this->activateUser($user, $username);

        return $user;
    }

    private function activateUser(User $user, string $roleCode): void
    {
        $this->actingAs($user);
        session([
            'smart_village_role' => str_contains($roleCode, 'kabupaten') ? 'regency' : (str_contains($roleCode, 'kecamatan') ? 'district' : 'village'),
            'smart_village_role_code' => $roleCode,
            'smart_village_user_id' => $user->id,
            'smart_village_user_name' => $user->name,
        ]);
    }
}
