<?php

namespace Database\Seeders;

use App\Models\Complaint;
use App\Models\ComplaintAssignment;
use App\Models\ComplaintCategory;
use App\Models\ComplaintFollowUp;
use App\Models\ComplaintRating;
use App\Models\Hamlet;
use App\Models\NeighborhoodUnit;
use App\Models\Resident;
use App\Models\User;
use App\Models\Village;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class ComplaintDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('ComplaintDemoSeeder hanya boleh dijalankan di lingkungan local atau testing.');
        }

        $this->call(ComplaintRoutingDemoSeeder::class);

        DB::transaction(function (): void {
            $village = Village::query()->where('code', '73.12.02.2005')->firstOrFail();
            $year = (int) now()->year;

            $users = User::query()
                ->whereIn('username', [
                    'operator_desa',
                    'kasi_pemerintahan',
                    'sekretaris_desa',
                    'kepala_desa',
                    'masyarakat',
                    'demo_pengaduan_pupr_jampu',
                    'demo_pengaduan_dishub_jampu',
                    'demo_pengaduan_puskesmas_jampu',
                    'demo_pengaduan_damkar_jampu',
                    'demo_pengaduan_bpbd_jampu',
                ])
                ->get()
                ->keyBy('username');

            $operator = $users->get('operator_desa') ?? User::query()->firstOrFail();
            $verifier = $users->get('kasi_pemerintahan') ?? $operator;
            $coordinator = $users->get('sekretaris_desa') ?? $operator;
            $citizen = $users->get('masyarakat') ?? $operator;

            $residents = Resident::query()
                ->where('village_id', $village->id)
                ->get()
                ->keyBy('nik');
            $fallbackResident = $citizen->resident ?? Resident::query()->where('village_id', $village->id)->first();

            $hamlets = Hamlet::query()
                ->where('village_id', $village->id)
                ->with(['neighborhoodUnits' => fn ($query) => $query->orderBy('rw')->orderBy('rt')])
                ->get()
                ->keyBy('name');

            $categories = ComplaintCategory::query()
                ->where(fn ($query) => $query->whereNull('village_id')->orWhere('village_id', $village->id))
                ->get()
                ->keyBy('code');

            $maxSequence = 0;

            foreach ($this->complaints($village->code, $year) as $item) {
                $category = $categories->get($item['category_code']) ?? $categories->firstOrFail();
                $hamlet = $hamlets->get($item['hamlet_name']) ?? $hamlets->first();
                $unit = $hamlet?->neighborhoodUnits?->first();

                $reporterResident = isset($item['reporter_nik'])
                    ? ($residents->get($item['reporter_nik']) ?? $fallbackResident)
                    : $fallbackResident;
                $reporterUser = ! empty($item['from_citizen_account']) ? $citizen : null;

                $submittedAt = $item['submitted_at'];
                $responseMinutes = $item['response_sla_minutes'] ?? ($category->verification_sla_hours * 60);
                $resolutionMinutes = $item['resolution_sla_minutes'] ?? ($category->resolution_sla_hours * 60);

                if (! empty($item['sequence'])) {
                    $maxSequence = max($maxSequence, (int) $item['sequence']);
                }

                $complaint = Complaint::query()->updateOrCreate(
                    [
                        'village_id' => $village->id,
                        'title' => $item['title'],
                    ],
                    [
                        'uid' => Complaint::query()->where('village_id', $village->id)->where('title', $item['title'])->value('uid') ?? (string) Str::ulid(),
                        'ticket_number' => $item['ticket_number'],
                        'reporter_user_id' => $reporterUser?->id,
                        'reporter_resident_id' => $reporterResident?->id,
                        'registered_by' => $reporterUser ? null : $operator->id,
                        'submission_channel' => $item['submission_channel'],
                        'type' => $item['type'],
                        'urgency' => $item['urgency'],
                        'complaint_category_id' => $category->id,
                        'priority' => $item['priority'],
                        'confidentiality' => $item['confidentiality'] ?? 'NORMAL',
                        'description' => $item['description'],
                        'hamlet_id' => $hamlet?->id,
                        'neighborhood_unit_id' => $unit instanceof NeighborhoodUnit ? $unit->id : null,
                        'location_text' => $item['location_text'],
                        'latitude' => $item['latitude'],
                        'longitude' => $item['longitude'],
                        'verification_sla_hours' => $category->verification_sla_hours,
                        'resolution_sla_hours' => $category->resolution_sla_hours,
                        'response_sla_minutes' => $responseMinutes,
                        'resolution_sla_minutes' => $resolutionMinutes,
                        'received_at' => $submittedAt,
                        'submitted_at' => $submittedAt,
                        'verification_due_at' => $submittedAt?->copy()->addHours($category->verification_sla_hours),
                        'verified_at' => $item['verified_at'] ?? null,
                        'response_due_at' => $item['response_due_at'] ?? $submittedAt?->copy()->addMinutes($responseMinutes),
                        'resolution_due_at' => $item['resolution_due_at'] ?? $submittedAt?->copy()->addMinutes($resolutionMinutes),
                        'first_response_at' => $item['first_response_at'] ?? null,
                        'resolved_at' => $item['resolved_at'] ?? null,
                        'closed_at' => $item['closed_at'] ?? null,
                        'sla_paused_at' => $item['sla_paused_at'] ?? null,
                        'sla_paused_seconds' => $item['sla_paused_seconds'] ?? 0,
                        'sla_breach_reason' => $item['sla_breach_reason'] ?? null,
                        'status' => $item['status'],
                        'public_resolution_summary' => $item['public_resolution_summary'] ?? null,
                        'created_by' => $reporterUser?->id ?? $operator->id,
                        'updated_by' => $coordinator->id,
                    ],
                );

                $this->syncAssignments($complaint, $item['assignments'] ?? [], $users, $coordinator);
                $this->syncFollowUps($complaint, $item['follow_ups'] ?? [], $users, $operator);
                $this->syncEvents($complaint, $item, $reporterUser ?? $operator, $verifier, $coordinator);
                $this->syncRating($complaint, $item['rating'] ?? null, $citizen);
            }

            if ($maxSequence > 0) {
                DB::table('complaint_number_sequences')->updateOrInsert(
                    ['village_id' => $village->id, 'year' => $year],
                    [
                        'current_number' => max(
                            $maxSequence,
                            (int) DB::table('complaint_number_sequences')->where('village_id', $village->id)->where('year', $year)->value('current_number'),
                        ),
                        'updated_at' => now(),
                        'created_at' => now(),
                    ],
                );
            }
        });
    }

    /**
     * @param  array<int, array<string, mixed>>  $assignments
     * @param  \Illuminate\Support\Collection<string, User>  $users
     */
    private function syncAssignments(Complaint $complaint, array $assignments, $users, User $coordinator): void
    {
        if ($assignments === [] || $complaint->assignments()->exists()) {
            return;
        }

        $firstId = null;

        foreach ($assignments as $assignmentData) {
            $assignee = $users->get($assignmentData['assignee_username']) ?? $coordinator;

            $assignment = ComplaintAssignment::query()->create([
                'complaint_id' => $complaint->id,
                'from_user_id' => $coordinator->id,
                'to_user_id' => $assignee->id,
                'institution_id' => $assignee->institution_id,
                'instruction' => $assignmentData['instruction'],
                'priority' => $complaint->priority,
                'response_due_at' => $complaint->response_due_at,
                'due_at' => $complaint->resolution_due_at ?? now()->addDays(5),
                'status' => $assignmentData['status'],
                'read_at' => $assignmentData['read_at'] ?? null,
                'started_at' => $assignmentData['started_at'] ?? null,
                'completed_at' => $assignmentData['completed_at'] ?? null,
                'completion_note' => $assignmentData['completion_note'] ?? null,
            ]);

            $firstId ??= $assignment->id;
        }

        if ($firstId !== null) {
            $complaint->updateQuietly(['current_assignment_id' => $firstId]);
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $followUps
     * @param  \Illuminate\Support\Collection<string, User>  $users
     */
    private function syncFollowUps(Complaint $complaint, array $followUps, $users, User $fallbackRecorder): void
    {
        if ($followUps === [] || $complaint->followUps()->exists()) {
            return;
        }

        $assignmentId = $complaint->current_assignment_id ?: $complaint->assignments()->value('id');
        if (! $assignmentId) {
            return;
        }

        foreach ($followUps as $entry) {
            $recorder = $users->get($entry['recorder_username'] ?? '') ?? $fallbackRecorder;

            ComplaintFollowUp::query()->create([
                'complaint_id' => $complaint->id,
                'complaint_assignment_id' => $assignmentId,
                'action_type' => $entry['action_type'],
                'occurred_at' => $entry['occurred_at'],
                'public_summary' => $entry['public_summary'],
                'internal_notes' => $entry['internal_notes'] ?? null,
                'result_status' => $entry['result_status'],
                'recorded_by' => $recorder->id,
            ]);
        }
    }

    private function syncEvents(Complaint $complaint, array $item, User $reporter, User $verifier, User $coordinator): void
    {
        if ($complaint->events()->exists()) {
            return;
        }

        $createdTime = $item['submitted_at']?->copy()->subMinutes(10) ?? now()->subDays(2);
        $complaint->events()->create([
            'actor_id' => $reporter->id,
            'from_status' => null,
            'to_status' => 'DRAFT',
            'action' => 'DRAFT_CREATED',
            'occurred_at' => $createdTime,
        ]);

        if ($item['status'] === 'DRAFT') {
            return;
        }

        $complaint->events()->create([
            'actor_id' => $reporter->id,
            'from_status' => 'DRAFT',
            'to_status' => 'SUBMITTED',
            'action' => 'SUBMITTED',
            'occurred_at' => $item['submitted_at'] ?? now()->subDay(),
        ]);

        if (! empty($item['verified_at'])) {
            $complaint->events()->create([
                'actor_id' => $verifier->id,
                'from_status' => 'SUBMITTED',
                'to_status' => 'VERIFIED',
                'action' => 'VERIFIED',
                'occurred_at' => $item['verified_at'],
            ]);
        }

        if ($item['status'] === 'REVISION_REQUIRED') {
            $complaint->events()->create([
                'actor_id' => $verifier->id,
                'from_status' => 'SUBMITTED',
                'to_status' => 'REVISION_REQUIRED',
                'action' => 'REVISION_REQUIRED',
                'notes' => 'Mohon tambahkan patok lokasi spesifik dan foto kondisi jalan terbaru.',
                'occurred_at' => $item['sla_paused_at'] ?? now()->subDays(3),
            ]);

            return;
        }

        if (! empty($item['assignments'])) {
            $complaint->events()->create([
                'actor_id' => $coordinator->id,
                'from_status' => ! empty($item['verified_at']) ? 'VERIFIED' : 'SUBMITTED',
                'to_status' => 'ASSIGNED',
                'action' => $item['urgency'] === 'EMERGENCY' ? 'AUTO_DISPATCHED' : 'ASSIGNED',
                'occurred_at' => ($item['verified_at'] ?? $item['submitted_at'])?->copy()->addMinutes(15) ?? now()->subHours(2),
            ]);
        }

        if (! empty($item['first_response_at'])) {
            $complaint->events()->create([
                'actor_id' => $coordinator->id,
                'from_status' => 'ASSIGNED',
                'to_status' => 'IN_PROGRESS',
                'action' => 'FOLLOW_UP_RECORDED',
                'occurred_at' => $item['first_response_at'],
            ]);
        }

        if (! empty($item['resolved_at'])) {
            $complaint->events()->create([
                'actor_id' => $coordinator->id,
                'from_status' => 'IN_PROGRESS',
                'to_status' => 'RESOLVED',
                'action' => 'RESOLVED',
                'notes' => $item['public_resolution_summary'] ?? null,
                'occurred_at' => $item['resolved_at'],
            ]);
        }

        if (! empty($item['closed_at'])) {
            $complaint->events()->create([
                'actor_id' => $coordinator->id,
                'from_status' => 'RESOLVED',
                'to_status' => 'CLOSED',
                'action' => 'CLOSED',
                'occurred_at' => $item['closed_at'],
            ]);
        }
    }

    private function syncRating(Complaint $complaint, ?array $ratingData, User $citizen): void
    {
        if ($ratingData === null || $complaint->rating()->exists()) {
            return;
        }

        ComplaintRating::query()->create([
            'complaint_id' => $complaint->id,
            'reporter_user_id' => $complaint->reporter_user_id ?: $citizen->id,
            'rating' => $ratingData['rating'],
            'review' => $ratingData['review'],
            'improvement_suggestion' => $ratingData['improvement_suggestion'] ?? null,
            'submitted_at' => $ratingData['submitted_at'],
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function complaints(string $villageCode, int $year): array
    {
        $now = now();
        $ticket = fn (int $sequence): string => sprintf('PGD/%s/%d/%06d', $villageCode, $year, $sequence);

        return [
            [
                'sequence' => 1,
                'ticket_number' => $ticket(1),
                'title' => 'Perbaikan Lampu Penerangan Jalan Poros Dusun Jampu',
                'description' => 'Tiga titik lampu penerangan jalan umum di depan balai dusun dan pertigaan sekolah dasar padam selama empat malam terakhir sehingga jalan gelap saat magrib.',
                'category_code' => 'INFRASTRUKTUR',
                'type' => 'COMPLAINT',
                'urgency' => 'NORMAL',
                'priority' => 'NORMAL',
                'submission_channel' => 'PORTAL',
                'from_citizen_account' => true,
                'reporter_nik' => '7312020101900001',
                'hamlet_name' => 'Dusun Jampu',
                'location_text' => 'Jl. Poros Jampu depan SD Negeri 12 Jampu, Dusun Jampu',
                'latitude' => -4.3968400,
                'longitude' => 119.9324500,
                'status' => 'CLOSED',
                'submitted_at' => $now->copy()->subMonthsNoOverflow(5)->setDay(12)->setTime(9, 15),
                'verified_at' => $now->copy()->subMonthsNoOverflow(5)->setDay(12)->setTime(11, 30),
                'first_response_at' => $now->copy()->subMonthsNoOverflow(5)->setDay(13)->setTime(8, 45),
                'resolved_at' => $now->copy()->subMonthsNoOverflow(5)->setDay(14)->setTime(16, 20),
                'closed_at' => $now->copy()->subMonthsNoOverflow(5)->setDay(15)->setTime(10, 0),
                'public_resolution_summary' => 'Tim teknis desa bersama petugas PUPR telah mengganti tiga unit lampu LED PJU beserta sensor foto sel dan lampu kembali menyala normal.',
                'assignments' => [
                    [
                        'assignee_username' => 'demo_pengaduan_pupr_jampu',
                        'instruction' => 'Periksa jaringan PJU di Poros Jampu dan lakukan penggantian lampu mati.',
                        'status' => 'COMPLETED',
                        'read_at' => $now->copy()->subMonthsNoOverflow(5)->setDay(12)->setTime(13, 0),
                        'started_at' => $now->copy()->subMonthsNoOverflow(5)->setDay(13)->setTime(8, 45),
                        'completed_at' => $now->copy()->subMonthsNoOverflow(5)->setDay(14)->setTime(16, 20),
                        'completion_note' => 'Tiga unit lampu LED PJU telah diganti dan diuji menyala normal.',
                    ],
                ],
                'follow_ups' => [
                    [
                        'recorder_username' => 'demo_pengaduan_pupr_jampu',
                        'action_type' => 'REPAIR',
                        'occurred_at' => $now->copy()->subMonthsNoOverflow(5)->setDay(13)->setTime(10, 0),
                        'public_summary' => 'Pengecekan tiang PJU menemukan 3 lampu putus akibat korsleting kabel sambungan.',
                        'internal_notes' => 'Pengadaan 3 unit lampu LED 50W melalui stok pemeliharaan desa.',
                        'result_status' => 'COMPLETED',
                    ],
                ],
                'rating' => [
                    'rating' => 5,
                    'review' => 'Penanganan cepat, lampu jalan kembali terang dalam dua hari kerja.',
                    'improvement_suggestion' => 'Mohon pemeriksaan rutin lampu PJU setiap triwulan.',
                    'submitted_at' => $now->copy()->subMonthsNoOverflow(5)->setDay(15)->setTime(14, 0),
                ],
            ],
            [
                'sequence' => 2,
                'ticket_number' => $ticket(2),
                'title' => 'Pembersihan Saluran Drainase Tersumbat Menjelang Musim Hujan',
                'description' => 'Saluran drainase sepanjang Lorong Masjid Taqwa dipenuhi endapan pasir dan ranting sehingga air meluap ke halaman rumah warga saat hujan deras.',
                'category_code' => 'LINGKUNGAN',
                'type' => 'COMPLAINT',
                'urgency' => 'NORMAL',
                'priority' => 'NORMAL',
                'submission_channel' => 'COUNTER',
                'reporter_nik' => '7312021405820001',
                'hamlet_name' => 'Dusun Jampu',
                'location_text' => 'Lorong Masjid Taqwa, RT 003 / RW 001, Dusun Jampu',
                'latitude' => -4.3974100,
                'longitude' => 119.9339200,
                'status' => 'RESOLVED',
                'submitted_at' => $now->copy()->subMonthsNoOverflow(4)->setDay(18)->setTime(10, 0),
                'verified_at' => $now->copy()->subMonthsNoOverflow(4)->setDay(18)->setTime(14, 15),
                'first_response_at' => $now->copy()->subMonthsNoOverflow(4)->setDay(19)->setTime(9, 0),
                'resolved_at' => $now->copy()->subMonthsNoOverflow(4)->setDay(21)->setTime(15, 30),
                'public_resolution_summary' => 'Pengerukan sedimen dan pembersihan saluran drainase sepanjang 180 meter telah selesai dilakukan bersama warga dan petugas desa.',
                'assignments' => [
                    [
                        'assignee_username' => 'demo_pengaduan_pupr_jampu',
                        'instruction' => 'Koordinasikan pembersihan dan normalisasi saluran drainase Lorong Masjid Taqwa.',
                        'status' => 'COMPLETED',
                        'read_at' => $now->copy()->subMonthsNoOverflow(4)->setDay(18)->setTime(15, 0),
                        'started_at' => $now->copy()->subMonthsNoOverflow(4)->setDay(19)->setTime(9, 0),
                        'completed_at' => $now->copy()->subMonthsNoOverflow(4)->setDay(21)->setTime(15, 30),
                        'completion_note' => 'Drainase telah bersih dan aliran air kembali lancar.',
                    ],
                ],
                'follow_ups' => [
                    [
                        'recorder_username' => 'demo_pengaduan_pupr_jampu',
                        'action_type' => 'FIELD_CHECK',
                        'occurred_at' => $now->copy()->subMonthsNoOverflow(4)->setDay(19)->setTime(9, 30),
                        'public_summary' => 'Survei lapangan bersama Kepala Dusun Jampu menjadwalkan kerja bakti pengerukan drainase.',
                        'result_status' => 'COMPLETED',
                    ],
                ],
            ],
            [
                'sequence' => 3,
                'ticket_number' => $ticket(3),
                'title' => 'Penjadwalan Pemeriksaan Kesehatan Lansia di Posyandu Lenrang',
                'description' => 'Mohon jadwal layanan pemeriksaan tekanan darah dan gula darah bagi lansia di Dusun Lenrang diinformasikan lebih awal melalui papan pengumuman dan grup RT.',
                'category_code' => 'POSYANDU',
                'type' => 'ASPIRATION',
                'urgency' => 'NORMAL',
                'priority' => 'NORMAL',
                'submission_channel' => 'PORTAL',
                'reporter_nik' => '7312026208850002',
                'hamlet_name' => 'Dusun Lenrang',
                'location_text' => 'Posyandu Anggrek Dusun Lenrang',
                'latitude' => -4.4001200,
                'longitude' => 119.9361800,
                'status' => 'CLOSED',
                'submitted_at' => $now->copy()->subMonthsNoOverflow(3)->setDay(8)->setTime(8, 30),
                'verified_at' => $now->copy()->subMonthsNoOverflow(3)->setDay(8)->setTime(11, 0),
                'first_response_at' => $now->copy()->subMonthsNoOverflow(3)->setDay(9)->setTime(9, 15),
                'resolved_at' => $now->copy()->subMonthsNoOverflow(3)->setDay(10)->setTime(14, 0),
                'closed_at' => $now->copy()->subMonthsNoOverflow(3)->setDay(11)->setTime(9, 30),
                'public_resolution_summary' => 'Jadwal rutin Posyandu Lansia tanggal 12 setiap bulan telah diterbitkan di menu Pengumuman Desa dan disampaikan ke seluruh Ketua RT.',
                'assignments' => [
                    [
                        'assignee_username' => 'demo_pengaduan_puskesmas_jampu',
                        'instruction' => 'Koordinasikan jadwal pemeriksaan kesehatan lansia dengan kader Posyandu Dusun Lenrang.',
                        'status' => 'COMPLETED',
                        'read_at' => $now->copy()->subMonthsNoOverflow(3)->setDay(8)->setTime(13, 0),
                        'started_at' => $now->copy()->subMonthsNoOverflow(3)->setDay(9)->setTime(9, 15),
                        'completed_at' => $now->copy()->subMonthsNoOverflow(3)->setDay(10)->setTime(14, 0),
                        'completion_note' => 'Jadwal Posyandu Lansia telah dipublikasikan.',
                    ],
                ],
                'follow_ups' => [
                    [
                        'recorder_username' => 'demo_pengaduan_puskesmas_jampu',
                        'action_type' => 'COORDINATION',
                        'occurred_at' => $now->copy()->subMonthsNoOverflow(3)->setDay(9)->setTime(9, 30),
                        'public_summary' => 'Kader Posyandu dan bidan desa menyepakati jadwal tetap setiap tanggal 12 pukul 08.30 WITA.',
                        'result_status' => 'COMPLETED',
                    ],
                ],
            ],
            [
                'sequence' => 4,
                'ticket_number' => $ticket(4),
                'title' => 'Kebocoran Pipa Induk Air Bersih di RT 002 Dusun Lonrong',
                'description' => 'Sambungan pipa distribusi air bersih di persimpangan Jl. Sawitto Lonrong mengalami kebocoran cukup deras sehingga tekanan air ke rumah warga berkurang.',
                'category_code' => 'AIR_BERSIH',
                'type' => 'COMPLAINT',
                'urgency' => 'NORMAL',
                'priority' => 'HIGH',
                'submission_channel' => 'PHONE',
                'reporter_nik' => '7312020309790001',
                'hamlet_name' => 'Dusun Lonrong',
                'location_text' => 'Jl. Sawitto Lonrong RT 002 / RW 001, Dusun Lonrong',
                'latitude' => -4.3945500,
                'longitude' => 119.9298400,
                'status' => 'IN_PROGRESS',
                'submitted_at' => $now->copy()->subMonthsNoOverflow(2)->setDay(14)->setTime(13, 20),
                'verified_at' => $now->copy()->subMonthsNoOverflow(2)->setDay(14)->setTime(15, 0),
                'first_response_at' => $now->copy()->subDays(2)->setTime(9, 20),
                'response_due_at' => $now->copy()->addHours(18),
                'resolution_due_at' => $now->copy()->addDays(2),
                'assignments' => [
                    [
                        'assignee_username' => 'demo_pengaduan_pupr_jampu',
                        'instruction' => 'Lakukan penggantian klem sambungan pipa distribusi air bersih yang bocor.',
                        'status' => 'IN_PROGRESS',
                        'read_at' => $now->copy()->subDays(2)->setTime(8, 30),
                        'started_at' => $now->copy()->subDays(2)->setTime(9, 20),
                    ],
                ],
                'follow_ups' => [
                    [
                        'recorder_username' => 'demo_pengaduan_pupr_jampu',
                        'action_type' => 'REPAIR',
                        'occurred_at' => $now->copy()->subDays(2)->setTime(9, 20),
                        'public_summary' => 'Penutupan katup sementara dan pemasangan klem sambungan pipa 2 inci sedang berlangsung di lokasi.',
                        'internal_notes' => 'Menunggu pengeringan lem PVC 24 jam sebelum tekanan air dinaikkan penuh.',
                        'result_status' => 'IN_PROGRESS',
                    ],
                ],
            ],
            [
                'sequence' => 5,
                'ticket_number' => $ticket(5),
                'title' => 'Kecelakaan Sepeda Motor dan Tumpahan Oli di Tikungan Desa Jampu',
                'description' => 'Terjadi kecelakaan tunggal sepeda motor akibat jalan licin bekas tumpahan oli di tikungan tajam sebelum jembatan Jampu. Pengendara luka ringan dan lokasi perlu rambu sementara serta penanganan medis.',
                'category_code' => 'KECELAKAAN',
                'type' => 'COMPLAINT',
                'urgency' => 'EMERGENCY',
                'priority' => 'URGENT',
                'response_sla_minutes' => 10,
                'resolution_sla_minutes' => 180,
                'submission_channel' => 'PORTAL',
                'from_citizen_account' => true,
                'reporter_nik' => '7312020101900001',
                'hamlet_name' => 'Dusun Jampu',
                'location_text' => 'Tikungan Jembatan Poros Desa Jampu',
                'latitude' => -4.3979800,
                'longitude' => 119.9317100,
                'status' => 'IN_PROGRESS',
                'submitted_at' => $now->copy()->subMonthsNoOverflow(1)->setDay(21)->setTime(7, 45),
                'first_response_at' => $now->copy()->subMonthsNoOverflow(1)->setDay(21)->setTime(7, 52),
                'response_due_at' => $now->copy()->addMinutes(10),
                'resolution_due_at' => $now->copy()->addHours(2),
                'assignments' => [
                    [
                        'assignee_username' => 'demo_pengaduan_puskesmas_jampu',
                        'instruction' => 'Tindak lanjuti pertolongan pertama medis bagi korban kecelakaan di tikungan Jampu.',
                        'status' => 'IN_PROGRESS',
                        'read_at' => $now->copy()->subMonthsNoOverflow(1)->setDay(21)->setTime(7, 50),
                        'started_at' => $now->copy()->subMonthsNoOverflow(1)->setDay(21)->setTime(7, 52),
                    ],
                    [
                        'assignee_username' => 'demo_pengaduan_dishub_jampu',
                        'instruction' => 'Pasang rambu peringatan sementara dan bersihkan ceceran oli di badan jalan.',
                        'status' => 'PENDING',
                    ],
                ],
                'follow_ups' => [
                    [
                        'recorder_username' => 'demo_pengaduan_puskesmas_jampu',
                        'action_type' => 'SERVICE',
                        'occurred_at' => $now->copy()->subMonthsNoOverflow(1)->setDay(21)->setTime(7, 52),
                        'public_summary' => 'Petugas Puskesmas telah memberikan perawatan luka ringan kepada pengendara dan area jalan ditaburi pasir oleh warga.',
                        'result_status' => 'IN_PROGRESS',
                    ],
                ],
            ],
            [
                'sequence' => 6,
                'ticket_number' => $ticket(6),
                'title' => 'Kerusakan Pagar Pengaman Jembatan Penghubung Lenrang–Lonrong',
                'description' => 'Pagar besi pengaman sisi kanan jembatan penghubung antar dusun bengkok dan sebagian lantai kayu jembatan lapuk sehingga membahayakan anak sekolah yang melintas.',
                'category_code' => 'INFRASTRUKTUR',
                'type' => 'COMPLAINT',
                'urgency' => 'NORMAL',
                'priority' => 'HIGH',
                'submission_channel' => 'COUNTER',
                'reporter_nik' => '7312022004780001',
                'hamlet_name' => 'Dusun Lenrang',
                'location_text' => 'Jembatan Penghubung Dusun Lenrang – Dusun Lonrong',
                'latitude' => -4.3989100,
                'longitude' => 119.9351400,
                'status' => 'ASSIGNED',
                'submitted_at' => $now->copy()->subDays(9)->setTime(9, 0),
                'verified_at' => $now->copy()->subDays(9)->setTime(11, 0),
                'response_due_at' => $now->copy()->subDays(8)->setTime(11, 0),
                'resolution_due_at' => $now->copy()->subDays(2)->setTime(9, 0),
                'assignments' => [
                    [
                        'assignee_username' => 'demo_pengaduan_pupr_jampu',
                        'instruction' => 'Tinjau kerusakan struktur jembatan penghubung Lenrang–Lonrong dan susun rencana perbaikan segera.',
                        'status' => 'PENDING',
                    ],
                ],
            ],
            [
                'sequence' => 7,
                'ticket_number' => $ticket(7),
                'title' => 'Kebakaran Lahan Kering Dekat Kebun Warga Dusun Jampu',
                'description' => 'Terjadi kebakaran semak dan lahan kering seluas ±0,5 hektare sekitar 80 meter dari rumah warga Dusun Jampu disertai angin kencang.',
                'category_code' => 'KEBAKARAN',
                'type' => 'COMPLAINT',
                'urgency' => 'EMERGENCY',
                'priority' => 'URGENT',
                'response_sla_minutes' => 5,
                'resolution_sla_minutes' => 120,
                'submission_channel' => 'PHONE',
                'reporter_nik' => '7312020811800001',
                'hamlet_name' => 'Dusun Jampu',
                'location_text' => 'Perbatasan kebun selatan RT 004 / RW 001, Dusun Jampu',
                'latitude' => -4.3993200,
                'longitude' => 119.9329100,
                'status' => 'ASSIGNED',
                'submitted_at' => $now->copy()->subMinutes(15),
                'response_due_at' => $now->copy()->subMinutes(10),
                'resolution_due_at' => $now->copy()->addMinutes(105),
                'assignments' => [
                    [
                        'assignee_username' => 'demo_pengaduan_damkar_jampu',
                        'instruction' => 'Segera luncurkan unit pemadam kebakaran ke lahan selatan Dusun Jampu.',
                        'status' => 'PENDING',
                    ],
                    [
                        'assignee_username' => 'demo_pengaduan_bpbd_jampu',
                        'instruction' => 'Amankan warga sekitar dan buat sekat bakar pencegahan meluasnya api.',
                        'status' => 'READ',
                        'read_at' => $now->copy()->subMinutes(8),
                    ],
                ],
            ],
            [
                'sequence' => 8,
                'ticket_number' => $ticket(8),
                'title' => 'Laporan Dugaan Pungutan Tidak Resmi Pengurusan Surat Keterangan',
                'description' => 'Warga diminta membayar biaya tambahan di luar ketentuan resmi saat menanyakan percepatan pengantar berkas administrasi. Mohon ditindaklanjuti secara rahasia.',
                'category_code' => 'ADMINISTRASI_DESA',
                'type' => 'CRITICISM',
                'urgency' => 'NORMAL',
                'priority' => 'HIGH',
                'confidentiality' => 'CONFIDENTIAL',
                'submission_channel' => 'PORTAL',
                'from_citizen_account' => true,
                'reporter_nik' => '7312020101900001',
                'hamlet_name' => 'Dusun Jampu',
                'location_text' => 'Kantor Pelayanan Desa Jampu',
                'latitude' => -4.3965200,
                'longitude' => 119.9331000,
                'status' => 'SUBMITTED',
                'submitted_at' => $now->copy()->subHours(12),
                'response_due_at' => $now->copy()->addHours(12),
                'resolution_due_at' => $now->copy()->addDays(4),
            ],
            [
                'sequence' => 9,
                'ticket_number' => $ticket(9),
                'title' => 'Penumpukan Sampah Rumah Tangga di Sekitar Pasar Tani Lenrang',
                'description' => 'Bak penampungan sampah sementara di dekat Pasar Tani penuh meluber dan menimbulkan bau menyengat sejak tiga hari terakhir.',
                'category_code' => 'SAMPAH',
                'type' => 'COMPLAINT',
                'urgency' => 'NORMAL',
                'priority' => 'NORMAL',
                'submission_channel' => 'PORTAL',
                'reporter_nik' => '7312022710880001',
                'hamlet_name' => 'Dusun Lenrang',
                'location_text' => 'Kompleks Pasar Tani Dusun Lenrang',
                'latitude' => -4.4004500,
                'longitude' => 119.9369000,
                'status' => 'SUBMITTED',
                'submitted_at' => $now->copy()->subHours(4),
                'response_due_at' => $now->copy()->addHours(20),
                'resolution_due_at' => $now->copy()->addDays(5),
            ],
            [
                'sequence' => 10,
                'ticket_number' => $ticket(10),
                'title' => 'Usulan Pengadaan Tempat Sampah Terpilah di Setiap RT',
                'description' => 'Mengusulkan penyediaan tempat sampah organik dan anorganik di titik kumpul masing-masing RT agar pemilahan sampah dimulai dari lingkungan rumah tangga.',
                'category_code' => 'LINGKUNGAN',
                'type' => 'SUGGESTION',
                'urgency' => 'NORMAL',
                'priority' => 'NORMAL',
                'submission_channel' => 'LETTER',
                'reporter_nik' => '7312024501840002',
                'hamlet_name' => 'Dusun Jampu',
                'location_text' => 'Seluruh RT di Desa Jampu',
                'latitude' => -4.3971000,
                'longitude' => 119.9336000,
                'status' => 'VERIFIED',
                'submitted_at' => $now->copy()->subDays(2),
                'verified_at' => $now->copy()->subDay(),
                'response_due_at' => $now->copy()->addHours(8),
                'resolution_due_at' => $now->copy()->addDays(3),
            ],
            [
                'sequence' => 11,
                'ticket_number' => $ticket(11),
                'title' => 'Permintaan Perbaikan Jalan Usaha Tani Menuju Sawah Timur',
                'description' => 'Jalan usaha tani sepanjang sawah timur rusak berlubang dan sulit dilalui gerobak panen saat musim panen padi.',
                'category_code' => 'PERTANIAN',
                'type' => 'COMPLAINT',
                'urgency' => 'NORMAL',
                'priority' => 'NORMAL',
                'submission_channel' => 'PORTAL',
                'from_citizen_account' => true,
                'reporter_nik' => '7312020101900001',
                'hamlet_name' => 'Dusun Lonrong',
                'location_text' => 'Hamparan Sawah Timur Dusun Lonrong',
                'latitude' => -4.3939800,
                'longitude' => 119.9289000,
                'status' => 'REVISION_REQUIRED',
                'submitted_at' => $now->copy()->subDays(5),
                'sla_paused_at' => $now->copy()->subDays(4),
                'sla_paused_seconds' => 86400,
            ],
            [
                'sequence' => null,
                'ticket_number' => null,
                'title' => 'Permohonan Informasi Jadwal Pendaftaran Beasiswa Anak Desa',
                'description' => 'Ingin menanyakan persyaratan berkas dan batas waktu pengajuan program bantuan perlengkapan sekolah bagi siswa kurang mampu di Desa Jampu.',
                'category_code' => 'PENDIDIKAN',
                'type' => 'INFORMATION_REQUEST',
                'urgency' => 'NORMAL',
                'priority' => 'NORMAL',
                'submission_channel' => 'PORTAL',
                'from_citizen_account' => true,
                'reporter_nik' => '7312020101900001',
                'hamlet_name' => 'Dusun Jampu',
                'location_text' => 'Dusun Jampu, Desa Jampu',
                'latitude' => null,
                'longitude' => null,
                'status' => 'DRAFT',
                'submitted_at' => null,
            ],
        ];
    }
}
