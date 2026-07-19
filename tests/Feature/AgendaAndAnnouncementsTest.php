<?php

namespace Tests\Feature;

use App\Actions\ManageVillageAgenda;
use App\Actions\ManageVillageAnnouncement;
use App\Jobs\ProcessAnnouncementSchedule;
use App\Jobs\SendAgendaReminder;
use App\Livewire\Dashboard;
use App\Livewire\VillageAgendas;
use App\Models\User;
use App\Models\Village;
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
            'title' => 'Rapat Internal', 'starts_at' => now()->addDay(), 'responsible_user_id' => $operator->id,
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

    private function user(string $username): User
    {
        return User::query()->where('username', $username)->firstOrFail();
    }

    private function activate(User $user, string $roleCode): void
    {
        $this->actingAs($user);
        session(['smart_village_role' => 'village', 'smart_village_role_code' => $roleCode, 'smart_village_user_id' => $user->id, 'smart_village_user_name' => $user->name]);
    }
}
