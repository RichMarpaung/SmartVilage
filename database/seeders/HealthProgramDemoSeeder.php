<?php

namespace Database\Seeders;

use App\Models\District;
use App\Models\Hamlet;
use App\Models\HealthFacility;
use App\Models\HealthProgram;
use App\Models\Institution;
use App\Models\Role;
use App\Models\StuntingStaffAssignment;
use App\Models\User;
use App\Models\Village;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class HealthProgramDemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(HealthOperatorRoleSeeder::class);

        $district = District::query()->where('code', '76.06.04')->first()
            ?? District::query()->first();
        $village = Village::query()->where('code', '76.06.04.2002')->first()
            ?? ($district ? Village::query()->where('district_id', $district->id)->first() : Village::query()->first());

        if (! $district || ! $village) {
            return;
        }

        $puskesmasInst = Institution::query()->where('code', 'PKM-TOPOYO')->first()
            ?? Institution::query()->where('code', 'puskesmas')->first();

        $passwordHash = Hash::make('password');

        $demoAccounts = [
            [
                'role' => 'operator_puskesmas',
                'username' => 'operator_puskesmas_topoyo',
                'email' => 'operator.puskesmas.topoyo@mamujutengah.test',
                'name' => 'Operator Puskesmas Topoyo',
                'phone' => '082295900001',
                'scope_type' => 'district',
                'scope_id' => $district->id,
                'institution_id' => $puskesmasInst?->id,
            ],
            [
                'role' => 'bidan',
                'username' => 'bidan_topoyo',
                'email' => 'bidan.topoyo@mamujutengah.test',
                'name' => 'Bidan Desa Topoyo',
                'phone' => '082295900002',
                'scope_type' => 'village',
                'scope_id' => $village->id,
                'institution_id' => $puskesmasInst?->id,
            ],
            [
                'role' => 'kader_posyandu',
                'username' => 'kader_posyandu_topoyo',
                'email' => 'kader.posyandu.topoyo@mamujutengah.test',
                'name' => 'Kader Posyandu Topoyo',
                'phone' => '082295900003',
                'scope_type' => 'village',
                'scope_id' => $village->id,
                'institution_id' => $puskesmasInst?->id,
            ],
        ];

        $puskesmasOperator = null;
        foreach ($demoAccounts as $acc) {
            $role = Role::query()->where('code', $acc['role'])->first();
            if (! $role) {
                continue;
            }

            $user = User::query()->updateOrCreate(
                ['email' => $acc['email']],
                [
                    'uid' => User::query()->where('email', $acc['email'])->value('uid') ?? (string) Str::ulid(),
                    'username' => $acc['username'],
                    'name' => $acc['name'],
                    'phone' => $acc['phone'],
                    'password' => $passwordHash,
                    'scope_type' => $acc['scope_type'],
                    'scope_id' => $acc['scope_id'],
                    'institution_id' => $acc['institution_id'],
                    'is_active' => true,
                    'email_verified_at' => now(),
                    'phone_verified_at' => now(),
                ],
            );
            $user->roles()->sync([$role->id]);

            if ($acc['role'] === 'operator_puskesmas') {
                $puskesmasOperator = $user;
            }

            if (in_array($acc['role'], ['bidan', 'kader_posyandu'], true)) {
                StuntingStaffAssignment::query()->firstOrCreate(
                    [
                        'user_id' => $user->id,
                        'village_id' => $village->id,
                        'role_code' => $acc['role'],
                    ],
                    [
                        'uid' => (string) Str::ulid(),
                        'posyandu_id' => null,
                        'reference' => 'SK-PKM-TOPOYO/'.strtoupper($acc['role']),
                        'created_by' => $puskesmasOperator?->id ?? $user->id,
                        'starts_at' => now()->subMonth()->toDateString(),
                        'ends_at' => null,
                    ],
                );
            }
        }

        $facilities = HealthFacility::query()->where('village_id', $village->id)->get();
        $puskesmasFacility = $facilities->firstWhere('facility_type', 'PUSKESMAS') ?? $facilities->first();
        $pustuFacility = $facilities->firstWhere('facility_type', 'PUSTU') ?? $puskesmasFacility;
        $poskesdesFacility = $facilities->firstWhere('facility_type', 'POSKESDES') ?? $puskesmasFacility;
        $firstHamlet = Hamlet::query()->where('village_id', $village->id)->first();

        $programs = [
            [
                'title' => 'Imunisasi Dasar Lengkap & Polio Balita Desa Topoyo',
                'category' => 'IMMUNIZATION',
                'target_group' => 'TODDLER',
                'vaccine_or_service' => 'Polio Tetes (OPV), BCG, DPT-HB-Hib, Campak Rubella (MR)',
                'health_facility_id' => $puskesmasFacility?->id,
                'location_name' => $puskesmasFacility?->name ?? 'UPTD Puskesmas Topoyo',
                'location_address' => $puskesmasFacility?->address ?? 'Jl. Poros Topoyo, Kecamatan Topoyo',
                'event_date' => now()->addDays(4)->toDateString(),
                'start_time' => '08:00',
                'end_time' => '12:00',
                'quota' => 60,
                'requirements' => 'Wajib membawa Buku KIA (Buku Pink), fotokopi Kartu Keluarga (KK), dan pastikan anak dalam kondisi sehat/tidak demam tinggi.',
                'description' => 'Pelayanan imunisasi dasar lengkap gratis bagi bayi dan balita usia 0–59 bulan oleh tim imunisasi Puskesmas Topoyo bersama Bidan Desa.',
                'officer_in_charge' => 'Bidan Nurul Hikmah, A.Md.Keb',
                'contact_phone' => '082295900001',
                'status' => 'OPEN',
            ],
            [
                'title' => 'Posyandu Rutin Balita, Penimbangan & Pemeriksaan Ibu Hamil (ANC)',
                'category' => 'POSYANDU',
                'target_group' => 'PREGNANT',
                'vaccine_or_service' => 'Timbang BB/TB, Pemberian Vitamin A, PMT Lokal, Cek Hb & Tensi Ibu Hamil',
                'health_facility_id' => $poskesdesFacility?->id,
                'hamlet_id' => $firstHamlet?->id,
                'location_name' => $poskesdesFacility?->name ?? 'Poskesdes & Posyandu Dusun Topoyo',
                'location_address' => $poskesdesFacility?->address ?? 'Dusun Topoyo, Desa Topoyo',
                'event_date' => now()->addDays(7)->toDateString(),
                'start_time' => '08:30',
                'end_time' => '11:30',
                'quota' => 50,
                'requirements' => 'Membawa Buku KIA / KMS dan KTP/KK untuk pencatatan gizi & kehamilan.',
                'description' => 'Kegiatan Posyandu bulanan terpadu untuk pemantauan tumbuh kembang balita, pencegahan stunting, dan pemeriksaan rutin ibu hamil.',
                'officer_in_charge' => 'Kader Posyandu & Bidan Desa Topoyo',
                'contact_phone' => '082295900002',
                'status' => 'OPEN',
            ],
            [
                'title' => 'Cek Kesehatan Gratis, Gula Darah & Posbindu Lansia',
                'category' => 'FREE_CHECKUP',
                'target_group' => 'ELDERLY',
                'vaccine_or_service' => 'Cek Tekanan Darah, Gula Darah Sewaktu, Asam Urat, Kolesterol & Konsultasi Dokter',
                'health_facility_id' => $pustuFacility?->id,
                'location_name' => $pustuFacility?->name ?? 'Pustu Topoyo',
                'location_address' => $pustuFacility?->address ?? 'Desa Topoyo, Kecamatan Topoyo',
                'event_date' => now()->addDays(11)->toDateString(),
                'start_time' => '08:00',
                'end_time' => '13:00',
                'quota' => 80,
                'requirements' => 'Membawa KTP dan kartu BPJS/KIS (jika ada). Layanan tidak dipungut biaya.',
                'description' => 'Pemeriksaan kesehatan gratis untuk deteksi dini hipertensi, diabetes melitus, serta konsultasi pengobatan rutin warga dewasa & lansia.',
                'officer_in_charge' => 'dr. Ahmad Fauzi (Tim PTM Puskesmas Topoyo)',
                'contact_phone' => '082295900001',
                'status' => 'OPEN',
            ],
        ];

        foreach ($programs as $item) {
            HealthProgram::query()->firstOrCreate(
                [
                    'village_id' => $village->id,
                    'title' => $item['title'],
                ],
                array_merge($item, [
                    'uid' => (string) Str::ulid(),
                    'district_id' => $district->id,
                    'village_id' => $village->id,
                    'institution_id' => $puskesmasInst?->id,
                    'published_at' => now(),
                    'created_by' => $puskesmasOperator?->id,
                    'updated_by' => $puskesmasOperator?->id,
                ]),
            );
        }
    }
}
