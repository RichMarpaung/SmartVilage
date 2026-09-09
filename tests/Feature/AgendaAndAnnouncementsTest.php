<?php

namespace Tests\Feature;

use App\Actions\ManageVillageAgenda;
use App\Actions\ManageVillageAnnouncement;
use App\Jobs\ProcessAnnouncementSchedule;
use App\Jobs\SendAgendaReminder;
use App\Livewire\AdministrationReports;
use App\Livewire\Dashboard;
use App\Livewire\VillageAgendas;
use App\Models\AgendaReminder;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageAgenda;
use App\Support\AgendaScope;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class AgendaAndAnnouncementsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Carbon::setTestNow('2026-07-19 08:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_agenda_workflow_creates_idempotent_reminders_and_records_outcome(): void
    {
        $operator = $this->user('operator_desa');
        $responsible = $this->user('sekretaris_desa');
        $this->activate($operator, 'operator_desa');
        $agenda = app(ManageVillageAgenda::class)->create($operator, [
            'agenda_type' => 'VILLAGE_DELIBERATION',
            'title' => 'Musyawarah Perencanaan Desa', 'description' => 'Pembahasan program prioritas.',
            'location' => 'Aula Desa', 'starts_at' => now()->addDays(2), 'ends_at' => now()->addDays(2)->addHours(2),
            'responsible_user_id' => $responsible->id,
        ]);

        app(ManageVillageAgenda::class)->schedule($operator, $agenda);
        $this->assertSame('SCHEDULED', $agenda->fresh()->status);
        $this->assertCount(2, $agenda->reminders);
        $reminder = $agenda->reminders()->orderBy('remind_at')->firstOrFail();
        Carbon::setTestNow($reminder->remind_at->addMinute());
        $before = $responsible->notifications()->count();
        $job = new SendAgendaReminder($reminder->id);
        $job->handle();
        $job->handle();
        $this->assertSame($before + 1, $responsible->notifications()->count());
        $this->assertSame('SENT', $reminder->fresh()->status);

        app(ManageVillageAgenda::class)->start($operator, $agenda->fresh());
        app(ManageVillageAgenda::class)->complete($operator, $agenda->fresh(), 'Tiga program prioritas disepakati.');
        $this->assertDatabaseHas('village_agendas', ['id' => $agenda->id, 'status' => 'COMPLETED', 'outcome' => 'Tiga program prioritas disepakati.']);
    }

    public function test_announcement_requires_separate_review_and_publish_roles_then_expires_safely(): void
    {
        $operator = $this->user('operator_desa');
        $secretary = $this->user('sekretaris_desa');
        $head = $this->user('kepala_desa');
        $workflow = app(ManageVillageAnnouncement::class);
        $this->activate($operator, 'operator_desa');
        $announcement = $workflow->create($operator, [
            'title' => 'Kerja Bakti Desa', 'content' => 'Kerja bakti dilaksanakan hari Minggu.', 'audience' => 'PUBLIC',
            'starts_at' => now()->addHour(), 'ends_at' => now()->addDays(2),
        ]);
        $workflow->submit($operator, $announcement);

        $this->activate($secretary, 'sekretaris_desa');
        $workflow->review($secretary, $announcement->fresh(), true, 'Isi telah diperiksa.');
        $this->assertSame('READY_TO_PUBLISH', $announcement->fresh()->status);

        $this->activate($head, 'kepala_desa');
        $workflow->publish($head, $announcement->fresh());
        $this->assertSame('SCHEDULED', $announcement->fresh()->status);
        Carbon::setTestNow(now()->addHours(2));
        (new ProcessAnnouncementSchedule)->handle();
        (new ProcessAnnouncementSchedule)->handle();
        $this->assertSame('PUBLISHED', $announcement->fresh()->status);
        Carbon::setTestNow(now()->addDays(3));
        (new ProcessAnnouncementSchedule)->handle();
        $this->assertSame('EXPIRED', $announcement->fresh()->status);
    }

    public function test_role_and_village_scope_reject_unauthorized_agenda_changes(): void
    {
        $operator = $this->user('operator_desa');
        $this->activate($operator, 'operator_desa');
        $agenda = app(ManageVillageAgenda::class)->create($operator, [
            'agenda_type' => 'MEETING', 'title' => 'Rapat Internal', 'starts_at' => now()->addDay(), 'responsible_user_id' => $operator->id,
        ]);
        $outsideVillage = Village::query()->whereKeyNot($operator->scope_id)->firstOrFail();
        $operator->update(['scope_id' => $outsideVillage->id]);

        $this->expectException(HttpException::class);
        app(ManageVillageAgenda::class)->schedule($operator, $agenda);
    }

    public function test_agenda_and_announcement_workspaces_are_available_in_dashboard(): void
    {
        $operator = $this->user('operator_desa');
        $this->activate($operator, 'operator_desa');
        Livewire::test(Dashboard::class)->assertSee('Agenda Desa')->assertSee('Pengumuman')
            ->call('showPage', 'administration_agendas')->assertSee('Buat Agenda');
        Livewire::test(VillageAgendas::class)->call('openCreate')->set('form.title', 'Rapat Mingguan')
            ->set('form.starts_at', now()->addDay()->format('Y-m-d\TH:i'))->set('form.responsible_user_id', $operator->id)
            ->call('save')->assertHasNoErrors()->assertSee('Draft agenda berhasil dibuat.');
    }

    public function test_district_agenda_is_owned_by_district_and_visible_read_only_to_child_village_after_scheduling(): void
    {
        $districtAdmin = $this->user('admin_kecamatan');
        $this->activate($districtAdmin, 'admin_kecamatan', 'district');
        $this->assertTrue($districtAdmin->hasPermission('agenda_desa.manage_district'));
        Livewire::test(Dashboard::class)->assertSee('Agenda Desa')->call('showPage', 'administration_agendas')->assertSee('Buat Agenda');
        Livewire::test(VillageAgendas::class)->call('openCreate')
            ->assertSet('form.agenda_type', 'DISTRICT_AGENDA')->assertSet('form.district_id', $districtAdmin->scope_id)
            ->assertSee('Kecamatan');
        $agenda = app(ManageVillageAgenda::class)->create($districtAdmin, [
            'agenda_type' => 'DISTRICT_AGENDA', 'district_id' => $districtAdmin->scope_id,
            'title' => 'Rapat Koordinasi Kecamatan', 'starts_at' => now()->addDays(3),
            'responsible_user_id' => $districtAdmin->id,
        ]);
        $this->assertNull($agenda->village_id);
        $this->assertSame((int) $districtAdmin->scope_id, (int) $agenda->district_id);
        $this->assertDatabaseHas('user_activity_logs', ['subject_id' => $agenda->id, 'district_id' => $districtAdmin->scope_id]);

        $operator = $this->user('operator_desa');
        $this->activate($operator, 'operator_desa');
        $this->assertFalse(app(AgendaScope::class)->visible($operator)->whereKey($agenda)->exists());

        $this->activate($districtAdmin, 'admin_kecamatan', 'district');
        app(ManageVillageAgenda::class)->schedule($districtAdmin, $agenda);

        $this->activate($operator, 'operator_desa');
        $this->assertTrue(app(AgendaScope::class)->visible($operator)->whereKey($agenda)->exists());
        Livewire::test(VillageAgendas::class)->assertSee('Rapat Koordinasi Kecamatan')->assertSee('Agenda Kecamatan');
        try {
            app(ManageVillageAgenda::class)->start($operator, $agenda->fresh());
            $this->fail('Desa tidak boleh memutasi agenda Kecamatan.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }

        $villageIds = Village::query()->where('district_id', $districtAdmin->scope_id)->pluck('id');
        $leaderIds = User::query()->where('is_active', true)->where('scope_type', 'village')->whereIn('scope_id', $villageIds)
            ->whereHas('roles', fn ($roles) => $roles->whereIn('code', ['kepala_desa', 'sekretaris_desa']))->pluck('id');
        $expectedRecipients = $leaderIds->push($districtAdmin->id)->unique()->count();
        $this->assertSame($expectedRecipients * 2, AgendaReminder::query()->where('village_agenda_id', $agenda->id)->count());

        $outsideVillage = Village::query()->where('district_id', '!=', $districtAdmin->scope_id)->firstOrFail();
        $operator->update(['scope_id' => $outsideVillage->id]);
        $this->assertFalse(app(AgendaScope::class)->visible($operator)->whereKey($agenda)->exists());
    }

    public function test_regency_admin_can_only_create_regency_agenda_in_own_scope(): void
    {
        $regencyAdmin = $this->user('admin_kabupaten');
        $this->activate($regencyAdmin, 'admin_kabupaten', 'regency');
        $this->assertTrue($regencyAdmin->hasPermission('agenda_desa.manage_regency'));
        $agenda = app(ManageVillageAgenda::class)->create($regencyAdmin, [
            'agenda_type' => 'REGENCY_AGENDA', 'regency_id' => $regencyAdmin->scope_id,
            'title' => 'Evaluasi Kabupaten', 'starts_at' => now()->addDays(2), 'responsible_user_id' => $regencyAdmin->id,
        ]);
        $this->assertSame('REGENCY', $agenda->ownerLevel());

        $this->expectException(HttpException::class);
        app(ManageVillageAgenda::class)->create($regencyAdmin, [
            'agenda_type' => 'DISTRICT_AGENDA', 'district_id' => Village::query()->firstOrFail()->district_id,
            'title' => 'Tidak Diizinkan', 'starts_at' => now()->addDays(2), 'responsible_user_id' => $regencyAdmin->id,
        ]);
    }

    public function test_village_head_agenda_requires_active_head_and_types_are_filterable(): void
    {
        $operator = $this->user('operator_desa');
        $secretary = $this->user('sekretaris_desa');
        $head = $this->user('kepala_desa');
        $this->activate($operator, 'operator_desa');

        try {
            app(ManageVillageAgenda::class)->create($operator, [
                'agenda_type' => 'VILLAGE_HEAD', 'title' => 'Kunjungan Kepala Desa',
                'starts_at' => now()->addDay(), 'responsible_user_id' => $secretary->id,
            ]);
            $this->fail('Agenda Kepala Desa harus menunjuk Kepala Desa aktif.');
        } catch (HttpException $exception) {
            $this->assertSame(422, $exception->getStatusCode());
        }

        app(ManageVillageAgenda::class)->create($operator, [
            'agenda_type' => 'VILLAGE_HEAD', 'title' => 'Kunjungan Kepala Desa',
            'starts_at' => now()->addDay(), 'responsible_user_id' => $head->id,
        ]);
        app(ManageVillageAgenda::class)->create($operator, [
            'agenda_type' => 'SERVICE_SCHEDULE', 'title' => 'Pelayanan Akta',
            'starts_at' => now()->addDay(), 'responsible_user_id' => $secretary->id,
        ]);

        Livewire::test(VillageAgendas::class)
            ->set('agendaType', 'VILLAGE_HEAD')->assertSee('Kunjungan Kepala Desa')->assertDontSee('Pelayanan Akta')
            ->assertSee('Halaman')->assertSee('dari');
    }

    public function test_agenda_report_includes_scheduled_parent_agenda_once_for_selected_village(): void
    {
        $districtAdmin = $this->user('admin_kecamatan');
        $this->activate($districtAdmin, 'admin_kecamatan', 'district');
        $agenda = app(ManageVillageAgenda::class)->create($districtAdmin, [
            'agenda_type' => 'DISTRICT_AGENDA', 'title' => 'Pembinaan Administrasi Desa',
            'starts_at' => now()->addDays(2), 'responsible_user_id' => $districtAdmin->id,
        ]);
        app(ManageVillageAgenda::class)->schedule($districtAdmin, $agenda);

        $operator = $this->user('operator_desa');
        $this->activate($operator, 'operator_desa');
        Livewire::test(AdministrationReports::class)
            ->set('filters.type', 'AGENDAS')
            ->set('filters.end', now()->addMonth()->toDateString())
            ->set('filters.village_id', (string) $operator->scope_id)
            ->assertSee('Pembinaan Administrasi Desa')
            ->assertSee('Agenda Kecamatan')
            ->assertSee('Asal/Cakupan');

        $filters = ['type' => 'AGENDAS', 'start' => now()->startOfMonth()->toDateString(), 'end' => now()->addMonth()->toDateString(), 'village_id' => $operator->scope_id];
        $this->assertPdfResponse($this->get(route('administration-reports.print', $filters)));
        $this->get(route('administration-reports.download', $filters))->assertOk()->assertDownload();

        $this->assertSame(1, VillageAgenda::query()->where('title', 'Pembinaan Administrasi Desa')->count());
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
