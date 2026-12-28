<?php

namespace Database\Seeders;

use App\Models\Hamlet;
use App\Models\Resident;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageEducationInstitution;
use App\Models\VillageEducationMember;
use Illuminate\Database\Seeder;

class VillageEducationSeeder extends Seeder
{
    public function run(): void
    {
        $village = Village::where('name', 'like', '%Tobadak%')->first() ?? Village::first();
        if (! $village) {
            return;
        }

        $actorId = User::where('scope_id', $village->id)->value('id') ?? User::value('id');
        $hamletId = Hamlet::where('village_id', $village->id)->value('id');

        $items = [
            ['FORMAL', 'PAUD / Playgroup', 'PAUD Harapan Bangsa Tobadak', '69810011', 'TERDAFTAR', 'Desa/Kelurahan', 4, 38, 2, 'BAIK', 'Dusun Tobadak Induk', -2.1471200, 119.3389000, 'Dikelola kader PAUD Desa Tobadak'],
            ['FORMAL', 'TK / RA', 'TK Negeri Pembina Tobadak', '40605121', 'TERAKREDITASI_B', 'Pemerintah', 6, 62, 3, 'BAIK', 'Jl. Poros Tobadak Km. 1', -2.1474500, 119.3394200, 'Memiliki area bermain anak'],
            ['FORMAL', 'SD / MI', 'SD Negeri 01 Tobadak', '40602011', 'TERAKREDITASI_A', 'Pemerintah', 16, 285, 12, 'BAIK', 'Jl. Pendidikan No. 4, Tobadak', -2.1479100, 119.3401500, 'Dilengkapi perpustakaan dan UKS'],
            ['FORMAL', 'SD / MI', 'SD Negeri 02 Salubiro Tobadak', '40602012', 'TERAKREDITASI_B', 'Pemerintah', 12, 198, 8, 'BAIK', 'Dusun Salubiro, Tobadak', -2.1493000, 119.3422000, 'Akses jalan rabat beton'],
            ['FORMAL', 'SMP / MTs', 'SMP Negeri 1 Tobadak', '40603021', 'TERAKREDITASI_A', 'Pemerintah', 22, 340, 12, 'BAIK', 'Jl. Poros Tobadak Km. 3', -2.1486200, 119.3411800, 'Memiliki laboratorium IPA dan komputer'],
            ['KEAGAMAAN', 'Pondok Pesantren', 'Pondok Pesantren & TPA Al-Ikhlas Tobadak', '510076060004', 'TERDAFTAR', 'Yayasan', 8, 94, 5, 'BAIK', 'Dusun Tobadak Timur', -2.1468500, 119.3431000, 'Pendidikan diniyah dan tahfiz anak'],
            ['NON_FORMAL', 'Kursus / Pelatihan', 'LKP Mandiri Digital & Menjahit Tobadak', 'KRS-TBD-01', 'TERDAFTAR', 'Swasta', 3, 28, 2, 'BAIK', 'Pusat Niaga Tobadak', -2.1477200, 119.3396500, 'Pelatihan komputer perkantoran dan tata busana'],
        ];

        foreach ($items as [$cat, $level, $name, $npsn, $accred, $owner, $teachers, $students, $rooms, $cond, $addr, $lat, $lng, $notes]) {
            VillageEducationInstitution::updateOrCreate(
                [
                    'village_id' => $village->id,
                    'name' => $name,
                ],
                [
                    'category' => $cat,
                    'level' => $level,
                    'npsn_or_code' => $npsn,
                    'accreditation_status' => $accred,
                    'ownership' => $owner,
                    'teacher_count' => 0,
                    'student_count' => 0,
                    'classroom_count' => $rooms,
                    'condition_status' => $cond,
                    'hamlet_id' => $hamletId,
                    'address' => $addr,
                    'latitude' => $lat,
                    'longitude' => $lng,
                    'is_active' => true,
                    'notes' => $notes,
                    'created_by' => $actorId,
                    'updated_by' => $actorId,
                ]
            );
        }

        $sdn1 = VillageEducationInstitution::where('village_id', $village->id)
            ->where('name', 'SD Negeri 01 Tobadak')
            ->first();

        if ($sdn1) {
            $residents = Resident::where('village_id', $village->id)->where('life_status', 'ALIVE')->limit(4)->get();

            if ($residents->get(0)) {
                VillageEducationMember::firstOrCreate(
                    ['institution_id' => $sdn1->id, 'member_type' => 'TEACHER', 'resident_id' => $residents->get(0)->id],
                    [
                        'source_type' => 'RESIDENT',
                        'role_or_class' => 'Kepala Sekolah',
                        'nip_or_nisn' => '197805122006041008',
                        'employment_or_status' => 'ASN / PNS',
                        'is_active' => true,
                        'created_by' => $actorId,
                        'updated_by' => $actorId,
                    ]
                );
            }

            if ($residents->get(1)) {
                VillageEducationMember::firstOrCreate(
                    ['institution_id' => $sdn1->id, 'member_type' => 'TEACHER', 'resident_id' => $residents->get(1)->id],
                    [
                        'source_type' => 'RESIDENT',
                        'role_or_class' => 'Guru Kelas IV',
                        'nip_or_nisn' => '198608172019032004',
                        'employment_or_status' => 'PPPK',
                        'is_active' => true,
                        'created_by' => $actorId,
                        'updated_by' => $actorId,
                    ]
                );
            }

            VillageEducationMember::firstOrCreate(
                ['institution_id' => $sdn1->id, 'member_type' => 'TEACHER', 'manual_name' => 'Rahmawati, S.Pd'],
                [
                    'source_type' => 'MANUAL',
                    'manual_nik' => '7602015403920002',
                    'manual_gender' => 'FEMALE',
                    'manual_reason' => 'Domisili Kabupaten Mamuju (luar Mamuju Tengah)',
                    'role_or_class' => 'Guru Bahasa Inggris',
                    'employment_or_status' => 'Honorer',
                    'is_active' => true,
                    'created_by' => $actorId,
                    'updated_by' => $actorId,
                ]
            );

            foreach ([$residents->get(2), $residents->get(3)] as $idx => $studentRes) {
                if ($studentRes) {
                    VillageEducationMember::firstOrCreate(
                        ['institution_id' => $sdn1->id, 'member_type' => 'STUDENT', 'resident_id' => $studentRes->id],
                        [
                            'source_type' => 'RESIDENT',
                            'role_or_class' => 'Kelas '.($idx + 5).' A',
                            'nip_or_nisn' => '012345678'.($idx + 1),
                            'employment_or_status' => 'Aktif',
                            'is_active' => true,
                            'created_by' => $actorId,
                            'updated_by' => $actorId,
                        ]
                    );
                }
            }

            $sdn1->update([
                'teacher_count' => $sdn1->teachers()->count(),
                'student_count' => $sdn1->students()->count(),
            ]);
        }
    }
}
