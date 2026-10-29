<?php

use App\Models\Role;
use App\Models\StuntingStaffAssignment;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageOrganization;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

require dirname(__DIR__, 3).'/vendor/autoload.php';
$app = require dirname(__DIR__, 3).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (! $app->environment('testing') || DB::connection()->getDatabaseName() !== '/private/tmp/smart-village-e2e.sqlite') {
    throw new RuntimeException('Browser fixtures may only use the isolated Playwright test database.');
}

$village = Village::query()->where('name', 'Jampu')->firstOrFail();
$posyandu = VillageOrganization::query()->firstOrCreate([
    'village_id' => $village->id, 'type' => 'POSYANDU', 'name' => 'Posyandu Uji Browser',
], ['is_active' => true]);

foreach (['direktur_bumdes', 'bidan'] as $roleCode) {
    $user = User::query()->updateOrCreate(['username' => 'e2e_'.$roleCode], [
        'name' => 'Petugas Uji Browser '.$roleCode,
        'email' => 'e2e-'.$roleCode.'@example.test', 'password' => Hash::make('password'),
        'scope_type' => 'village', 'scope_id' => $village->id,
        'is_active' => true, 'must_change_password' => false,
    ]);
    $user->roles()->sync([Role::query()->where('code', $roleCode)->firstOrFail()->id]);
    if ($roleCode === 'bidan') {
        StuntingStaffAssignment::query()->firstOrCreate([
            'user_id' => $user->id, 'village_id' => $village->id, 'posyandu_id' => $posyandu->id,
            'role_code' => $roleCode,
        ], ['starts_at' => today()->subYear(), 'reference' => 'E2E-VALIDASI', 'created_by' => $user->id]);
    }
}
