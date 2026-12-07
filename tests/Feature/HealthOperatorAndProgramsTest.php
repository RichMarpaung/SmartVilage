<?php

namespace Tests\Feature;

use App\Actions\AuthenticatePortalUser;
use App\Livewire\CitizenHealthPortal;
use App\Livewire\HealthWorkspace;
use App\Models\District;
use App\Models\FamilyCard;
use App\Models\HealthProgram;
use App\Models\HealthProgramRegistration;
use App\Models\Institution;
use App\Models\Province;
use App\Models\Regency;
use App\Models\Resident;
use App\Models\Role;
use App\Models\User;
use App\Models\Village;
use App\Notifications\HealthProgramPublishedNotification;
use Database\Seeders\HealthOperatorRoleSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\StuntingPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class HealthOperatorAndProgramsTest extends TestCase
{
    use RefreshDatabase;

    private District $district;

    private Village $village;

    private Village $otherVillage;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->seed(StuntingPermissionSeeder::class);
        $this->seed(HealthOperatorRoleSeeder::class);

        $province = Province::query()->create(['code' => '76', 'name' => 'Sulawesi Barat']);
        $regency = Regency::query()->create(['province_id' => $province->id, 'code' => '76.06', 'name' => 'Mamuju Tengah']);
        $this->district = District::query()->create(['regency_id' => $regency->id, 'code' => '76.06.04', 'name' => 'Topoyo']);
        $this->village = Village::query()->create(['district_id' => $this->district->id, 'code' => '76.06.04.2002', 'name' => 'Topoyo', 'type' => 'DESA']);
        $this->otherVillage = Village::query()->create(['district_id' => $this->district->id, 'code' => '76.06.04.2003', 'name' => 'Tabolang', 'type' => 'DESA']);
    }

    public function test_puskesmas_operator_can_authenticate_publish_immunization_notify_citizens_and_serve_queue(): void
    {
        $puskesmasInst = Institution::query()->create([
            'uid' => (string) Str::ulid(),
            'code' => 'PKM-TOPOYO',
            'name' => 'Puskesmas Topoyo',
            'type' => 'HEALTH_FACILITY',
            'is_active' => true,
        ]);

        $operator = $this->createUserWithRole('operator_puskesmas', 'district', $this->district->id, $puskesmasInst->id);
        [$citizenUser, $parent, $child] = $this->createCitizenFamily($this->village, '7606041005180001');
        [, $outsider] = $this->createCitizenFamily($this->otherVillage, '7606041005189999');

        [$authUser, $roleCode, $portal] = app(AuthenticatePortalUser::class)->handle($operator->email, 'password');
        $this->assertSame($operator->id, $authUser->id);
        $this->assertSame('operator_puskesmas', $roleCode);
        $this->assertSame('district', $portal);

        // Operator Puskesmas creates & publishes immunization schedule and notifies citizens
        $this->actingAs($operator)->withSession(['smart_village_role' => 'district', 'smart_village_role_code' => 'operator_puskesmas']);

        Livewire::test(HealthWorkspace::class, ['section' => 'health_programs'])
            ->call('saveProgram', [
                'title' => 'Imunisasi Polio Balita Topoyo',
                'category' => 'IMMUNIZATION',
                'target_group' => 'TODDLER',
                'village_id' => $this->village->id,
                'location_name' => 'UPTD Puskesmas Topoyo',
                'event_date' => now()->addDays(3)->toDateString(),
                'start_time' => '08:00',
                'end_time' => '12:00',
                'quota' => 50,
                'status' => 'OPEN',
                'notify_citizens' => true,
            ])
            ->assertHasNoErrors();

        $program = HealthProgram::query()->where('title', 'Imunisasi Polio Balita Topoyo')->firstOrFail();
        $this->assertSame(1, $program->notified_count);
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $citizenUser->id,
            'type' => HealthProgramPublishedNotification::class,
        ]);

        // Citizen registers their child (in same KK) for immunization
        $this->actingAs($citizenUser)->withSession(['smart_village_role' => 'citizen', 'smart_village_role_code' => 'masyarakat']);

        Livewire::test(CitizenHealthPortal::class)
            ->assertSee('Imunisasi Polio Balita Topoyo')
            ->call('register', $program->uid, $child->id, 'Imunisasi Polio 2')
            ->assertHasNoErrors();

        $registration = HealthProgramRegistration::query()
            ->where('health_program_id', $program->id)
            ->where('resident_id', $child->id)
            ->firstOrFail();
        $this->assertSame(1, $registration->queue_number);
        $this->assertSame('REGISTERED', $registration->status);

        // Citizen cannot register a resident outside their KK
        Livewire::test(CitizenHealthPortal::class)
            ->call('register', $program->uid, $outsider->id)
            ->assertForbidden();

        // Operator Puskesmas marks child as ATTENDED then SERVED
        $this->actingAs($operator)->withSession(['smart_village_role' => 'district', 'smart_village_role_code' => 'operator_puskesmas']);

        Livewire::test(HealthWorkspace::class, ['section' => 'health_programs'])
            ->call('updateRegistrationStatus', $registration->uid, 'SERVED')
            ->assertHasNoErrors();

        $this->assertSame('SERVED', $registration->fresh()->status);
        $this->assertNotNull($registration->fresh()->served_at);
    }

    public function test_operator_desa_kasi_kesejahteraan_bidan_and_kader_retain_health_access(): void
    {
        foreach (['operator_desa', 'kasi_kesejahteraan', 'bidan', 'kader_posyandu'] as $roleCode) {
            $user = $this->createUserWithRole($roleCode, 'village', $this->village->id);

            $this->actingAs($user)->withSession(['smart_village_role' => 'village', 'smart_village_role_code' => $roleCode]);

            Livewire::test(HealthWorkspace::class, ['section' => 'health_programs'])
                ->call('saveProgram', [
                    'title' => "Posyandu oleh {$roleCode}",
                    'category' => 'POSYANDU',
                    'target_group' => 'TODDLER',
                    'village_id' => $this->village->id,
                    'location_name' => 'Posyandu Topoyo',
                    'event_date' => now()->addDays(5)->toDateString(),
                    'start_time' => '08:30',
                    'end_time' => '11:30',
                    'status' => 'OPEN',
                    'notify_citizens' => false,
                ])
                ->assertHasNoErrors();

            $this->assertDatabaseHas('health_programs', [
                'title' => "Posyandu oleh {$roleCode}",
                'village_id' => $this->village->id,
            ]);
        }
    }

    public function test_citizen_can_cancel_own_pending_registration_and_cannot_access_operator_health_workspace(): void
    {
        [$citizenUser, $parent] = $this->createCitizenFamily($this->village, '7606041005180002');
        $program = HealthProgram::query()->create([
            'district_id' => $this->district->id,
            'village_id' => $this->village->id,
            'title' => 'Cek Kesehatan Gratis Topoyo',
            'category' => 'FREE_CHECKUP',
            'target_group' => 'ALL',
            'location_name' => 'Pustu Topoyo',
            'event_date' => now()->addDays(6)->toDateString(),
            'start_time' => '08:00',
            'end_time' => '12:00',
            'status' => 'OPEN',
        ]);

        $this->actingAs($citizenUser)->withSession(['smart_village_role' => 'citizen', 'smart_village_role_code' => 'masyarakat']);

        // Citizen cannot open operator HealthWorkspace
        Livewire::test(HealthWorkspace::class)->assertForbidden();

        // Register then cancel
        Livewire::test(CitizenHealthPortal::class)
            ->call('register', $program->uid, $parent->id)
            ->assertHasNoErrors();

        $reg = HealthProgramRegistration::query()->where('health_program_id', $program->id)->firstOrFail();

        Livewire::test(CitizenHealthPortal::class)
            ->call('cancelRegistration', $reg->uid)
            ->assertHasNoErrors();

        $this->assertSame('CANCELLED', $reg->fresh()->status);
    }

    public function test_serving_program_attendee_auto_routes_stunted_toddler_to_stunting_and_disease_to_diseases(): void
    {
        $operator = $this->createUserWithRole('operator_desa', 'village', $this->village->id);
        [$citizenUser, $parent, $child] = $this->createCitizenFamily($this->village, '7606041005180009');

        $program = HealthProgram::query()->create([
            'district_id' => $this->district->id,
            'village_id' => $this->village->id,
            'title' => 'Posyandu & Imunisasi Terpadu Topoyo',
            'category' => 'POSYANDU',
            'target_group' => 'TODDLER',
            'location_name' => 'Posyandu Melati Topoyo',
            'event_date' => now()->toDateString(),
            'start_time' => '08:00',
            'end_time' => '12:00',
            'status' => 'OPEN',
        ]);

        $reg = HealthProgramRegistration::query()->create([
            'health_program_id' => $program->id,
            'resident_id' => $child->id,
            'registered_by_user_id' => $citizenUser->id,
            'queue_number' => 1,
            'ticket_code' => 'KES-AUTO01-001',
            'status' => 'REGISTERED',
        ]);

        $this->actingAs($operator)->withSession(['smart_village_role' => 'village', 'smart_village_role_code' => 'operator_desa']);

        // 18-month-old boy with height 72 cm (< -3 SD WHO = SEVERELY_STUNTED) + ISPA finding
        Livewire::test(HealthWorkspace::class, ['section' => 'health_programs'])
            ->call('recordProgramServiceOutcome', $reg->uid, [
                'weight_kg' => '8.0',
                'height_cm' => '72.0',
                'method' => 'LENGTH',
                'has_disease' => true,
                'disease_name' => 'ISPA Ringan',
                'disease_category' => 'INFECTIOUS',
                'disease_severity' => 'MILD',
                'disease_symptoms' => 'Batuk pilek 2 hari',
                'service_notes' => 'Imunisasi + pengukuran rutin Posyandu',
            ])
            ->assertHasNoErrors();

        $this->assertSame('SERVED', $reg->fresh()->status);
        $this->assertDatabaseHas('resident_health_measurements', ['resident_id' => $child->id]);
        $this->assertDatabaseHas('stunting_subjects', ['resident_id' => $child->id, 'kind' => 'CHILD']);
        $this->assertDatabaseHas('stunting_records', ['village_id' => $this->village->id, 'kind' => 'MEASUREMENT', 'status' => 'SUBMITTED']);
        $this->assertDatabaseHas('resident_disease_records', ['resident_id' => $child->id, 'disease_name' => 'ISPA Ringan']);
    }

    private function createUserWithRole(string $roleCode, string $scopeType, int $scopeId, ?int $institutionId = null): User
    {
        $role = Role::query()->where('code', $roleCode)->firstOrFail();
        $user = User::query()->create([
            'uid' => (string) Str::ulid(),
            'name' => 'User '.$roleCode,
            'username' => $roleCode.'_'.Str::lower(Str::random(4)),
            'email' => $roleCode.'_'.Str::lower(Str::random(4)).'@smart-village.test',
            'password' => Hash::make('password'),
            'scope_type' => $scopeType,
            'scope_id' => $scopeId,
            'institution_id' => $institutionId,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $user->roles()->attach($role->id);

        return $user;
    }

    /**
     * @return array{0: User, 1: Resident, 2: Resident}
     */
    private function createCitizenFamily(Village $village, string $kkNumber): array
    {
        $card = FamilyCard::query()->create([
            'uid' => (string) Str::ulid(),
            'number' => $kkNumber,
            'address' => 'Dusun Topoyo',
            'village_id' => $village->id,
            'status' => 'ACTIVE',
        ]);

        $nikBase = '760604'.str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
        $parent = Resident::query()->create([
            'uid' => (string) Str::ulid(),
            'nik' => $nikBase.'0001',
            'family_card_id' => $card->id,
            'family_card_number' => $kkNumber,
            'full_name' => 'Ibu Warga '.$village->name,
            'gender' => 'FEMALE',
            'birth_place' => 'Topoyo',
            'birth_date' => '1992-04-10',
            'religion' => 'ISLAM',
            'marital_status' => 'MARRIED',
            'citizenship' => 'WNI',
            'current_address' => 'Dusun Topoyo',
            'family_relationship' => 'HEAD',
            'village_id' => $village->id,
            'life_status' => 'ALIVE',
            'verification_status' => 'VERIFIED',
        ]);

        $child = Resident::query()->create([
            'uid' => (string) Str::ulid(),
            'nik' => $nikBase.'0002',
            'family_card_id' => $card->id,
            'family_card_number' => $kkNumber,
            'full_name' => 'Anak Balita '.$village->name,
            'gender' => 'MALE',
            'birth_place' => 'Topoyo',
            'birth_date' => now()->subMonths(18)->toDateString(),
            'religion' => 'ISLAM',
            'marital_status' => 'SINGLE',
            'citizenship' => 'WNI',
            'current_address' => 'Dusun Topoyo',
            'family_relationship' => 'CHILD',
            'village_id' => $village->id,
            'life_status' => 'ALIVE',
            'verification_status' => 'VERIFIED',
        ]);

        $citizenRole = Role::query()->where('code', 'masyarakat')->firstOrFail();
        $user = User::query()->create([
            'uid' => (string) Str::ulid(),
            'resident_id' => $parent->id,
            'name' => $parent->full_name,
            'username' => 'warga_'.Str::lower(Str::random(5)),
            'email' => 'warga_'.Str::lower(Str::random(5)).'@smart-village.test',
            'password' => Hash::make('password'),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $user->roles()->attach($citizenRole->id);

        return [$user, $parent, $child];
    }
}
