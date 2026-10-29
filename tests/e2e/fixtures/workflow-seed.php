<?php

use App\Models\CommunityUnit;
use App\Models\FamilyCard;
use App\Models\NeighborhoodUnit;
use App\Models\Role;
use App\Models\User;
use App\Models\Village;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

require dirname(__DIR__, 3).'/vendor/autoload.php';
$app = require dirname(__DIR__, 3).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (! $app->environment('testing') || DB::connection()->getDatabaseName() !== '/private/tmp/smart-village-e2e.sqlite') {
    throw new RuntimeException('Workflow fixtures require the isolated browser database.');
}

// Reference records and an account only. Business workflow records are created through the browser.
$village = Village::where('name', 'Jampu')->firstOrFail();
$card = FamilyCard::where('village_id', $village->id)->where('status', 'ACTIVE')->with('head')->firstOrFail();
$hamlet = $village->hamlets()->firstOrFail();
$rw = CommunityUnit::firstOrCreate(['hamlet_id' => $hamlet->id, 'number' => '97'], ['name' => 'RW E2E', 'is_active' => true]);
NeighborhoodUnit::firstOrCreate(['hamlet_id' => $hamlet->id, 'community_unit_id' => $rw->id, 'rt' => '97', 'rw' => '97'], ['is_active' => true]);
$user = User::firstOrCreate(['username' => 'e2e_workflow_rw'], [
    'name' => 'Ketua RW E2E', 'email' => 'workflow-rw@example.test', 'password' => Hash::make('password'),
    'scope_type' => 'community_unit', 'scope_id' => $rw->id, 'is_active' => true, 'must_change_password' => false,
]);
$user->roles()->sync([Role::where('code', 'ketua_rw')->firstOrFail()->id]);
echo json_encode(['family_uid' => $card->uid, 'family_number' => $card->number, 'family_head' => $card->head->full_name, 'hamlet' => $hamlet->name]);
