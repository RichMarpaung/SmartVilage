<?php

namespace Database\Seeders;

use App\Models\Complaint;
use App\Models\ComplaintAssignment;
use App\Models\ComplaintCategory;
use App\Models\ComplaintFollowUp;
use App\Models\ComplaintRating;
use App\Models\Hamlet;
use App\Models\Institution;
use App\Models\InstitutionDivision;
use App\Models\Resident;
use App\Models\User;
use App\Models\Village;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class MamujuTengahComplaintDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('MamujuTengahComplaintDemoSeeder hanya boleh dijalankan di lingkungan local atau testing.');
        }

        if (! User::query()->where('username', 'operator_pupr')->exists()) {
            $this->call(MamujuTengahOpdSeeder::class);
        }

        DB::transaction(function (): void {
            $village = Village::query()->where('code', '76.06.04.2002')->firstOrFail();
            $year = (int) now()->year;

            $coordinator = User::query()->where('username', 'sekdes_topoyo')->firstOrFail();
            $villageOperator = User::query()->where('username', 'operator_topoyo')->firstOrFail();
            $citizenUser = User::query()->where('username', 'warga_topoyo')->firstOrFail();
            $citizenResident = $citizenUser->resident ?? Resident::query()->where('village_id', $village->id)->first();
            $hamlet = Hamlet::query()->where('village_id', $village->id)->with('neighborhoodUnits')->first();
            $unit = $hamlet?->neighborhoodUnits?->first();

            $users = User::query()
                ->where('scope_type', 'regency')
                ->where('scope_id', $village->district->regency_id)
                ->with(['institution', 'division'])
                ->get()
                ->keyBy('username');

            $categories = ComplaintCategory::query()->whereNull('village_id')->get()->keyBy('code');
            $institutions = Institution::query()->get()->keyBy('code');
            $divisions = InstitutionDivision::query()->get()->groupBy('institution_id');

            $maxSequence = 0;

            foreach ($this->tickets($village->code, $year) as $seq => $item) {
                $sequence = $seq + 1;
                $maxSequence = max($maxSequence, $sequence);
                $ticketNumber = sprintf('PGD/%s/%d/%06d', $village->code, $year, $sequence);
                $category = $categories->get($item['category_code']) ?? $categories->firstOrFail();

                $complaint = Complaint::query()->updateOrCreate(
                    ['village_id' => $village->id, 'title' => $item['title']],
                    [
                        'uid' => Complaint::query()->where('village_id', $village->id)->where('title', $item['title'])->value('uid') ?? (string) Str::ulid(),
                        'ticket_number' => $ticketNumber,
                        'reporter_user_id' => $citizenUser->id,
                        'reporter_resident_id' => $citizenResident?->id,
                        'registered_by' => $item['channel'] === 'PORTAL' ? null : $villageOperator->id,
                        'submission_channel' => $item['channel'],
                        'type' => $item['type'],
                        'urgency' => $item['urgency'],
                        'complaint_category_id' => $category->id,
                        'priority' => $item['urgency'] === 'EMERGENCY' ? 'URGENT' : 'NORMAL',
                        'confidentiality' => 'NORMAL',
                        'description' => $item['description'],
                        'hamlet_id' => $hamlet?->id,
                        'neighborhood_unit_id' => $unit?->id,
                        'location_text' => $item['location'],
                        'latitude' => -2.0785000 + ($sequence * 0.0004),
                        'longitude' => 119.3542000 + ($sequence * 0.0004),
                        'verification_sla_hours' => $category->verification_sla_hours,
                        'resolution_sla_hours' => $category->resolution_sla_hours,
                        'response_sla_minutes' => $item['urgency'] === 'EMERGENCY' ? 10 : 720,
                        'resolution_sla_minutes' => $item['urgency'] === 'EMERGENCY' ? 180 : 4320,
                        'received_at' => $item['submitted_at'],
                        'submitted_at' => $item['submitted_at'],
                        'verification_due_at' => $item['submitted_at']->copy()->addHours($category->verification_sla_hours),
                        'verified_at' => $item['urgency'] === 'EMERGENCY' ? null : $item['submitted_at']->copy()->addMinutes(20),
                        'response_due_at' => $item['submitted_at']->copy()->addMinutes($item['urgency'] === 'EMERGENCY' ? 10 : 720),
                        'resolution_due_at' => $item['submitted_at']->copy()->addMinutes($item['urgency'] === 'EMERGENCY' ? 180 : 4320),
                        'first_response_at' => $item['first_response_at'] ?? null,
                        'resolved_at' => $item['resolved_at'] ?? null,
                        'closed_at' => $item['closed_at'] ?? null,
                        'status' => $item['status'],
                        'public_resolution_summary' => $item['resolution_summary'] ?? null,
                        'created_by' => $citizenUser->id,
                        'updated_by' => $coordinator->id,
                    ],
                );

                if (! $complaint->assignments()->exists()) {
                    $this->seedHierarchy(
                        $complaint,
                        $item,
                        $institutions->get($item['opd_code']),
                        $divisions->get($institutions->get($item['opd_code'])?->id),
                        $users,
                        $coordinator,
                    );
                }

                if (! $complaint->events()->exists()) {
                    $complaint->events()->create([
                        'actor_id' => $citizenUser->id,
                        'from_status' => null,
                        'to_status' => 'SUBMITTED',
                        'action' => 'SUBMITTED',
                        'occurred_at' => $item['submitted_at'],
                    ]);
                    $complaint->events()->create([
                        'actor_id' => $coordinator->id,
                        'from_status' => 'SUBMITTED',
                        'to_status' => 'ASSIGNED',
                        'action' => 'AUTO_DISPATCHED',
                        'occurred_at' => $item['submitted_at']->copy()->addMinutes(5),
                    ]);
                    if (! empty($item['division_code'])) {
                        $complaint->events()->create([
                            'actor_id' => $users->get($item['operator_username'])?->id ?? $coordinator->id,
                            'from_status' => 'ASSIGNED',
                            'to_status' => 'ASSIGNED',
                            'action' => 'DISPOSED_TO_DIVISION',
                            'occurred_at' => $item['submitted_at']->copy()->addMinutes(25),
                        ]);
                    }
                    if (! empty($item['resolved_at'])) {
                        $complaint->events()->create([
                            'actor_id' => $coordinator->id,
                            'from_status' => 'IN_PROGRESS',
                            'to_status' => $item['status'],
                            'action' => $item['status'],
                            'occurred_at' => $item['resolved_at'],
                        ]);
                    }
                }

                if (! empty($item['rating']) && ! $complaint->rating()->exists()) {
                    ComplaintRating::query()->create([
                        'complaint_id' => $complaint->id,
                        'reporter_user_id' => $citizenUser->id,
                        'rating' => $item['rating'],
                        'review' => 'Disposisi dari Operator Dinas ke bidang terkait sangat cepat dan tepat sasaran.',
                        'submitted_at' => $item['closed_at'] ?? now(),
                    ]);
                }
            }

            DB::table('complaint_number_sequences')->updateOrInsert(
                ['village_id' => $village->id, 'year' => $year],
                [
                    'current_number' => max(
                        $maxSequence,
                        (int) DB::table('complaint_number_sequences')->where('village_id', $village->id)->where('year', $year)->value('current_number'),
                    ),
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            );
        });
    }

    private function seedHierarchy(
        Complaint $complaint,
        array $item,
        ?Institution $institution,
        $opdDivisions,
        $users,
        User $coordinator,
    ): void {
        if (! $institution) {
            return;
        }

        $operatorUser = $users->get($item['operator_username']);
        if (! $operatorUser) {
            return;
        }

        // 1. Initial assignment goes to the single Operator Dinas for this OPD.
        if (empty($item['division_code'])) {
            $opAssignment = ComplaintAssignment::query()->create([
                'complaint_id' => $complaint->id,
                'from_user_id' => $coordinator->id,
                'to_user_id' => $operatorUser->id,
                'institution_id' => $institution->id,
                'institution_division_id' => null,
                'instruction' => 'Aduan masuk otomatis ke Operator '.$institution->name.' untuk didisposisikan ke bidang terkait.',
                'priority' => $complaint->priority,
                'response_due_at' => $complaint->response_due_at,
                'due_at' => $complaint->resolution_due_at,
                'status' => 'PENDING',
            ]);

            $complaint->updateQuietly(['current_assignment_id' => $opAssignment->id]);

            return;
        }

        // 2. Operator Dinas already disposed the complaint to a specific internal Bidang.
        $opAssignment = ComplaintAssignment::query()->create([
            'complaint_id' => $complaint->id,
            'from_user_id' => $coordinator->id,
            'to_user_id' => $operatorUser->id,
            'institution_id' => $institution->id,
            'institution_division_id' => null,
            'instruction' => 'Aduan masuk otomatis ke Operator '.$institution->name.'.',
            'priority' => $complaint->priority,
            'response_due_at' => $complaint->response_due_at,
            'due_at' => $complaint->resolution_due_at,
            'status' => 'FORWARDED',
            'read_at' => $item['submitted_at']->copy()->addMinutes(20),
            'completed_at' => $item['submitted_at']->copy()->addMinutes(25),
        ]);

        $division = collect($opdDivisions)->firstWhere('code', $item['division_code']);
        $staffUser = $division ? $users->first(fn (User $u) => (int) $u->institution_division_id === (int) $division->id) : null;
        $targetUser = $staffUser ?: $operatorUser;

        $isCompleted = in_array($item['status'], ['RESOLVED', 'CLOSED'], true);
        $isInProgress = $item['status'] === 'IN_PROGRESS';

        $divisionAssignment = ComplaintAssignment::query()->create([
            'complaint_id' => $complaint->id,
            'parent_id' => $opAssignment->id,
            'from_user_id' => $operatorUser->id,
            'to_user_id' => $targetUser->id,
            'institution_id' => $institution->id,
            'institution_division_id' => $division?->id,
            'instruction' => $item['division_instruction'],
            'priority' => $complaint->priority,
            'response_due_at' => $complaint->response_due_at,
            'due_at' => $complaint->resolution_due_at,
            'status' => $isCompleted ? 'COMPLETED' : ($isInProgress ? 'IN_PROGRESS' : 'PENDING'),
            'read_at' => ($isInProgress || $isCompleted) ? $item['submitted_at']->copy()->addMinutes(35) : null,
            'started_at' => ($isInProgress || $isCompleted) ? ($item['first_response_at'] ?? $item['submitted_at']->copy()->addMinutes(40)) : null,
            'completed_at' => $isCompleted ? $item['resolved_at'] : null,
            'completion_note' => $isCompleted ? ($item['resolution_summary'] ?? null) : null,
        ]);

        $complaint->updateQuietly(['current_assignment_id' => $divisionAssignment->id]);

        if ($isInProgress || $isCompleted) {
            ComplaintFollowUp::query()->create([
                'complaint_id' => $complaint->id,
                'complaint_assignment_id' => $divisionAssignment->id,
                'action_type' => $isCompleted ? 'REPAIR' : 'FIELD_CHECK',
                'occurred_at' => $item['first_response_at'] ?? $item['submitted_at']->copy()->addHour(),
                'public_summary' => $item['follow_up_summary'],
                'result_status' => $isCompleted ? 'COMPLETED' : 'IN_PROGRESS',
                'recorded_by' => $targetUser->id,
            ]);
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function tickets(string $villageCode, int $year): array
    {
        $now = now();

        return [
            [
                'opd_code' => 'dinas_pupr',
                'operator_username' => 'operator_pupr',
                'division_code' => 'bina_marga',
                'division_instruction' => 'Disposisi ke Bidang Bina Marga: lakukan peninjauan dan penambalan badan jalan berlubang di Topoyo.',
                'category_code' => 'INFRASTRUKTUR',
                'type' => 'COMPLAINT',
                'urgency' => 'NORMAL',
                'channel' => 'PORTAL',
                'status' => 'IN_PROGRESS',
                'title' => 'Kerusakan Aspal Ruas Jalan Poros Topoyo – Tabolang',
                'description' => 'Terdapat lubang cukup dalam selebar 1,5 meter di dekat tikungan pasar Topoyo yang membahayakan kendaraan roda dua.',
                'location' => 'Jl. Poros Topoyo – Tabolang, Desa Topoyo',
                'submitted_at' => $now->copy()->subDays(4),
                'first_response_at' => $now->copy()->subDays(3),
                'follow_up_summary' => 'Tim Bidang Bina Marga PUPR telah melakukan pengukuran lokasi dan menjadwalkan penambalan hotmix.',
            ],
            [
                'opd_code' => 'dinas_pupr',
                'operator_username' => 'operator_pupr',
                'division_code' => null,
                'category_code' => 'AIR_BERSIH',
                'type' => 'COMPLAINT',
                'urgency' => 'NORMAL',
                'channel' => 'COUNTER',
                'status' => 'ASSIGNED',
                'title' => 'Saluran Irigasi Sekunder Dusun Bambamanurung Tersumbat Sedimentasi',
                'description' => 'Mohon normalisasi saluran irigasi sepanjang 120 meter karena tertutup lumpur pasca hujan deras.',
                'location' => 'Dusun Bambamanurung RT 001 / RW 001',
                'submitted_at' => $now->copy()->subHours(5),
            ],
            [
                'opd_code' => 'dinas_kesehatan',
                'operator_username' => 'operator_dinkes',
                'division_code' => 'kesmas_gizi',
                'division_instruction' => 'Disposisi ke Bidang Kesmas & Gizi untuk pemberian PMT pemulihan dan pendampingan balita.',
                'category_code' => 'STUNTING',
                'type' => 'COMPLAINT',
                'urgency' => 'NORMAL',
                'channel' => 'PORTAL',
                'status' => 'IN_PROGRESS',
                'title' => 'Permintaan Penambahan Suplemen Gizi Balita di Posyandu Tabolang',
                'description' => 'Kader melaporkan terdapat 6 balita membutuhkan pendampingan gizi lanjutan di Posyandu Dusun Tabolang.',
                'location' => 'Posyandu Harapan Dusun Tabolang',
                'submitted_at' => $now->copy()->subDays(3),
                'first_response_at' => $now->copy()->subDays(2),
                'follow_up_summary' => 'Bidang Kesmas & Gizi Dinkes sedang mendistribusikan paket PMT dan edukasi ke Posyandu.',
            ],
            [
                'opd_code' => 'dinas_pendidikan_kebudayaan',
                'operator_username' => 'operator_disdikbud',
                'division_code' => null,
                'category_code' => 'PENDIDIKAN',
                'type' => 'COMPLAINT',
                'urgency' => 'NORMAL',
                'channel' => 'PORTAL',
                'status' => 'ASSIGNED',
                'title' => 'Atap Ruang Kelas SD Negeri Topoyo Bocor Saat Hujan',
                'description' => 'Dua ruang kelas mengalami kebocoran atap seng sehingga mengganggu proses belajar mengajar saat hujan.',
                'location' => 'SD Negeri Topoyo, Dusun Topoyo',
                'submitted_at' => $now->copy()->subHours(7),
            ],
            [
                'opd_code' => 'dinas_ketahanan_pangan_pertanian',
                'operator_username' => 'operator_dkpp',
                'division_code' => null,
                'category_code' => 'PERTANIAN',
                'type' => 'COMPLAINT',
                'urgency' => 'NORMAL',
                'channel' => 'PHONE',
                'status' => 'ASSIGNED',
                'title' => 'Serangan Hama Wereng pada Lahan Padi Kelompok Tani Tabolang',
                'description' => 'Sekitar 4 hektare sawah petani mulai terserang hama wereng dan membutuhkan pendampingan pengendalian hama.',
                'location' => 'Persawahan Timur Dusun Tabolang',
                'submitted_at' => $now->copy()->subHours(9),
            ],
            [
                'opd_code' => 'dinas_pmptsp',
                'operator_username' => 'operator_dpmptsp',
                'division_code' => 'perizinan_berusaha',
                'division_instruction' => 'Disposisi ke Bidang Perizinan Berusaha untuk pendampingan penerbitan NIB pelaku UMKM.',
                'category_code' => 'PERIZINAN_INVESTASI',
                'type' => 'INFORMATION_REQUEST',
                'urgency' => 'NORMAL',
                'channel' => 'PORTAL',
                'status' => 'CLOSED',
                'title' => 'Pendampingan Pembuatan Nomor Induk Berusaha (NIB) Kelompok UMKM Desa',
                'description' => 'Pelaku usaha olahan hasil tani meminta fasilitasi penerbitan NIB OSS RBA secara kolektif di balai desa.',
                'location' => 'Balai Pertemuan Desa Topoyo',
                'submitted_at' => $now->copy()->subMonthsNoOverflow(1)->setDay(10),
                'first_response_at' => $now->copy()->subMonthsNoOverflow(1)->setDay(11),
                'resolved_at' => $now->copy()->subMonthsNoOverflow(1)->setDay(12),
                'closed_at' => $now->copy()->subMonthsNoOverflow(1)->setDay(13),
                'follow_up_summary' => 'Klinik layanan NIB keliling Bidang Perizinan Berusaha telah dilaksanakan bersama 18 pelaku usaha.',
                'resolution_summary' => '18 pelaku UMKM Desa Topoyo telah resmi memperoleh NIB melalui layanan jemput bola DPMPTSP.',
                'rating' => 5,
            ],
            [
                'opd_code' => 'dinas_pmd',
                'operator_username' => 'operator_pmd',
                'division_code' => 'pemerintahan_desa',
                'division_instruction' => 'Disposisi ke Bidang Pemerintahan Desa untuk pendampingan penyelarasan RPJMDes.',
                'category_code' => 'ADMINISTRASI_DESA',
                'type' => 'SUGGESTION',
                'urgency' => 'NORMAL',
                'channel' => 'LETTER',
                'status' => 'RESOLVED',
                'title' => 'Konsultasi Sinkronisasi Format Laporan Penyelenggaraan Pemerintahan Desa',
                'description' => 'Perangkat desa memohon pedoman pembaruan template LPPD akhir tahun anggaran Kabupaten Mamuju Tengah.',
                'location' => 'Kantor Desa Topoyo',
                'submitted_at' => $now->copy()->subDays(12),
                'first_response_at' => $now->copy()->subDays(11),
                'resolved_at' => $now->copy()->subDays(9),
                'follow_up_summary' => 'Bidang Pemerintahan Desa Dinas PMD telah mengirimkan pedoman dan jadwal asistensi kecamatan.',
                'resolution_summary' => 'Pedoman sinkronisasi LPPD diterima dan diverifikasi melalui asistensi Bidang Pemdes PMD.',
            ],
            [
                'opd_code' => 'dinas_sosial',
                'operator_username' => 'operator_dinsos',
                'division_code' => null,
                'category_code' => 'BANTUAN_SOSIAL',
                'type' => 'COMPLAINT',
                'urgency' => 'NORMAL',
                'channel' => 'COUNTER',
                'status' => 'ASSIGNED',
                'title' => 'Pemutakhiran Data DTKS bagi Lansia Tunggal Terdampak Ekonomi',
                'description' => 'Ada dua rumah tangga lansia miskin di Dusun Bambamanurung yang belum masuk usulan bantuan sosial.',
                'location' => 'Dusun Bambamanurung RT 002',
                'submitted_at' => $now->copy()->subHours(6),
            ],
            [
                'opd_code' => 'dinas_lingkungan_hidup',
                'operator_username' => 'operator_dlh',
                'division_code' => null,
                'category_code' => 'SAMPAH',
                'type' => 'COMPLAINT',
                'urgency' => 'NORMAL',
                'channel' => 'PORTAL',
                'status' => 'ASSIGNED',
                'title' => 'Penumpukan Sampah Pasar Sentral Topoyo Belum Terangkut 3 Hari',
                'description' => 'Volume sampah pasar meningkat drastis dan kontainer sudah penuh meluap ke pinggir jalan.',
                'location' => 'Area TPS Pasar Topoyo',
                'submitted_at' => $now->copy()->subHours(3),
            ],
            [
                'opd_code' => 'dinas_perkimtan',
                'operator_username' => 'operator_perkimtan',
                'division_code' => null,
                'category_code' => 'PERUMAHAN_PERMUKIMAN',
                'type' => 'COMPLAINT',
                'urgency' => 'NORMAL',
                'channel' => 'PORTAL',
                'status' => 'ASSIGNED',
                'title' => 'Usulan Perbaikan Rumah Tidak Layak Huni (RTLH) Dusun Topoyo',
                'description' => 'Tiga unit rumah warga berpenghasilan rendah mengalami kerusakan atap dan dinding kayu cukup parah.',
                'location' => 'Lorong Melati Dusun Topoyo',
                'submitted_at' => $now->copy()->subHours(10),
            ],
            [
                'opd_code' => 'dinas_pora',
                'operator_username' => 'operator_dispora',
                'division_code' => 'kepemudaan_olahraga',
                'division_instruction' => 'Disposisi ke Bidang Kepemudaan & Olahraga untuk survei kelayakan sarana lapangan desa.',
                'category_code' => 'PARIWISATA',
                'type' => 'ASPIRATION',
                'urgency' => 'NORMAL',
                'channel' => 'PORTAL',
                'status' => 'RESOLVED',
                'title' => 'Perbaikan Fasilitas Lapangan Olahraga Pemuda dan Area Wisata Desa',
                'description' => 'Karang Taruna mengusulkan perbaikan pagar jaring lapangan serta papan informasi kawasan wisata lokal.',
                'location' => 'Lapangan Pemuda Topoyo',
                'submitted_at' => $now->copy()->subDays(16),
                'first_response_at' => $now->copy()->subDays(14),
                'resolved_at' => $now->copy()->subDays(10),
                'follow_up_summary' => 'Bidang Kepemudaan & Olahraga Dispora telah meninjau lapangan dan memasukkan usulan pengadaan sarana.',
                'resolution_summary' => 'Verifikasi teknis lapangan selesai dan masuk daftar prioritas bantuan sarana olahraga.',
            ],
            [
                'opd_code' => 'dinas_perhubungan',
                'operator_username' => 'operator_dishub',
                'division_code' => null,
                'category_code' => 'KECELAKAAN',
                'type' => 'COMPLAINT',
                'urgency' => 'EMERGENCY',
                'channel' => 'PHONE',
                'status' => 'ASSIGNED',
                'title' => 'Darurat Kecelakaan Lalu Lintas di Simpang Tiga Pasar Topoyo',
                'description' => 'Tabrakan dua kendaraan di persimpangan Jalan Trans Sulawesi memerlukan pengaturan lalu lintas dan rambu peringatan segera.',
                'location' => 'Simpang Tiga Jalan Trans Sulawesi Topoyo',
                'submitted_at' => $now->copy()->subMinutes(12),
            ],
            [
                'opd_code' => 'dinas_perikanan',
                'operator_username' => 'operator_perikanan',
                'division_code' => 'perikanan_budidaya',
                'division_instruction' => 'Disposisi ke Bidang Perikanan Budidaya untuk pengambilan sampel kualitas air kolam.',
                'category_code' => 'PERIKANAN',
                'type' => 'COMPLAINT',
                'urgency' => 'NORMAL',
                'channel' => 'PORTAL',
                'status' => 'IN_PROGRESS',
                'title' => 'Kematian Mendadak Ikan Bandeng di Tambak Kelompok Pembudidaya',
                'description' => 'Pembudidaya di pesisir mengalami kematian ikan mendadak setelah perubahan cuaca ekstrem, mohon pemeriksaan air tambak.',
                'location' => 'Area Tambak Dusun Tabolang',
                'submitted_at' => $now->copy()->subDays(2),
                'first_response_at' => $now->copy()->subDay(),
                'follow_up_summary' => 'Penyuluh & Bidang Perikanan Budidaya sedang melakukan uji pH dan salinitas air tambak.',
            ],
            [
                'opd_code' => 'dinas_dukcapil',
                'operator_username' => 'operator_dukcapil',
                'division_code' => null,
                'category_code' => 'KEPENDUDUKAN_CAPIL',
                'type' => 'COMPLAINT',
                'urgency' => 'NORMAL',
                'channel' => 'PORTAL',
                'status' => 'ASSIGNED',
                'title' => 'Perbaikan Salah Ketik Nama pada Akta Kelahiran dan Sinkronisasi KK',
                'description' => 'Warga membutuhkan layanan koreksi elemen data akta kelahiran anak agar sinkron dengan data Kartu Keluarga.',
                'location' => 'Dusun Topoyo RT 002 / RW 001',
                'submitted_at' => $now->copy()->subHours(2),
            ],
            [
                'opd_code' => 'dinas_kominfopers',
                'operator_username' => 'operator_kominfo',
                'division_code' => 'egov_telekomunikasi',
                'division_instruction' => 'Disposisi ke Bidang E-Government & Telekomunikasi untuk pengecekan gangguan jaringan internet kantor desa.',
                'category_code' => 'KOMINFO_JARINGAN',
                'type' => 'COMPLAINT',
                'urgency' => 'NORMAL',
                'channel' => 'PORTAL',
                'status' => 'IN_PROGRESS',
                'title' => 'Gangguan Jaringan Akses Internet Pelayanan Publik Desa Topoyo',
                'description' => 'Koneksi internet layanan administrasi kependudukan dan persuratan sering terputus sejak dua hari terakhir.',
                'location' => 'Kantor Desa Topoyo',
                'submitted_at' => $now->copy()->subDays(2)->subHours(3),
                'first_response_at' => $now->copy()->subDay()->subHours(4),
                'follow_up_summary' => 'Tim teknis Bidang E-Government Diskominfopers sedang memeriksa perangkat router akses desa.',
            ],
            [
                'opd_code' => 'dinas_p3ap2kb',
                'operator_username' => 'operator_p3ap2kb',
                'division_code' => 'ppa',
                'division_instruction' => 'Disposisi ke Bidang Pemberdayaan Perempuan & Perlindungan Anak untuk pendampingan psikososial segera.',
                'category_code' => 'PERLINDUNGAN_ANAK_KB',
                'type' => 'COMPLAINT',
                'urgency' => 'NORMAL',
                'channel' => 'COUNTER',
                'status' => 'IN_PROGRESS',
                'title' => 'Permohonan Pendampingan Kasus Perlindungan Anak Putus Sekolah',
                'description' => 'Tim desa membutuhkan pendampingan konseling keluarga untuk memastikan pemenuhan hak pendidikan anak.',
                'location' => 'Dusun Tabolang, Desa Topoyo',
                'submitted_at' => $now->copy()->subDays(3),
                'first_response_at' => $now->copy()->subDays(2),
                'follow_up_summary' => 'Konselor Bidang PPA P3AP2KB telah berkoordinasi dengan perangkat desa menjadwalkan kunjungan keluarga.',
            ],
            [
                'opd_code' => 'dinas_perpustakaan_kearsipan',
                'operator_username' => 'operator_perpustakaan',
                'division_code' => null,
                'category_code' => 'PERPUSTAKAAN_KEARSIPAN',
                'type' => 'SUGGESTION',
                'urgency' => 'NORMAL',
                'channel' => 'PORTAL',
                'status' => 'ASSIGNED',
                'title' => 'Usulan Penambahan Koleksi Buku dan Layanan Perpustakaan Keliling Desa',
                'description' => 'Pengelola taman baca desa berharap jadwal mobil perpustakaan keliling dapat hadir dua minggu sekali di Topoyo.',
                'location' => 'Taman Baca Masyarakat Desa Topoyo',
                'submitted_at' => $now->copy()->subHours(8),
            ],
            [
                'opd_code' => 'dinas_transnaker',
                'operator_username' => 'operator_transnaker',
                'division_code' => 'tenaga_kerja',
                'division_instruction' => 'Disposisi ke Bidang Penempatan Tenaga Kerja & Pelatihan Vokasi untuk tindak lanjut usulan pelatihan.',
                'category_code' => 'KETENAGAKERJAAN',
                'type' => 'ASPIRATION',
                'urgency' => 'NORMAL',
                'channel' => 'LETTER',
                'status' => 'RESOLVED',
                'title' => 'Permohonan Pelatihan Vokasi Bengkel Motor bagi Pemuda Desa Topoyo',
                'description' => 'Pemuda lulusan SMK di desa mengajukan program pelatihan keterampilan kerja dan sertifikasi.',
                'location' => 'Aula Pemuda Desa Topoyo',
                'submitted_at' => $now->copy()->subDays(18),
                'first_response_at' => $now->copy()->subDays(15),
                'resolved_at' => $now->copy()->subDays(11),
                'follow_up_summary' => 'Bidang Tenaga Kerja telah memverifikasi daftar 15 calon peserta pelatihan vokasi.',
                'resolution_summary' => 'Daftar peserta pelatihan vokasi pemuda Desa Topoyo telah terdaftar untuk gelombang pelatihan BLK terdekat.',
            ],
        ];
    }
}
