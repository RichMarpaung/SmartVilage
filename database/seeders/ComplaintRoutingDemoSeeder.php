<?php

namespace Database\Seeders;

use App\Models\ComplaintCategory;
use App\Models\ComplaintRoutingRule;
use App\Models\Institution;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\Village;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class ComplaintRoutingDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Contoh penerima pengaduan hanya boleh di-seed di lingkungan local atau testing.');
        }

        DB::transaction(function (): void {
            $village = Village::query()->where('code', '73.12.02.2005')->firstOrFail();
            $coordinator = User::query()->where('username', 'sekretaris_desa')->firstOrFail();
            $role = Role::query()->firstOrCreate(
                ['code' => 'petugas_pengaduan_demo'],
                ['name' => 'Petugas Pengaduan (Demo)', 'description' => 'Penerima pengaduan simulasi untuk Desa Jampu.', 'is_system' => false],
            );
            if (! $role->uid) {
                $role->forceFill(['uid' => (string) Str::ulid()])->saveQuietly();
            }
            $role->permissions()->syncWithoutDetaching(
                Permission::query()->whereIn('code', ['pengaduan.view', 'pengaduan.follow_up', 'pengaduan.resolve', 'pengaduan.download'])->pluck('id'),
            );

            $recipients = [];
            foreach ([
                'pupr' => ['Petugas Simulasi PUPR Jampu', 'dinas_pupr'],
                'dishub' => ['Petugas Simulasi Perhubungan Jampu', 'dinas_perhubungan'],
                'puskesmas' => ['Petugas Simulasi Puskesmas Jampu', 'puskesmas'],
                'damkar' => ['Petugas Simulasi Damkar Jampu', 'dinas_pemadam_kebakaran'],
                'bpbd' => ['Petugas Simulasi BPBD Jampu', 'bpbd'],
            ] as $key => [$name, $institutionCode]) {
                $institution = Institution::query()->where('code', $institutionCode)->firstOrFail();
                $user = User::query()->firstOrCreate(
                    ['username' => 'demo_pengaduan_'.$key.'_jampu'],
                    [
                        'name' => $name,
                        'email' => 'demo.pengaduan.'.$key.'.jampu@smart-village.test',
                        'password' => 'password',
                        'scope_type' => 'village',
                        'scope_id' => $village->id,
                        'institution_id' => $institution->id,
                        'is_active' => true,
                        'email_verified_at' => now(),
                    ],
                );
                if (! $user->uid) {
                    $user->forceFill(['uid' => (string) Str::ulid()])->saveQuietly();
                }
                if (! $user->institution_id) {
                    $user->update(['institution_id' => $institution->id]);
                }
                $user->roles()->syncWithoutDetaching([$role->id]);
                $recipients[$key] = [
                    'user_id' => $user->id,
                    'institution_id' => $institution->id,
                ];
            }

            foreach ([
                ['INFRASTRUKTUR', 'NORMAL', 1440, 10080, ['pupr']],
                ['KEBAKARAN', 'EMERGENCY', 5, 120, ['damkar', 'bpbd']],
                ['KECELAKAAN', 'EMERGENCY', 10, 180, ['dishub', 'puskesmas']],
            ] as [$categoryCode, $urgency, $responseMinutes, $resolutionMinutes, $recipientKeys]) {
                $rule = ComplaintRoutingRule::query()->firstOrCreate(
                    [
                        'village_id' => $village->id,
                        'complaint_category_id' => ComplaintCategory::query()->whereNull('village_id')->where('code', $categoryCode)->firstOrFail()->id,
                        'urgency' => $urgency,
                    ],
                    [
                        'response_sla_minutes' => $responseMinutes,
                        'resolution_sla_minutes' => $resolutionMinutes,
                        'is_active' => true,
                        'updated_by' => $coordinator->id,
                    ],
                );
                if ($rule->wasRecentlyCreated) {
                    $rule->recipients()->createMany(array_map(fn (string $key) => $recipients[$key], $recipientKeys));
                }
            }
        });
    }
}
