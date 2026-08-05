<?php

namespace Tests\Feature;

use App\Actions\ManageIncomingLetter;
use App\Livewire\AdministrationAuditTrail;
use App\Livewire\AdministrationReports;
use App\Livewire\Dashboard;
use App\Models\User;
use App\Models\UserActivityLog;
use App\Models\Village;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdministrationReportsAndAuditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_report_preview_print_and_csv_are_scoped_to_active_village(): void
    {
        $operator = $this->user('operator_desa');
        $this->activate($operator, 'operator_desa');
        app(ManageIncomingLetter::class)->create($operator, $this->letterPayload('001/TEST/VII/2026', 'Rapat Desa Sendiri'));

        Livewire::test(AdministrationReports::class)
            ->assertSee('Laporan Administrasi')->assertSee('Rapat Desa Sendiri')->assertSee('Total hasil');

        $query = ['type' => 'INCOMING', 'start' => now()->startOfMonth()->toDateString(), 'end' => now()->toDateString()];
        $this->assertPdfResponse($this->get(route('administration-reports.print', $query)));
        $this->get(route('administration-reports.download', $query))->assertOk()->assertDownload();

        $outside = Village::query()->whereKeyNot($operator->scope_id)->firstOrFail();
        $operator->update(['scope_id' => $outside->id]);
        Livewire::test(AdministrationReports::class)->assertDontSee('Rapat Desa Sendiri');
        $this->assertPdfResponse($this->get(route('administration-reports.print', [...$query, 'village_id' => $outside->id])));
    }

    public function test_audit_trail_is_read_only_filterable_and_village_scoped(): void
    {
        $operator = $this->user('operator_desa');
        $this->activate($operator, 'operator_desa');
        app(ManageIncomingLetter::class)->create($operator, $this->letterPayload('002/TEST/VII/2026', 'Audit Rahasia Desa'));
        $log = UserActivityLog::query()->where('action', 'INCOMING_LETTER_CREATED')->latest()->firstOrFail();

        Livewire::test(AdministrationAuditTrail::class)
            ->assertSee('Audit Trail')->assertSee('Surat masuk dicatat.')
            ->set('action', 'INCOMING_LETTER_CREATED')->assertSee('Surat masuk dicatat.');

        $outside = Village::query()->whereKeyNot($operator->scope_id)->firstOrFail();
        $operator->update(['scope_id' => $outside->id]);
        Livewire::test(AdministrationAuditTrail::class)->assertDontSee($log->description);
        $this->assertFalse(method_exists(AdministrationAuditTrail::class, 'delete'));
    }

    public function test_monitoring_roles_only_see_report_and_audit_administration_menus(): void
    {
        $districtAdmin = $this->user('admin_kecamatan');
        $this->activate($districtAdmin, 'admin_kecamatan', 'district');

        Livewire::test(Dashboard::class)
            ->assertSee('Laporan Administrasi')->assertSee('Audit Trail')
            ->assertDontSee('Surat Masuk & Disposisi')->assertDontSee('Arsip Digital & Dokumen')
            ->call('showPage', 'administration_reports')->assertSee('Laporan Administrasi');
    }

    public function test_super_admin_report_uses_real_cross_village_data_and_status_choices(): void
    {
        $operator = $this->user('operator_desa');
        $this->activate($operator, 'operator_desa');
        app(ManageIncomingLetter::class)->create($operator, $this->letterPayload('003/TEST/VII/2026', 'Laporan Aktual Super Admin'));

        $superAdmin = $this->user('super_admin');
        $this->activate($superAdmin, 'super_admin', 'super-admin');

        Livewire::test(Dashboard::class)
            ->call('showPage', 'administration_reports')
            ->assertSet('activePage', 'administration_reports')
            ->assertSee('Laporan Administrasi')
            ->assertSee('Laporan Aktual Super Admin')
            ->assertSee('Semua status')
            ->assertDontSee('Contoh: ARCHIVED');
    }

    private function letterPayload(string $number, string $subject): array
    {
        return ['letter_number' => $number, 'sender_name' => 'Kecamatan', 'sender_institution' => 'Kantor Kecamatan', 'letter_date' => now()->toDateString(), 'received_date' => now()->toDateString(), 'subject' => $subject, 'summary' => 'Ringkasan', 'classification_code' => '005', 'security_level' => 'NORMAL', 'priority' => 'NORMAL'];
    }

    private function user(string $username): User
    {
        return User::query()->where('username', $username)->firstOrFail();
    }

    private function activate(User $user, string $roleCode, string $portal = 'village'): void
    {
        $this->actingAs($user);
        session(['smart_village_role' => $portal, 'smart_village_role_code' => $roleCode, 'smart_village_user_id' => $user->id, 'smart_village_user_name' => $user->name]);
    }
}
