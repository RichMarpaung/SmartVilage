<?php

use App\Actions\ManageSocialAssistanceApplication;
use App\Actions\ManageSocialAssistanceProgram;
use App\Models\CitizenRegistration;
use App\Models\CommunityUnit;
use App\Models\ComplaintCategory;
use App\Models\FamilyCard;
use App\Models\FamilySocioeconomicProfile;
use App\Models\Hamlet;
use App\Models\NeighborhoodUnit;
use App\Models\Resident;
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
    throw new RuntimeException('Isolated test database required');
}
if (CitizenRegistration::where('tracking_hash', hash('sha256', 'audit-e2e'))->exists()) {
    echo json_encode(['family_number' => FamilyCard::whereHas('village', fn ($q) => $q->where('name', 'Jampu'))->where('status', 'ACTIVE')->firstOrFail()->number]);
    exit;
}
$village = Village::where('name', 'Jampu')->firstOrFail();
$hamlet = Hamlet::where('village_id', $village->id)->firstOrFail();
$rw = CommunityUnit::firstOrCreate(['hamlet_id' => $hamlet->id, 'number' => '98'], ['name' => 'RW Audit', 'is_active' => true]);
NeighborhoodUnit::firstOrCreate(['hamlet_id' => $hamlet->id, 'community_unit_id' => $rw->id, 'rt' => '98', 'rw' => '98'], ['is_active' => true]);
$user = User::updateOrCreate(['username' => 'e2e_audit_rw'], ['name' => 'Ketua RW Audit', 'email' => 'rw-audit@example.test', 'password' => Hash::make('password'), 'scope_type' => 'community_unit', 'scope_id' => $rw->id, 'is_active' => true, 'must_change_password' => false]);
$user->roles()->sync([Role::where('code', 'ketua_rw')->firstOrFail()->id]);
ComplaintCategory::firstOrCreate(['code' => 'AUDIT_DOC', 'village_id' => $village->id], ['name' => 'Kategori Audit Dokumen', 'default_priority' => 'NORMAL', 'verification_sla_hours' => 24, 'resolution_sla_hours' => 72, 'requires_location' => false, 'requires_resolution_evidence' => false, 'is_active' => true]);
$operator = User::where('username', 'operator_desa')->firstOrFail();
$operator->useActiveRole('operator_desa');
$card = FamilyCard::where('village_id', $village->id)->where('status', 'ACTIVE')->firstOrFail();
$profile = FamilySocioeconomicProfile::create([
    'family_card_id' => $card->id, 'version' => 100, 'assessed_at' => '2026-10-01', 'source' => 'Audit',
    'family_size' => 2, 'dwelling_status' => 'OWNED', 'drinking_water_source' => 'WELL', 'sanitation' => 'PRIVATE',
    'electricity_source' => 'PLN', 'created_by' => $operator->id,
]);
$programs = app(ManageSocialAssistanceProgram::class);
$program = $programs->save($operator, [
    'village_id' => $village->id, 'code' => 'AUDIT-DOC', 'name' => 'Program Audit Dokumen', 'category' => 'BLT_DD',
    'source_level' => 'VILLAGE', 'source_name' => 'Dana Desa', 'benefit_type' => 'CASH', 'distribution_unit' => 'rupiah',
    'default_benefit_value' => 600000, 'recipient_quota' => 10, 'period_label' => '2026',
    'starts_at' => today()->subMonth()->toDateString(), 'ends_at' => today()->addMonths(3)->toDateString(),
    'application_opens_at' => today()->subDay()->toDateString(), 'application_closes_at' => today()->addMonth()->toDateString(),
    'requires_musdes' => false, 'required_special_category' => null,
]);
$programs->transition($operator, $program, 'OPEN');
$applications = app(ManageSocialAssistanceApplication::class);
$application = $applications->saveDraft($operator, [
    'social_assistance_program_id' => $program->id, 'family_card_id' => $card->id, 'recipient_type' => 'FAMILY',
    'family_socioeconomic_profile_id' => $profile->id, 'source' => 'VILLAGE_DATA', 'requested_value' => 600000,
]);
$applications->submit($operator, $application);
$resident = Resident::where('village_id', $village->id)->where('verification_status', 'VERIFIED')->where('life_status', 'ALIVE')->firstOrFail()->replicate(['uid']);
$resident->fill(['nik' => '9999999999999911', 'full_name' => 'Warga Perbaikan Audit', 'family_card_id' => null, 'family_card_number' => '9999999999999910'])->save();
$citizen = User::where('username', 'masyarakat')->firstOrFail()->replicate(['uid', 'phone']);
$citizen->fill(['username' => 'e2e_audit_citizen', 'email' => 'audit-doc-citizen@example.test', 'resident_id' => $resident->id, 'is_active' => true])->save();
$citizen->roles()->sync([Role::where('code', 'masyarakat')->firstOrFail()->id]);
CitizenRegistration::create(['resident_id' => $resident->id, 'user_id' => $citizen->id, 'village_id' => $village->id,
    'tracking_hash' => hash('sha256', 'audit-e2e'), 'status' => 'CORRECTION', 'ktp_path' => 'audit/ktp.png', 'review_note' => 'Periksa kembali identitas.']);
echo json_encode(['family_number' => $card->number]);
