<?php

namespace Tests\Feature;

use App\Actions\AttachComplaintFile;
use App\Actions\ManageComplaint;
use App\Actions\ManageComplaintReferral;
use App\Actions\ManageVillageLandParcel;
use App\Livewire\ComplaintWorkspace;
use App\Livewire\Dashboard;
use App\Models\ComplaintCategory;
use App\Models\SocialAssistanceApplication;
use App\Models\User;
use App\Models\Village;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class ComplaintManagementMvpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_complaint_menus_are_consolidated_and_removed_sections_cannot_be_opened(): void
    {
        $this->activate('operator_desa');
        Livewire::test(Dashboard::class)
            ->assertSee('Pengaduan Masyarakat')
            ->assertDontSee('Referral Sektoral')
            ->assertDontSee('Tugas Saya');

        foreach (['complaint_verification', 'complaint_assignments', 'complaint_referrals'] as $section) {
            Livewire::test(Dashboard::class)->call('showPage', $section)->assertNotFound();
            Livewire::test(ComplaintWorkspace::class, ['section' => $section])->assertNotFound();
        }
    }

    public function test_referral_action_cannot_be_invoked_from_the_workspace(): void
    {
        $operator = $this->activate('operator_desa');
        $complaint = app(ManageComplaint::class)->saveDraft($operator, $this->payload((int) $operator->scope_id));

        Livewire::test(ComplaintWorkspace::class)->call('openAction', $complaint->uid, 'referral')->assertNotFound();
        Livewire::test(ComplaintWorkspace::class)
            ->call('showDetail', $complaint->uid)
            ->set('actionType', 'referral')
            ->call('executeAction')
            ->assertNotFound();

        $this->assertDatabaseCount('complaint_referrals', 0);
    }

    public function test_unified_list_filters_active_tasks_and_reassigns_an_unanswered_complaint(): void
    {
        $operator = $this->activate('operator_desa');
        $secretary = User::query()->where('username', 'sekretaris_desa')->firstOrFail();
        $manager = app(ManageComplaint::class);
        $first = $manager->saveDraft($operator, $this->payload((int) $operator->scope_id, 'Pengaduan belum direspons'));
        $second = $manager->saveDraft($operator, $this->payload((int) $operator->scope_id, 'Pengaduan tugas petugas lain'));
        foreach ([$first, $second] as $complaint) {
            $manager->submit($operator, $complaint);
            $manager->review($operator, $complaint->fresh(), 'VERIFIED', null);
        }
        $manager->assign($operator, $first->fresh(), $operator->id, 'Periksa laporan pertama.');
        $manager->assign($operator, $second->fresh(), $secretary->id, 'Periksa laporan kedua.');
        $first->refresh();
        $oldAssignment = $first->currentAssignment;
        $first->update(['response_due_at' => now()->subMinute()]);
        $oldAssignment->update(['response_due_at' => now()->subMinute()]);

        Livewire::test(ComplaintWorkspace::class)
            ->assertSee('Pengaduan tugas petugas lain')
            ->set('assignmentFilter', 'mine')
            ->assertSet('page', 1)
            ->assertSee('Pengaduan belum direspons')
            ->assertDontSee('Pengaduan tugas petugas lain')
            ->call('showDetail', $first->uid)
            ->assertSee('Tugaskan Ulang')
            ->assertDontSee('Referral Sektoral')
            ->call('openAction', $first->uid, 'assign')
            ->assertSee('Tugaskan Ulang Pengaduan')
            ->call('selectAssignee', $secretary->id)
            ->set('actionForm.instruction', 'Tindak lanjuti laporan yang belum direspons.')
            ->call('executeAction')
            ->assertHasNoErrors()
            ->assertDontSee('Pengaduan belum direspons');

        $this->assertSame('FORWARDED', $oldAssignment->fresh()->status);
        $replacement = $first->fresh()->currentAssignment;
        $this->assertSame($secretary->id, $replacement->to_user_id);
        $this->assertSame($oldAssignment->id, $replacement->parent_id);
        $this->assertSame('PENDING', $replacement->status);
        $this->assertTrue($replacement->response_due_at->isPast());
    }

    public function test_menu_and_workspace_are_available_for_staff_and_citizen(): void
    {
        $this->activate('operator_desa');
        Livewire::test(Dashboard::class)->assertSee('Pengaduan Masyarakat')->call('showPage', 'complaint_list')->assertSet('activePage', 'complaint_list');
        Livewire::test(ComplaintWorkspace::class, ['section' => 'complaint_list'])
            ->assertOk()
            ->call('openCreate')
            ->assertSet('formOpen', true)
            ->assertSee('Formulir Pengaduan Masyarakat')
            ->assertSee('Kembali ke Daftar Pengaduan')
            ->call('closeForm')
            ->assertSet('formOpen', false);

        $this->activate('masyarakat');
        Livewire::test(Dashboard::class)->assertSee('Pengaduan Masyarakat');
        Livewire::test(ComplaintWorkspace::class, ['section' => 'citizen_complaints_mine'])
            ->assertOk()
            ->assertSee('Buat Pengaduan')
            ->call('openCreate')
            ->assertSet('formOpen', true)
            ->assertSee('Formulir Pengaduan Masyarakat')
            ->assertSee('Kembali ke Daftar Pengaduan')
            ->call('closeForm')
            ->assertSet('formOpen', false);
    }

    public function test_dashboard_charts_count_submitted_complaints_within_village_scope(): void
    {
        $operator = $this->activate('operator_desa');
        $manager = app(ManageComplaint::class);
        $recent = $manager->saveDraft($operator, $this->payload((int) $operator->scope_id, 'Laporan bulan ini'));
        $manager->submit($operator, $recent);
        $previous = $manager->saveDraft($operator, $this->payload((int) $operator->scope_id, 'Laporan bulan lalu'));
        $manager->submit($operator, $previous);
        $previous->update(['submitted_at' => now()->subMonthNoOverflow()]);
        $manager->saveDraft($operator, $this->payload((int) $operator->scope_id, 'Draf tidak dihitung'));

        $outsideVillage = Village::query()->whereKeyNot($operator->scope_id)->firstOrFail();
        $admin = $this->activate('super_admin');
        $outside = $manager->saveDraft($admin, $this->payload($outsideVillage->id, 'Laporan desa lain'));
        $manager->submit($admin, $outside);

        $this->activate('operator_desa');
        Livewire::test(ComplaintWorkspace::class, ['section' => 'complaint_dashboard'])
            ->assertSee('Tren Pengaduan')
            ->assertSee('Status Pengaduan')
            ->assertViewHas('charts', function (array $charts): bool {
                return $charts['total'] === 2
                    && $charts['statuses'][0]['count'] === 2
                    && $charts['months'][4]['count'] === 1
                    && $charts['months'][5]['count'] === 1;
            });
    }

    public function test_complaint_location_coordinates_are_saved_and_shown_in_detail(): void
    {
        $operator = $this->activate('operator_desa');
        $complaint = app(ManageComplaint::class)->saveDraft($operator, [
            ...$this->payload((int) $operator->scope_id),
            'latitude' => -4.3312345,
            'longitude' => 119.8976543,
        ]);

        Livewire::test(ComplaintWorkspace::class)
            ->call('showDetail', $complaint->uid)
            ->assertSee('Lokasi Kejadian')
            ->assertSee('-4.3312345')
            ->assertSee('119.8976543')
            ->call('closeDetail')
            ->call('openEdit', $complaint->uid)
            ->assertSet('form.latitude', '-4.3312345')
            ->assertSet('form.longitude', '119.8976543')
            ->set('form.latitude', '-4.3300000')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertEquals(-4.33, $complaint->fresh()->latitude);
        $this->assertEquals(119.8976543, $complaint->fresh()->longitude);
    }

    public function test_super_admin_can_open_create_without_village_then_select_a_scoped_village(): void
    {
        $this->activate('super_admin');
        $village = Village::query()->where('name', 'Jampu')->firstOrFail();
        $category = ComplaintCategory::query()->where('code', 'INFRASTRUKTUR')->firstOrFail();

        Livewire::test(ComplaintWorkspace::class, ['section' => 'complaint_list'])
            ->assertSet('villageId', null)
            ->call('openCreate')
            ->assertSet('formOpen', true)
            ->assertSee('Pilih desa sebelum mengisi pengaduan.')
            ->call('selectVillage', $village->id)
            ->assertSet('form.village_id', $village->id)
            ->set('form.complaint_category_id', $category->id)
            ->set('form.title', 'Jalan lingkungan perlu diperbaiki')
            ->set('form.description', 'Kondisi jalan rusak dan perlu pemeriksaan petugas.')
            ->set('form.location_text', 'Dekat kantor desa.')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('formOpen', false);

        $this->assertDatabaseHas('complaints', [
            'village_id' => $village->id,
            'title' => 'Jalan lingkungan perlu diperbaiki',
            'status' => 'DRAFT',
        ]);
    }

    public function test_priority_follows_normal_or_emergency_without_a_second_form_choice(): void
    {
        $operator = $this->activate('operator_desa');
        $category = ComplaintCategory::query()->where('code', 'INFRASTRUKTUR')->firstOrFail();
        $category->update(['default_priority' => 'HIGH']);

        Livewire::test(ComplaintWorkspace::class, ['section' => 'complaint_list'])
            ->call('openCreate')
            ->assertDontSee('>Prioritas<', false);

        $payload = $this->payload((int) $operator->scope_id);
        $payload['priority'] = 'URGENT';
        $complaint = app(ManageComplaint::class)->saveDraft($operator, $payload);
        $this->assertSame('HIGH', $complaint->priority);

        $payload['urgency'] = 'EMERGENCY';
        $complaint = app(ManageComplaint::class)->saveDraft($operator, $payload, $complaint);
        $this->assertSame('URGENT', $complaint->priority);

        $payload['urgency'] = 'NORMAL';
        $complaint = app(ManageComplaint::class)->saveDraft($operator, $payload, $complaint);
        $this->assertSame('HIGH', $complaint->priority);
    }

    public function test_citizen_can_submit_only_own_complaint_and_get_sequential_ticket(): void
    {
        $citizen = $this->activate('masyarakat');
        $first = app(ManageComplaint::class)->saveDraft($citizen, $this->payload((int) $citizen->resident->village_id));
        $second = app(ManageComplaint::class)->saveDraft($citizen, $this->payload((int) $citizen->resident->village_id, 'Jalan lingkungan kedua rusak'));
        app(ManageComplaint::class)->submit($citizen, $first);
        app(ManageComplaint::class)->submit($citizen, $second);

        $this->assertStringEndsWith('/000001', $first->fresh()->ticket_number);
        $this->assertStringEndsWith('/000002', $second->fresh()->ticket_number);
        $this->assertSame($citizen->id, $first->fresh()->reporter_user_id);

        $other = User::query()->where('username', 'masyarakat')->firstOrFail()->replicate(['uid']);
        $other->uid = null;
        $other->username = 'warga_lain';
        $other->email = 'warga.lain@example.test';
        $other->resident_id = null;
        $other->phone = '089999999999';
        $other->save();
        $other->roles()->sync($citizen->roles()->pluck('roles.id'));
        $this->actingAs($other);
        $other->useActiveRole('masyarakat');
        session(['smart_village_role' => 'citizen', 'smart_village_role_code' => 'masyarakat']);
        $this->expectException(HttpException::class);
        app(ManageComplaint::class)->submit($other, $first->fresh());
    }

    public function test_staff_workflow_assignment_follow_up_resolution_close_and_rating(): void
    {
        $citizen = $this->activate('masyarakat');
        $complaint = app(ManageComplaint::class)->saveDraft($citizen, $this->payload((int) $citizen->resident->village_id));
        app(ManageComplaint::class)->submit($citizen, $complaint);

        $operator = $this->activate('operator_desa');
        app(ManageComplaint::class)->review($operator, $complaint->fresh(), 'VERIFIED', 'Data awal sudah lengkap.');
        app(ManageComplaint::class)->assign($operator, $complaint->fresh(), $operator->id, 'Periksa kondisi di lapangan.', now()->addDay()->toDateTimeString());
        app(ManageComplaint::class)->followUp($operator, $complaint->fresh(), ['action_type' => 'FIELD_CHECK', 'public_summary' => 'Lokasi sudah diperiksa petugas.', 'internal_notes' => 'Kerusakan terkonfirmasi.', 'result_status' => 'IN_PROGRESS']);
        app(ManageComplaint::class)->resolve($operator, $complaint->fresh(), 'Jalan lingkungan telah diperbaiki dan dapat digunakan kembali.');

        $head = $this->activate('kepala_desa');
        app(ManageComplaint::class)->close($head, $complaint->fresh());
        $this->assertSame('CLOSED', $complaint->fresh()->status);
        $this->assertDatabaseCount('complaint_assignments', 1);
        $this->assertDatabaseCount('complaint_follow_ups', 1);
        $this->assertDatabaseHas('complaint_events', ['complaint_id' => $complaint->id, 'action' => 'CLOSED']);

        $citizen = $this->activate('masyarakat');
        app(ManageComplaint::class)->rate($citizen, $complaint->fresh(), ['rating' => 5, 'review' => 'Tindak lanjut jelas.', 'improvement_suggestion' => null]);
        $this->assertDatabaseHas('complaint_ratings', ['complaint_id' => $complaint->id, 'rating' => 5]);
    }

    public function test_cross_village_scope_and_locked_livewire_state_are_rejected(): void
    {
        $operator = $this->activate('operator_desa');
        $outsideVillage = Village::query()->whereKeyNot($operator->scope_id)->firstOrFail();
        try {
            app(ManageComplaint::class)->saveDraft($operator, $this->payload($outsideVillage->id));
            $this->fail('Pengaduan lintas desa semestinya ditolak.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }

        $this->expectException(CannotUpdateLockedPropertyException::class);
        Livewire::test(ComplaintWorkspace::class, ['section' => 'complaint_list'])->set('villageId', $outsideVillage->id);
    }

    public function test_referral_does_not_mutate_sector_data_and_requires_explicit_link(): void
    {
        $operator = $this->activate('operator_desa');
        $complaint = app(ManageComplaint::class)->saveDraft($operator, $this->payload((int) $operator->scope_id));
        app(ManageComplaint::class)->submit($operator, $complaint);
        app(ManageComplaint::class)->review($operator, $complaint->fresh(), 'VERIFIED', null);
        $before = SocialAssistanceApplication::query()->count();
        $referral = app(ManageComplaintReferral::class)->request($operator, $complaint->fresh(), ['target_module' => 'BANSOS', 'assigned_user_id' => $operator->id, 'reason' => 'Perlu diperiksa terhadap program bantuan sosial aktif.']);

        $this->assertSame('REQUESTED', $referral->status);
        $this->assertSame($before, SocialAssistanceApplication::query()->count());
        $this->assertDatabaseMissing('complaint_social_assistance_links', ['complaint_referral_id' => $referral->id]);
    }

    public function test_private_attachment_verifies_checksum_and_audits_download(): void
    {
        Storage::fake('local');
        $citizen = $this->activate('masyarakat');
        $complaint = app(ManageComplaint::class)->saveDraft($citizen, $this->payload((int) $citizen->resident->village_id));
        $attachment = app(AttachComplaintFile::class)->handle($citizen, $complaint, UploadedFile::fake()->image('jalan.jpg'));

        $response = $this->get(route('complaints.attachments.show', $attachment->uid));
        $response->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->assertDatabaseHas('user_activity_logs', ['action' => 'COMPLAINT_ATTACHMENT_DOWNLOADED']);
        Storage::disk('local')->put($attachment->path, 'rusak');
        $this->get(route('complaints.attachments.show', $attachment->uid))->assertStatus(500);
    }

    public function test_persil_referral_links_explicitly_without_changing_land_ownership_or_dispute_status(): void
    {
        $operator = $this->activate('operator_desa');
        $complaint = app(ManageComplaint::class)->saveDraft($operator, $this->payload((int) $operator->scope_id));
        app(ManageComplaint::class)->submit($operator, $complaint);
        app(ManageComplaint::class)->review($operator, $complaint->fresh(), 'VERIFIED', null);
        $parcel = app(ManageVillageLandParcel::class)->create($operator, [
            'village_id' => $operator->scope_id, 'owner_type' => 'STATE', 'total_area_sqm' => 100,
        ], [['right_type' => 'HM', 'area_sqm' => 100]], [['use_type' => 'HOUSING', 'area_sqm' => 100]]);
        $ownerBefore = $parcel->owner_name;

        $referral = app(ManageComplaintReferral::class)->request($operator, $complaint->fresh(), [
            'target_module' => 'PERSIL', 'assigned_user_id' => $operator->id, 'reason' => 'Perlu klarifikasi administrasi bidang tanah terkait laporan warga.',
        ]);
        app(ManageComplaintReferral::class)->link($operator, $referral, $parcel->uid);

        $this->assertDatabaseHas('complaint_land_parcel_links', ['complaint_referral_id' => $referral->id, 'village_land_parcel_id' => $parcel->id]);
        $this->assertSame('CLEAR', $parcel->fresh()->issue_status);
        $this->assertSame($ownerBefore, $parcel->fresh()->owner_name);
        $this->assertDatabaseCount('village_land_disputes', 0);
    }

    public function test_confidentiality_switch_toggles_and_sla_durations_format_to_rounded_days(): void
    {
        $this->activate('masyarakat');
        $test = Livewire::test(ComplaintWorkspace::class)->call('openCreate');

        $this->assertSame('NORMAL', $test->get('form.confidentiality'));
        $test->call('toggleConfidentiality');
        $this->assertSame('CONFIDENTIAL', $test->get('form.confidentiality'));
        $test->assertSee('Mode Rahasia');

        $test->call('toggleConfidentiality');
        $this->assertSame('NORMAL', $test->get('form.confidentiality'));

        $component = $test->instance();
        $this->assertSame('15 menit', $component->formatSlaDays(15));
        $this->assertSame('1 hari', $component->formatSlaDays(720));
        $this->assertSame('3 hari', $component->formatSlaDays(4320));
        $this->assertSame('6 hari', $component->formatSlaDays(7320));
    }

    private function payload(int $villageId, string $title = 'Jalan lingkungan rusak berat'): array
    {
        return [
            'village_id' => $villageId, 'reporter_user_id' => null, 'reporter_resident_id' => null,
            'submission_channel' => 'PORTAL', 'type' => 'COMPLAINT',
            'complaint_category_id' => ComplaintCategory::query()->where('code', 'INFRASTRUKTUR')->value('id'),
            'priority' => 'NORMAL', 'confidentiality' => 'NORMAL', 'title' => $title,
            'description' => 'Permukaan jalan berlubang dan mengganggu akses warga setiap hari.',
            'location_text' => 'Jalan lingkungan dekat balai desa.', 'latitude' => null, 'longitude' => null,
            'hamlet_id' => null, 'neighborhood_unit_id' => null,
        ];
    }

    private function activate(string $username): User
    {
        $user = User::query()->where('username', $username)->firstOrFail();
        $this->actingAs($user);
        $user->useActiveRole($username);
        session(['smart_village_role' => $username === 'masyarakat' ? 'citizen' : ($user->scope_type === 'village' ? 'village' : $user->scope_type), 'smart_village_role_code' => $username, 'smart_village_user_id' => $user->id]);

        return $user;
    }
}
