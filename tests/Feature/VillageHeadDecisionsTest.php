<?php

namespace Tests\Feature;

use App\Livewire\Dashboard;
use App\Livewire\VillageHeadDecisions;
use App\Models\Permission;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageHeadDecision;
use App\Support\PermissionCatalog;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class VillageHeadDecisionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_operator_can_record_every_column_and_open_detail_modal(): void
    {
        $operator = $this->activate('operator_desa');

        Livewire::test(VillageHeadDecisions::class)
            ->call('openCreate')
            ->set('form.decision_number', '12 Tahun 2026')
            ->set('form.decision_at', '2026-09-05')
            ->set('form.title', 'Tim Pengelola Sampah Desa')
            ->set('form.summary', 'Menetapkan susunan dan tugas tim pengelola sampah desa.')
            ->set('form.reported_number', '180/21/DS-2026')
            ->set('form.reported_at', '2026-09-06')
            ->set('form.notes', 'Disampaikan melalui kecamatan.')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('Catatan Buku Keputusan Kepala Desa berhasil ditambahkan.')
            ->assertSee('Tutup detail')
            ->assertSee('Tim Pengelola Sampah Desa');

        $this->assertDatabaseHas('village_head_decisions', [
            'village_id' => $operator->scope_id,
            'decision_number' => '12 Tahun 2026',
            'title' => 'Tim Pengelola Sampah Desa',
            'summary' => 'Menetapkan susunan dan tugas tim pengelola sampah desa.',
            'reported_number' => '180/21/DS-2026',
            'notes' => 'Disampaikan melalui kecamatan.',
            'created_by' => $operator->id,
            'updated_by' => $operator->id,
        ]);
        $decision = VillageHeadDecision::query()->sole();
        $this->assertSame('2026-09-05', $decision->decision_at->toDateString());
        $this->assertSame('2026-09-06', $decision->reported_at->toDateString());
        $this->assertDatabaseHas('user_activity_logs', [
            'actor_id' => $operator->id,
            'action' => 'VILLAGE_HEAD_DECISION_CREATED',
            'subject_type' => (new VillageHeadDecision)->getMorphClass(),
        ]);
    }

    public function test_reporting_number_and_date_must_be_entered_as_a_pair(): void
    {
        $this->activate('operator_desa');

        Livewire::test(VillageHeadDecisions::class)
            ->call('openCreate')
            ->set('form.decision_number', '13 Tahun 2026')
            ->set('form.decision_at', '2026-09-05')
            ->set('form.title', 'Petugas Pelayanan')
            ->set('form.summary', 'Menetapkan petugas pelayanan desa.')
            ->set('form.reported_number', '180/22/DS-2026')
            ->call('save')
            ->assertHasErrors(['form.reported_at' => 'required_with'])
            ->assertSee('Nomor dan tanggal pelaporan harus diisi berpasangan.');
    }

    public function test_official_a2_book_can_be_printed_without_column_number_row(): void
    {
        $operator = $this->activate('operator_desa');
        VillageHeadDecision::query()->create([
            'village_id' => $operator->scope_id,
            'decision_number' => '14 Tahun 2026',
            'decision_at' => '2026-09-05',
            'title' => 'Kader Desa',
            'summary' => 'Menetapkan kader desa.',
            'created_by' => $operator->id,
            'updated_by' => $operator->id,
        ]);

        $html = view('village-head-decisions.print', [
            'village' => Village::with('district.regency')->findOrFail($operator->scope_id),
            'decisions' => VillageHeadDecision::all(),
            'head' => null,
            'secretary' => null,
        ])->render();
        $this->assertStringContainsString('BUKU KEPUTUSAN KEPALA DESA', $html);
        $this->assertStringNotContainsString('A.2', $html);
        $this->assertStringNotContainsString('class="columns"', $html);

        $response = $this->get(route('village-head-decisions.print'));
        $response->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());
        $this->assertDatabaseHas('user_activity_logs', [
            'actor_id' => $operator->id,
            'action' => 'VILLAGE_HEAD_DECISION_BOOK_PRINTED',
        ]);
    }

    public function test_table_uses_twelve_row_pagination(): void
    {
        $operator = $this->activate('operator_desa');
        foreach (range(1, 13) as $number) {
            VillageHeadDecision::query()->create([
                'village_id' => $operator->scope_id,
                'decision_number' => $number.' Tahun 2026',
                'decision_at' => sprintf('2026-08-%02d', $number),
                'title' => 'Keputusan '.$number,
                'summary' => 'Materi keputusan '.$number.'.',
                'created_by' => $operator->id,
                'updated_by' => $operator->id,
            ]);
        }

        Livewire::test(VillageHeadDecisions::class)
            ->assertViewHas('table', fn (array $table) => $table['rows']->count() === 12 && $table['lastPage'] === 2)
            ->call('nextPage')
            ->assertSet('page', 2)
            ->assertViewHas('table', fn (array $table) => $table['rows']->count() === 1 && $table['from'] === 13);
    }

    public function test_permissions_menu_catalog_and_village_scope_are_enforced(): void
    {
        $this->assertDatabaseHas('permissions', ['code' => 'keputusan_kepala_desa.view', 'module' => 'keputusan_kepala_desa']);
        $this->assertDatabaseHas('permissions', ['code' => 'keputusan_kepala_desa.manage', 'module' => 'keputusan_kepala_desa']);

        foreach (['admin_kabupaten', 'admin_kecamatan', 'kepala_desa', 'sekretaris_desa', 'kaur_tata_usaha', 'operator_desa'] as $role) {
            $user = User::query()->where('username', $role)->firstOrFail();
            $this->activateUser($user, $role);
            $this->assertTrue($user->hasPermission('keputusan_kepala_desa.view'));
        }

        foreach (['sekretaris_desa', 'kaur_tata_usaha', 'operator_desa'] as $role) {
            $user = User::query()->where('username', $role)->firstOrFail();
            $this->activateUser($user, $role);
            $this->assertTrue($user->hasPermission('keputusan_kepala_desa.manage'));
        }

        $head = User::query()->where('username', 'kepala_desa')->firstOrFail();
        $this->activateUser($head, 'kepala_desa');
        $this->assertFalse($head->hasPermission('keputusan_kepala_desa.manage'));
        Livewire::test(Dashboard::class)
            ->assertSee('Buku Desa')
            ->call('showPage', 'village_books')
            ->assertSee('Buku Peraturan di Desa')
            ->assertSee('Buku Keputusan Kepala Desa')
            ->call('showPage', 'administration_head_decisions')
            ->assertSee('Buku Keputusan Kepala Desa');

        $permission = Permission::query()->where('code', 'keputusan_kepala_desa.manage')->firstOrFail();
        $this->assertSame('Keputusan Kepala Desa', PermissionCatalog::module($permission->module)['label']);
        $this->assertEqualsCanonicalizing([
            'administrasi_desa.view',
            'keputusan_kepala_desa.view',
            'keputusan_kepala_desa.manage',
        ], PermissionCatalog::withDependencies(['keputusan_kepala_desa.manage']));

        $operator = $this->activate('operator_desa');
        $outsideVillage = Village::query()->whereKeyNot($operator->scope_id)->firstOrFail();
        $outsideAuthor = User::query()->where('username', 'super_admin')->firstOrFail();
        $outside = VillageHeadDecision::query()->create([
            'village_id' => $outsideVillage->id,
            'decision_number' => '99 Tahun 2026',
            'decision_at' => '2026-01-01',
            'title' => 'Keputusan dari Desa Lain',
            'summary' => 'Tidak boleh terlihat.',
            'created_by' => $outsideAuthor->id,
            'updated_by' => $outsideAuthor->id,
        ]);
        $component = Livewire::test(VillageHeadDecisions::class)->assertDontSee('Keputusan dari Desa Lain');

        $component->call('showDetail', $outside->uid)->assertNotFound();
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
            'smart_village_role' => in_array($roleCode, ['super_admin', 'admin_kabupaten', 'admin_kecamatan'], true) ? str_replace('_', '-', $roleCode) : 'village',
            'smart_village_role_code' => $roleCode,
            'smart_village_user_name' => $user->name,
        ]);
    }
}
