<?php

namespace Database\Seeders;

use App\Actions\ManageStuntingFollowUp;
use App\Actions\ManageStuntingTargets;
use App\Actions\RecordResidentHealthMeasurement;
use App\Actions\RecordStuntingService;
use App\Models\FamilyCard;
use App\Models\FamilyCardLocation;
use App\Models\Resident;
use App\Models\ResidentHealthMeasurement;
use App\Models\Role;
use App\Models\StuntingEducationMaterial;
use App\Models\StuntingEnrollment;
use App\Models\StuntingIntervention;
use App\Models\StuntingRecord;
use App\Models\StuntingStaffAssignment;
use App\Models\StuntingSubject;
use App\Models\StuntingVisit;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageOrganization;
use App\Support\ChildGrowthCalculator;
use App\Support\LocalTime;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class StuntingDemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            StuntingPermissionSeeder::class,
            HealthOperatorRoleSeeder::class,
        ]);

        $villages = [
            [
                'name' => 'Topoyo',
                'slug' => 'topoyo',
                'posyandus' => [
                    'Posyandu Melati Dusun Topoyo',
                    'Posyandu Anggrek Dusun Bambamanurung',
                ],
            ],
            [
                'name' => 'Tobadak',
                'slug' => 'tobadak',
                'posyandus' => [
                    'Posyandu Melati Tobadak Induk',
                    'Posyandu Cempaka Tobadak Timur',
                ],
            ],
        ];

        foreach ($villages as $spec) {
            $village = Village::query()->where('name', $spec['name'])->first();
            if (! $village) {
                continue;
            }
            $this->seedVillage($village, $spec['slug'], $spec['posyandus']);
        }
    }

    /**
     * @param  array<int, string>  $posyanduNames
     */
    private function seedVillage(Village $village, string $slug, array $posyanduNames): void
    {
        $today = LocalTime::now();
        $thisMonthStart = $today->startOfMonth();
        $lastMonthDate = $thisMonthStart->subDays(15)->toDateString();
        $thisMonthDate = $today->subDays(min(2, max(0, $today->day - 1)))->toDateString();
        $enrollStart = $today->subMonths(4)->startOfMonth()->toDateString();

        // 1. Posyandu (VillageOrganization type POSYANDU)
        $posyandus = [];
        foreach ($posyanduNames as $idx => $pName) {
            $posyandus[] = VillageOrganization::query()->firstOrCreate(
                ['village_id' => $village->id, 'type' => 'POSYANDU', 'name' => $pName],
                [
                    'legal_basis_number' => sprintf('SK-POS-%s-%02d/2026', strtoupper($slug), $idx + 1),
                    'established_at' => '2022-01-15',
                    'is_active' => true,
                    'notes' => 'Pos Pelayanan Terpadu aktif Desa '.$village->name,
                ],
            );
        }

        // 2. Staff accounts (Bidan, Kader Posyandu, Petugas Gizi) + active assignments
        $kader = $this->ensureStaffUser($village, "kader_{$slug}", "Kader Posyandu {$village->name}", 'kader_posyandu');
        $bidan = $this->ensureStaffUser($village, "bidan_{$slug}", "Bidan Desa {$village->name}", 'bidan');
        $gizi = $this->ensureStaffUser($village, "gizi_{$slug}", "Petugas Gizi {$village->name}", 'petugas_gizi');

        $kades = User::query()
            ->where('scope_type', 'village')
            ->where('scope_id', $village->id)
            ->whereHas('roles', fn ($q) => $q->where('code', 'kepala_desa'))
            ->first()
            ?? User::query()->where('username', 'kepala_desa')->first();
        if ($kades) {
            $kades->useActiveRole('kepala_desa');
        }

        $operatorPuskesmas = User::query()
            ->where('username', "operator_puskesmas_{$slug}")
            ->first();
        if ($operatorPuskesmas) {
            $operatorPuskesmas->useActiveRole('operator_puskesmas');
        }

        // 3. Posyandu Sessions (last month + this month)
        $targetsAction = app(ManageStuntingTargets::class);
        $recordAction = app(RecordStuntingService::class);
        $followUpAction = app(ManageStuntingFollowUp::class);

        $sessionLastMonth0 = $targetsAction->session($kader, [
            'posyandu_id' => $posyandus[0]->id,
            'service_date' => $lastMonthDate,
        ]);
        $sessionLastMonth1 = $targetsAction->session($kader, [
            'posyandu_id' => $posyandus[1]->id,
            'service_date' => $lastMonthDate,
        ]);
        $sessionThisMonth0 = $targetsAction->session($kader, [
            'posyandu_id' => $posyandus[0]->id,
            'service_date' => $thisMonthDate,
        ]);
        $sessionThisMonth1 = $targetsAction->session($kader, [
            'posyandu_id' => $posyandus[1]->id,
            'service_date' => $thisMonthDate,
        ]);

        // 4. Collect / ensure 5 Balita + 2 Ibu Hamil linked to real FamilyCards (prefer located cards)
        $locatedCardIds = FamilyCardLocation::query()
            ->where('village_id', $village->id)
            ->where('is_current', true)
            ->pluck('family_card_id')
            ->all();

        $cards = FamilyCard::query()
            ->where('village_id', $village->id)
            ->when($locatedCardIds !== [], fn ($q) => $q->orderByRaw('CASE WHEN id IN ('.implode(',', array_map('intval', $locatedCardIds)).') THEN 0 ELSE 1 END'))
            ->limit(10)
            ->get();

        if ($cards->isEmpty()) {
            return;
        }

        $toddlers = $this->ensureDemoToddlers($village, $slug, $cards, $today);
        $pregnantWomen = $this->ensureDemoPregnantWomen($village, $slug, $cards, $today);

        // 5. Enroll Balita & record realistic WHO measurements + risks + interventions + visits
        // Profiles:
        // [0] SEVERELY_STUNTED (age ~24m, male/female, 2 measurements -> growth chart + PMT intervention + home visit + family risk)
        // [1] STUNTED (age ~18m, 2 measurements -> growth chart + Sanitation intervention + counseling visit)
        // [2] NORMAL (age ~30m, 1 validated measurement)
        // [3] SUBMITTED (pending validation in Validasi Data tab!)
        // [4] UNMEASURED (enrolled, no measurement this month -> shows in "Belum diukur" filter!)
        $childEnrollments = [];
        foreach ($toddlers as $idx => $child) {
            $posyandu = $posyandus[$idx % count($posyandus)];
            $this->ensureLocationConsent($child->family_card_id, $village->id);

            $enrollment = $this->findOrRegisterEnrollment($targetsAction, $kader, [
                'kind' => 'CHILD',
                'resident_id' => $child->id,
                'posyandu_id' => $posyandu->id,
                'starts_at' => $enrollStart,
                'notes' => 'Terdaftar rutin Posyandu '.$posyandu->name,
            ]);
            $childEnrollments[$idx] = $enrollment;

            if ($idx === 4) {
                // Deliberately unmeasured in Stunting records ("Belum diukur" cohort),
                // but seed a general BB/TB measurement so "Tautkan pengukuran umum lama" can be tested immediately!
                $ageMonths4 = max(6, (int) $child->birth_date->diffInMonths($today));
                $method4 = $ageMonths4 < 24 ? 'LENGTH' : 'HEIGHT';
                [$wGen, $hGen] = $this->metricsForTargetZ($child->birth_date->toDateString(), $thisMonthDate, $child->gender, $method4, -0.3, -0.2);
                $this->seedGeneralMeasurement($kader, $child, $thisMonthDate, $wGen, $hGen, 'Pengukuran BB/TB umum di Pustu/Posbindu, siap ditautkan ke Stunting.');
                continue;
            }

            $ageMonths = max(6, (int) $child->birth_date->diffInMonths($today));
            $method = $ageMonths < 24 ? 'LENGTH' : 'HEIGHT';
            $lastSessionId = $enrollment->posyandu_id === $posyandus[0]->id ? $sessionLastMonth0->id : $sessionLastMonth1->id;
            $currSessionId = $enrollment->posyandu_id === $posyandus[0]->id ? $sessionThisMonth0->id : $sessionThisMonth1->id;

            if ($idx === 0) {
                // Severely stunted (~ -3.3 SD) with slight improvement from last month
                [$wPrev, $hPrev] = $this->metricsForTargetZ($child->birth_date->toDateString(), $lastMonthDate, $child->gender, $method, -3.4, -2.5);
                [$wCurr, $hCurr] = $this->metricsForTargetZ($child->birth_date->toDateString(), $thisMonthDate, $child->gender, $method, -3.15, -2.2);
                $this->seedMeasurement($recordAction, $kader, $bidan, $enrollment, $lastMonthDate, $lastSessionId, $wPrev, $hPrev, $method, true, 'Pemantauan awal: perlu PMT pemulihan.');
                $mCurr = $this->seedMeasurement($recordAction, $kader, $bidan, $enrollment, $thisMonthDate, $currSessionId, $wCurr, $hCurr, $method, true, 'Mulai ada kenaikan berat badan pasca edukasi gizi.');
                $this->seedRisk($recordAction, $kader, $bidan, $enrollment, $thisMonthDate, $mCurr?->id, true);
                $this->seedIntervention($followUpAction, $bidan, $kades, $enrollment, $kader, 'SPECIFIC', 'PMT', $thisMonthDate, $today->addDays(45)->toDateString(), 'Pemberian Makanan Tambahan (PMT) pangan lokal tinggi protein hewani selama 60 hari.', 'Dana Desa Stunting 2026', true);
                $this->seedVisit($followUpAction, $kader, $enrollment, $kader, 'HOME_VISIT', $today->addDays(4)->setTime(9, 30), 'Kunjungan rumah pemantauan konsumsi PMT dan pola asuh.');
            } elseif ($idx === 1) {
                // Stunted (~ -2.4 SD) with 2 measurements
                [$wPrev, $hPrev] = $this->metricsForTargetZ($child->birth_date->toDateString(), $lastMonthDate, $child->gender, $method, -2.55, -1.7);
                [$wCurr, $hCurr] = $this->metricsForTargetZ($child->birth_date->toDateString(), $thisMonthDate, $child->gender, $method, -2.3, -1.5);
                $this->seedMeasurement($recordAction, $kader, $bidan, $enrollment, $lastMonthDate, $lastSessionId, $wPrev, $hPrev, $method, true, 'Tinggi badan di bawah -2 SD, direkomendasikan konseling MP-ASI.');
                $mCurr = $this->seedMeasurement($recordAction, $kader, $bidan, $enrollment, $thisMonthDate, $currSessionId, $wCurr, $hCurr, $method, true, 'Pertumbuhan membaik, lanjutkan pemantauan bulanan.');
                $this->seedRisk($recordAction, $kader, $bidan, $enrollment, $thisMonthDate, $mCurr?->id, true);
                $this->seedIntervention($followUpAction, $bidan, $kades, $enrollment, $gizi, 'SENSITIVE', 'SANITATION', $thisMonthDate, $today->addDays(60)->toDateString(), 'Pendampingan perbaikan akses sanitasi dan air bersih rumah tangga bersama TPPS Desa.', 'Konvergensi Sanitasi Desa', false);
                $this->seedVisit($followUpAction, $kader, $enrollment, $bidan, 'COUNSELING', $today->addDays(6)->setTime(10, 0), 'Konseling MP-ASI kaya protein hewani bersama Bidan Desa.');
            } elseif ($idx === 2) {
                // Normal growth (~ 0.1 SD) + also seed a general BB/TB measurement from 10 days ago
                [$wCurr, $hCurr] = $this->metricsForTargetZ($child->birth_date->toDateString(), $thisMonthDate, $child->gender, $method, 0.1, 0.0);
                $mCurr = $this->seedMeasurement($recordAction, $kader, $bidan, $enrollment, $thisMonthDate, $currSessionId, $wCurr, $hCurr, $method, true, 'Pertumbuhan sesuai kurva normal WHO.');
                $this->seedRisk($recordAction, $kader, $bidan, $enrollment, $thisMonthDate, $mCurr?->id, false);
                $this->seedGeneralMeasurement($kader, $child, $today->subDays(10)->toDateString(), $wCurr, $hCurr, 'Catatan pemeriksaan BB/TB umum sebelumnya.');
            } elseif ($idx === 3) {
                // Submitted & waiting validation in Validasi Data tab
                [$wCurr, $hCurr] = $this->metricsForTargetZ($child->birth_date->toDateString(), $thisMonthDate, $child->gender, $method, -0.5, -0.4);
                $this->seedMeasurement($recordAction, $kader, $bidan, $enrollment, $thisMonthDate, $currSessionId, $wCurr, $hCurr, $method, false, 'Menunggu validasi Bidan / Petugas Gizi / Operator Puskesmas.');
            }
        }

        // 6. Enroll Ibu Hamil & record ANC + Iron intervention
        foreach ($pregnantWomen as $idx => $mother) {
            $posyandu = $posyandus[$idx % count($posyandus)];
            $this->ensureLocationConsent($mother->family_card_id, $village->id);

            $enrollment = $this->findOrRegisterEnrollment($targetsAction, $kader, [
                'kind' => 'PREGNANCY',
                'resident_id' => $mother->id,
                'posyandu_id' => $posyandu->id,
                'starts_at' => $enrollStart,
                'expected_delivery_at' => $today->addMonths(4 + $idx)->toDateString(),
                'notes' => 'Pemantauan kehamilan rutin K1–K6 di '.$posyandu->name,
            ]);

            if (! $enrollment->records()->where('kind', 'ANC')->exists()) {
                $ancRecord = $recordAction->handle($bidan, $enrollment->uid, [
                    'kind' => 'ANC',
                    'recorded_at' => $thisMonthDate,
                    'payload' => [
                        'gestational_weeks' => $idx === 0 ? 22 : 16,
                        'weight_kg' => $idx === 0 ? 54.5 : 51.0,
                        'muac_cm' => $idx === 0 ? 24.5 : 22.8,
                        'systolic' => 115,
                        'diastolic' => 75,
                        'hemoglobin' => $idx === 0 ? 11.8 : 10.4,
                        'risk' => $idx === 0 ? 'LOW' : 'HIGH',
                        'clinical_basis' => $idx === 0
                            ? 'Kondisi kehamilan stabil, Hb normal, lanjutkan konsumsi TTD rutin.'
                            : 'LILA < 23,5 cm dan Hb 10,4 g/dL (anemia ringan), perlu PMT Ibu Hamil dan pemantauan ketat.',
                        'notes' => 'Pemeriksaan ANC rutin di Posyandu/Puskesmas.',
                    ],
                ], (string) Str::uuid());

                $recordAction->transition($bidan, $ancRecord->uid, 'SUBMIT');
                if ($operatorPuskesmas) {
                    $recordAction->transition($operatorPuskesmas, $ancRecord->uid, 'VALIDATE');
                }
            }

            if ($idx === 1) {
                $this->seedIntervention($followUpAction, $bidan, $kades, $enrollment, $bidan, 'SPECIFIC', 'IRON', $thisMonthDate, $today->addDays(30)->toDateString(), 'Pemberian Tablet Tambah Darah (TTD) harian dan PMT Ibu Hamil KEK.', 'Program Gizi Puskesmas '.$village->name, true);
            }
        }

        // 7. Educational materials (2 published + 1 draft)
        $materials = [
            [
                'title' => 'Panduan 1000 Hari Pertama Kehidupan (HPK) Desa '.$village->name,
                'category' => 'NUTRITION',
                'source_url' => 'https://ayosehat.kemkes.go.id/',
                'content' => "1000 Hari Pertama Kehidupan dimulai sejak masa kehamilan (270 hari) hingga anak berusia 2 tahun (730 hari).\n\nLangkah kunci pencegahan stunting:\n1. Ibu hamil rutin periksa ANC minimal 6 kali dan minum Tablet Tambah Darah (TTD).\n2. Inisiasi Menyusu Dini (IMD) dan ASI Eksklusif 0–6 bulan.\n3. MP-ASI bergizi seimbang kaya protein hewani (ikan, telur, ayam, hati) mulai usia 6 bulan.\n4. Pemantauan berat dan tinggi badan balita rutin setiap bulan di Posyandu.",
                'publish' => true,
            ],
            [
                'title' => 'Resep MP-ASI Pangan Lokal Kaya Protein Hewani',
                'category' => 'PARENTING',
                'source_url' => 'https://www.who.int/',
                'content' => "Memanfaatkan bahan pangan lokal Sulawesi Barat seperti ikan tongkol/cakalang, telur kampung, bayam, dan labu kuning dapat memenuhi kebutuhan protein hewani dan zat besi balita dengan biaya terjangkau.\n\nPastikan tekstur MP-ASI disesuaikan dengan usia anak (lumat untuk 6–8 bulan, cincang halus untuk 9–11 bulan, makanan keluarga untuk 12 bulan ke atas).",
                'publish' => true,
            ],
            [
                'title' => 'Pencegahan Anemia dan KEK pada Ibu Hamil',
                'category' => 'PREGNANCY',
                'source_url' => 'https://ayosehat.kemkes.go.id/',
                'content' => "Anemia dan Kurang Energi Kronis (KEK) pada ibu hamil meningkatkan risiko bayi lahir dengan berat badan rendah (BBLR).\n\nKonsumsi minimal 90 Tablet Tambah Darah selama kehamilan, perbanyak konsumsi makanan sumber zat besi dan vitamin C, serta ukur LILA secara berkala di Posyandu.",
                'publish' => false,
            ],
        ];

        foreach ($materials as $mat) {
            $existing = StuntingEducationMaterial::query()
                ->where('village_id', $village->id)
                ->where('title', $mat['title'])
                ->first();
            if (! $existing) {
                $m = $followUpAction->education($kader, [
                    'village_id' => $village->id,
                    'title' => $mat['title'],
                    'category' => $mat['category'],
                    'content' => $mat['content'],
                    'source_url' => $mat['source_url'],
                ]);
                if ($mat['publish']) {
                    $followUpAction->publish($bidan, $m->uid);
                }
            }
        }
    }

    private function ensureStaffUser(Village $village, string $username, string $name, string $roleCode): User
    {
        $role = Role::query()->where('code', $roleCode)->firstOrFail();
        $user = User::query()->firstOrCreate(
            ['username' => $username],
            [
                'name' => $name,
                'email' => "{$username}@smartvillage.local",
                'password' => Hash::make('Password123!'),
                'scope_type' => 'village',
                'scope_id' => $village->id,
                'is_active' => true,
                'must_change_password' => false,
            ],
        );

        $user->roles()->syncWithoutDetaching([$role->id]);

        StuntingStaffAssignment::query()->firstOrCreate(
            [
                'user_id' => $user->id,
                'village_id' => $village->id,
                'role_code' => $roleCode,
                'posyandu_id' => null,
            ],
            [
                'starts_at' => LocalTime::now()->subMonths(6)->toDateString(),
                'ends_at' => null,
                'reference' => 'SK-STUNTING-'.strtoupper(Str::slug($village->name)).'-2026',
                'created_by' => $user->id,
            ],
        );

        return $user->useActiveRole($roleCode);
    }

    /**
     * @param  \Illuminate\Support\Collection<int, FamilyCard>  $cards
     * @return array<int, Resident>
     */
    private function ensureDemoToddlers(Village $village, string $slug, $cards, CarbonImmutable $today): array
    {
        $existing = Resident::query()
            ->where('village_id', $village->id)
            ->where('life_status', 'ALIVE')
            ->whereNotNull('family_card_id')
            ->whereDate('birth_date', '>', $today->subMonths(52)->toDateString())
            ->whereDate('birth_date', '<=', $today->subMonths(7)->toDateString())
            ->orderByDesc('birth_date')
            ->limit(5)
            ->get()
            ->values();

        $templates = [
            ['Muhammad Al-Fatih', 'MALE', 24],
            ['Aisyah Zahra', 'FEMALE', 18],
            ['Rafka Ramadhan', 'MALE', 30],
            ['Nadia Putri', 'FEMALE', 14],
            ['Arfan Malik', 'MALE', 36],
        ];

        $result = $existing->all();
        $slugCode = $slug === 'topoyo' ? '760604' : '760601';

        foreach ($templates as $idx => [$baseName, $gender, $monthsOld]) {
            if (count($result) >= 5) {
                break;
            }
            $fullName = $baseName.' '.ucfirst($slug);
            $nik = $slugCode.sprintf('150%d2400%02d', $idx + 1, $idx + 51);
            $card = $cards[$idx % $cards->count()];

            $child = Resident::query()->firstOrCreate(
                ['nik' => $nik],
                [
                    'full_name' => $fullName,
                    'gender' => $gender,
                    'birth_place' => 'Mamuju Tengah',
                    'birth_date' => $today->subMonths($monthsOld)->toDateString(),
                    'religion' => 'ISLAM',
                    'marital_status' => 'SINGLE',
                    'family_relationship' => 'CHILD',
                    'family_card_number' => $card->number,
                    'family_card_id' => $card->id,
                    'village_id' => $village->id,
                    'hamlet_id' => $card->hamlet_id,
                    'current_address' => $card->address ?? ('Desa '.$village->name),
                    'life_status' => 'ALIVE',
                    'verification_status' => 'VERIFIED',
                ],
            );

            $alreadyIncluded = collect($result)->contains(fn (Resident $r) => $r->id === $child->id);
            if (! $alreadyIncluded) {
                $result[] = $child;
            }
        }

        return array_slice($result, 0, 5);
    }

    /**
     * @param  \Illuminate\Support\Collection<int, FamilyCard>  $cards
     * @return array<int, Resident>
     */
    private function ensureDemoPregnantWomen(Village $village, string $slug, $cards, CarbonImmutable $today): array
    {
        $existing = Resident::query()
            ->where('village_id', $village->id)
            ->where('life_status', 'ALIVE')
            ->where('gender', 'FEMALE')
            ->whereNotNull('family_card_id')
            ->whereBetween('birth_date', [$today->subYears(35)->toDateString(), $today->subYears(20)->toDateString()])
            ->limit(2)
            ->get()
            ->values();

        $result = $existing->all();
        $slugCode = $slug === 'topoyo' ? '760604' : '760601';
        $templates = [
            ['Siti Nurhaliza', 26],
            ['Rahmawati Indah', 29],
        ];

        foreach ($templates as $idx => [$baseName, $yearsOld]) {
            if (count($result) >= 2) {
                break;
            }
            $nik = $slugCode.sprintf('520%d9800%02d', $idx + 1, $idx + 71);
            $card = $cards[($idx + 2) % $cards->count()];

            $woman = Resident::query()->firstOrCreate(
                ['nik' => $nik],
                [
                    'full_name' => $baseName.' '.ucfirst($slug),
                    'gender' => 'FEMALE',
                    'birth_place' => 'Mamuju Tengah',
                    'birth_date' => $today->subYears($yearsOld)->toDateString(),
                    'religion' => 'ISLAM',
                    'marital_status' => 'MARRIED',
                    'family_relationship' => 'SPOUSE',
                    'family_card_number' => $card->number,
                    'family_card_id' => $card->id,
                    'village_id' => $village->id,
                    'hamlet_id' => $card->hamlet_id,
                    'current_address' => $card->address ?? ('Desa '.$village->name),
                    'life_status' => 'ALIVE',
                    'verification_status' => 'VERIFIED',
                ],
            );

            $alreadyIncluded = collect($result)->contains(fn (Resident $r) => $r->id === $woman->id);
            if (! $alreadyIncluded) {
                $result[] = $woman;
            }
        }

        return array_slice($result, 0, 2);
    }

    private function ensureLocationConsent(?int $familyCardId, int $villageId): void
    {
        if (! $familyCardId) {
            return;
        }
        FamilyCardLocation::query()
            ->where('family_card_id', $familyCardId)
            ->where('village_id', $villageId)
            ->where('is_current', true)
            ->whereNull('privacy_consent_reference')
            ->update(['privacy_consent_reference' => 'PERSETUJUAN-KK-STUNTING-2026']);
    }

    private function findOrRegisterEnrollment(ManageStuntingTargets $action, User $actor, array $data): StuntingEnrollment
    {
        $subject = StuntingSubject::query()->where('resident_id', $data['resident_id'])->first();
        if ($subject) {
            $active = $subject->enrollments()->whereNull('ends_at')->first();
            if ($active) {
                return $active;
            }
        }

        return $action->register($actor, $data);
    }

    /**
     * Binary search realistic (weight_kg, height_cm) using WHO ChildGrowthCalculator so Z-scores are clinically valid and unflagged.
     *
     * @return array{0: float, 1: float}
     */
    private function metricsForTargetZ(string $birthDate, string $measuredAt, string $gender, string $method, float $targetHfa, float $targetWfa): array
    {
        $calc = app(ChildGrowthCalculator::class);

        // Find height_cm whose hfa z-score matches targetHfa
        $lo = 45.0;
        $hi = 125.0;
        for ($i = 0; $i < 20; $i++) {
            $mid = ($lo + $hi) / 2;
            $res = $calc->assess($birthDate, $measuredAt, $gender, ['weight_kg' => 10.0, 'height_cm' => $mid, 'method' => $method, 'oedema' => false]);
            $z = $res['z_scores']['hfa'] ?? 0.0;
            if ($z < $targetHfa) {
                $lo = $mid;
            } else {
                $hi = $mid;
            }
        }
        $heightCm = round(($lo + $hi) / 2, 1);

        // Find weight_kg whose wfa z-score matches targetWfa
        $loW = 3.0;
        $hiW = 28.0;
        for ($i = 0; $i < 20; $i++) {
            $mid = ($loW + $hiW) / 2;
            $res = $calc->assess($birthDate, $measuredAt, $gender, ['weight_kg' => $mid, 'height_cm' => $heightCm, 'method' => $method, 'oedema' => false]);
            $z = $res['z_scores']['wfa'] ?? 0.0;
            if ($z < $targetWfa) {
                $loW = $mid;
            } else {
                $hiW = $mid;
            }
        }
        $weightKg = round(($loW + $hiW) / 2, 1);

        return [$weightKg, $heightCm];
    }

    private function seedGeneralMeasurement(
        User $actor,
        Resident $resident,
        string $measuredAt,
        float $weightKg,
        float $heightCm,
        string $notes,
    ): void {
        $exists = ResidentHealthMeasurement::query()
            ->where('resident_id', $resident->id)
            ->where('access_village_id', $resident->village_id)
            ->whereDate('measured_at', $measuredAt)
            ->exists();
        if ($exists) {
            return;
        }

        $operator = User::query()
            ->where('scope_type', 'village')
            ->where('scope_id', $resident->village_id)
            ->whereHas('roles', fn ($q) => $q->where('code', 'operator_desa'))
            ->first();

        $recorder = ($operator ?? $actor)->useActiveRole($operator ? 'operator_desa' : $actor->activeRoleCode());

        app(RecordResidentHealthMeasurement::class)->handle($recorder, $resident, [
            'measured_at' => $measuredAt,
            'height_cm' => $heightCm,
            'weight_kg' => $weightKg,
            'notes' => $notes,
        ], (string) Str::uuid());
    }

    private function seedMeasurement(
        RecordStuntingService $action,
        User $kader,
        User $validator,
        StuntingEnrollment $enrollment,
        string $date,
        int $sessionId,
        float $weightKg,
        float $heightCm,
        string $method,
        bool $validate,
        string $notes,
    ): ?StuntingRecord {
        $existing = $enrollment->records()
            ->where('kind', 'MEASUREMENT')
            ->whereDate('recorded_at', $date)
            ->first();
        if ($existing) {
            return $existing;
        }

        $record = $action->handle($kader, $enrollment->uid, [
            'kind' => 'MEASUREMENT',
            'recorded_at' => $date,
            'session_id' => $sessionId,
            'payload' => [
                'weight_kg' => $weightKg,
                'height_cm' => $heightCm,
                'method' => $method,
                'oedema' => '0',
                'source' => 'POSYANDU',
                'notes' => $notes,
            ],
        ], (string) Str::uuid());

        $action->transition($kader, $record->uid, 'SUBMIT');
        if ($validate) {
            $record = $action->transition($validator, $record->uid, 'VALIDATE');
        }

        return $record;
    }

    private function seedRisk(
        RecordStuntingService $action,
        User $kader,
        User $validator,
        StuntingEnrollment $enrollment,
        string $date,
        ?int $measurementId,
        bool $hasRisk,
    ): void {
        if ($enrollment->records()->where('kind', 'RISK')->exists()) {
            return;
        }

        $record = $action->handle($kader, $enrollment->uid, [
            'kind' => 'RISK',
            'recorded_at' => $date,
            'measurement_record_id' => $measurementId,
            'payload' => [
                'water_risk' => $hasRisk ? 'YES' : 'NO',
                'sanitation_risk' => $hasRisk ? 'YES' : 'NO',
                'housing_risk' => 'NO',
                'economic_risk' => $hasRisk ? 'YES' : 'NO',
                'parent_education_risk' => $hasRisk ? 'YES' : 'NO',
                'health_risk' => 'NO',
                'evidence' => $hasRisk
                    ? 'Verifikasi lapangan oleh Kader & Bidan: sumber air minum dan sanitasi rumah memerlukan pendampingan.'
                    : 'Verifikasi lapangan: akses air bersih, jamban sehat, dan pola asuh dalam kondisi baik.',
                'ddk_missing_reason' => 'Penilaian langsung dari kunjungan lapangan Posyandu.',
                'notes' => 'Penilaian risiko keluarga periode berjalan.',
            ],
        ], (string) Str::uuid());

        $action->transition($kader, $record->uid, 'SUBMIT');
        $action->transition($validator, $record->uid, 'VALIDATE');
    }

    private function seedIntervention(
        ManageStuntingFollowUp $action,
        User $planner,
        ?User $approver,
        StuntingEnrollment $enrollment,
        User $responsible,
        string $category,
        string $serviceCode,
        string $startsAt,
        string $dueAt,
        string $plan,
        string $sourceRef,
        bool $approve,
    ): void {
        $exists = StuntingIntervention::query()
            ->where('enrollment_id', $enrollment->id)
            ->where('service_code', $serviceCode)
            ->exists();
        if ($exists) {
            return;
        }

        $intervention = $action->intervention($planner, $enrollment->uid, [
            'category' => $category,
            'service_code' => $serviceCode,
            'starts_at' => $startsAt,
            'due_at' => $dueAt,
            'responsible_user_id' => $responsible->id,
            'plan' => $plan,
            'source_reference' => $sourceRef,
        ], (string) Str::uuid());

        if ($approve && $approver) {
            $action->decideIntervention($approver, $intervention->uid, 'APPROVED');
        }
    }

    private function seedVisit(
        ManageStuntingFollowUp $action,
        User $scheduler,
        StuntingEnrollment $enrollment,
        User $responsible,
        string $kind,
        CarbonImmutable $scheduledAt,
        string $notes,
    ): void {
        if (StuntingVisit::query()->where('enrollment_id', $enrollment->id)->where('kind', $kind)->exists()) {
            return;
        }

        $action->schedule($scheduler, $enrollment->uid, [
            'kind' => $kind,
            'scheduled_at' => $scheduledAt->format('Y-m-d\TH:i'),
            'responsible_user_id' => $responsible->id,
            'notes' => $notes,
        ], (string) Str::uuid());
    }
}
