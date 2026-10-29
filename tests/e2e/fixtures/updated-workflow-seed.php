<?php

use App\Models\FamilyCard;
use App\Models\FinanceAccountCode;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

ob_start();
require __DIR__.'/workflow-seed.php';
$references = json_decode(ob_get_clean(), true, flags: JSON_THROW_ON_ERROR);
$card = FamilyCard::where('uid', $references['family_uid'])->firstOrFail();
$user = User::firstOrCreate(['username' => 'e2e_updates_bumdes'], [
    'name' => 'Direktur BUM Desa E2E', 'email' => 'updates-bumdes@example.test', 'password' => Hash::make('password'),
    'scope_type' => 'village', 'scope_id' => $card->village_id, 'is_active' => true, 'must_change_password' => false,
]);
$user->roles()->sync([Role::where('code', 'direktur_bumdes')->firstOrFail()->id]);
$references['receipt_code'] = FinanceAccountCode::where('type', 'RECEIPT')->where('is_postable', true)->firstOrFail()->code;
$references['expense_code'] = FinanceAccountCode::where('type', 'EXPENSE')->where('is_postable', true)->firstOrFail()->code;
echo json_encode($references);
