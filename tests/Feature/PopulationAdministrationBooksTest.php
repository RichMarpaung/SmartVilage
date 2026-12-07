<?php

namespace Tests\Feature;

use App\Actions\ManagePopulationMonthlyRecap;
use App\Actions\RecordPopulationRegisterEvent;
use App\Livewire\Dashboard;
use App\Livewire\PopulationAdministrationBooks;
use App\Livewire\UserManagement;
use App\Models\MovementRegistration;
use App\Models\NeighborhoodUnit;
use App\Models\Permission;
use App\Models\PopulationRegisterEvent;
use App\Models\Resident;
use App\Models\Role;
use App\Models\TemporaryResidentVisit;
use App\Models\User;
use App\Models\UserActivityLog;
use App\Models\Village;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PopulationAdministrationBooksTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_operator_can_open_all_books_and_record_a_temporary_resident_without_duplicate_resident_data(): void
    {
        $operator = $this->activate('operator_desa');

        Livewire::test(Dashboard::class)
            ->assertSee('Buku Desa')
            ->call('showPage', 'village_books')
            ->assertSee('Buku Administrasi Penduduk')
            ->call('showPage', 'population_administration_books')
            ->assertSet('activePage', 'population_administration_books')
            ->assertSee('Buku Induk Penduduk');

        Livewire::test(PopulationAdministrationBooks::class)
            ->assertSee('Buku Induk Penduduk')
            ->assertSee('Buku Mutasi Penduduk Desa')
            ->assertSee('Buku Rekapitulasi Jumlah Penduduk')
            ->assertSee('Buku Penduduk Sementara')
            ->assertSee('Buku KTP dan KK')
            ->call('selectTab', 'sementara')
            ->call('openCreate')
            ->set('visitForm.full_name', 'Tamu Administrasi')
            ->set('visitForm.gender', 'FEMALE')
            ->set('visitForm.identity_number', '7371000000000001')
            ->set('visitForm.birth_date', '1995-01-02')
            ->set('visitForm.origin_address', 'Kota Makassar')
            ->set('visitForm.destination_type', 'OTHER')
            ->set('visitForm.visited_name', 'Rumah Singgah Desa')
            ->set('visitForm.visited_address', 'Dusun Jampu')
            ->call('saveVisit')
            ->assertHasNoErrors()
            ->assertSee('Tamu Administrasi');

        $this->assertDatabaseHas('temporary_resident_visits', [
            'village_id' => $operator->scope_id,
            'full_name' => 'Tamu Administrasi',
            'sequence' => 1,
            'status' => 'ACTIVE',
        ]);
        $this->assertSame(1, TemporaryResidentVisit::where('full_name', 'Tamu Administrasi')->count());
    }

    public function test_approved_movement_is_snapshotted_once_and_recap_uses_the_register(): void
    {
        $operator = $this->activate('operator_desa');
        $local = Village::findOrFail($operator->scope_id);
        $outside = Village::whereKeyNot($local->id)->firstOrFail();
        $resident = Resident::query()->where('village_id', $local->id)->where('verification_status', 'VERIFIED')->firstOrFail();
        $movement = MovementRegistration::create([
            'registration_number' => 'PDH-REGISTER-UJI', 'movement_type' => 'DEPARTURE', 'resident_id' => $resident->id,
            'nik' => $resident->nik, 'family_card_number' => $resident->family_card_number, 'full_name' => $resident->full_name,
            'nickname' => 'Uji', 'gender' => $resident->gender, 'citizenship' => $resident->citizenship,
            'family_relationship' => $resident->family_relationship, 'birth_place' => $resident->birth_place,
            'birth_date' => $resident->birth_date, 'origin_village_id' => $local->id, 'destination_village_id' => $outside->id,
            'local_hamlet_id' => $resident->hamlet_id, 'local_neighborhood_unit_id' => $resident->neighborhood_unit_id,
            'origin_address' => $resident->current_address, 'destination_address' => 'Desa Tujuan Uji',
            'movement_date' => now()->toDateString(), 'movement_reason' => 'Pindah domisili', 'movement_classification' => 'INDIVIDUAL',
            'family_members_count' => 1, 'reporter_name' => $operator->name, 'reporter_relationship' => 'SELF',
            'status' => 'APPROVED', 'submitted_by' => $operator->id, 'approved_by' => $operator->id, 'approved_at' => now(),
        ]);

        $recorder = app(RecordPopulationRegisterEvent::class);
        $first = $recorder->handle($operator, $movement);
        $second = $recorder->handle($operator, $movement);

        $this->assertTrue($first->is($second));
        $this->assertDatabaseCount('population_register_events', 1);
        $this->assertSame(1, $first->mutation_sequence);

        $recap = app(ManagePopulationMonthlyRecap::class)->prepare($operator, $local->id, (int) now()->format('Y'), (int) now()->format('n'));
        $row = $recap->rows->firstWhere('hamlet_id', $resident->hamlet_id);
        $field = 'departure_'.($resident->citizenship === 'FOREIGN_CITIZEN' ? 'wna' : 'wni').'_'.($resident->gender === 'FEMALE' ? 'female' : 'male');
        $this->assertSame(1, (int) $row->{$field});
        $this->assertSame(0, PopulationRegisterEvent::where('event_type', 'BIRTH')->whereNotNull('mutation_sequence')->count());
    }

    public function test_each_book_can_be_printed_and_cross_village_or_rt_access_is_rejected(): void
    {
        $operator = $this->activate('operator_desa');
        app(ManagePopulationMonthlyRecap::class)->prepare($operator, (int) $operator->scope_id, (int) now()->format('Y'), (int) now()->format('n'));

        foreach (['induk', 'mutasi', 'rekap', 'sementara', 'ktp_kk'] as $book) {
            $response = $this->get(route('population-administration-books.print', [
                'book' => $book, 'village_id' => $operator->scope_id,
                'year' => now()->year, 'month' => now()->month,
            ]));
            $this->assertPdfResponse($response);
        }
        $this->assertSame(5, UserActivityLog::where('action', 'POPULATION_ADMINISTRATION_BOOK_PRINTED')->count());

        $outside = Village::whereKeyNot($operator->scope_id)->firstOrFail();
        $this->get(route('population-administration-books.print', [
            'book' => 'induk', 'village_id' => $outside->id, 'year' => now()->year, 'month' => now()->month,
        ]))->assertForbidden();

        $rtScope = NeighborhoodUnit::query()->whereHas('hamlet', fn ($query) => $query->where('village_id', $operator->scope_id))->firstOrFail();
        $rtRole = Role::where('code', 'ketua_rt')->firstOrFail();
        $rtRole->permissions()->syncWithoutDetaching(Permission::query()->whereIn('code', [
            'administrasi_penduduk.view', 'administrasi_penduduk.manage', 'administrasi_penduduk.export',
        ])->pluck('id'));
        $rt = User::create(['name' => 'Ketua RT Buku', 'email' => 'rt-buku@example.test', 'username' => 'rt_buku', 'password' => 'Password123!', 'scope_type' => 'neighborhood_unit', 'scope_id' => $rtScope->id, 'is_active' => true]);
        $rt->roles()->attach($rtRole);
        $this->actingAs($rt);
        session([
            'smart_village_role' => 'village',
            'smart_village_role_code' => 'ketua_rt',
            'smart_village_user_id' => $rt->id,
            'smart_village_user_name' => $rt->name,
        ]);
        Livewire::test(PopulationAdministrationBooks::class)->assertForbidden();
        $this->get(route('population-administration-books.print', [
            'book' => 'induk', 'village_id' => $operator->scope_id, 'year' => now()->year, 'month' => now()->month,
        ]))->assertForbidden();
    }

    public function test_user_management_rejects_village_wide_book_permissions_for_rt_and_rw_roles(): void
    {
        $this->activate('super_admin');
        $permissionId = Permission::query()->where('code', 'administrasi_penduduk.view')->value('id');

        foreach (['ketua_rt', 'ketua_rw'] as $roleCode) {
            $role = Role::query()->where('code', $roleCode)->firstOrFail();

            Livewire::test(UserManagement::class, ['section' => 'user_roles'])
                ->call('openRoleAccess', $role->uid)
                ->set('selectedPermissions', [(string) $permissionId])
                ->call('saveRoleAccess')
                ->assertHasErrors(['selectedPermissions']);
        }
    }

    private function activate(string $username): User
    {
        $user = User::where('username', $username)->firstOrFail();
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
