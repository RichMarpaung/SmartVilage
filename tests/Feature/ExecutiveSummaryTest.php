<?php

namespace Tests\Feature;

use App\Livewire\Dashboard;
use App\Livewire\ExecutiveSummary;
use App\Models\BirthRegistration;
use App\Models\Complaint;
use App\Models\ComplaintCategory;
use App\Models\FamilyCard;
use App\Models\FinanceAccountCode;
use App\Models\FinanceFiscalYear;
use App\Models\NeighborhoodUnit;
use App\Models\Permission;
use App\Models\Resident;
use App\Models\Role;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageBudget;
use App\Models\VillageBudgetLine;
use App\Models\VillageCashAccount;
use App\Models\VillageFinanceTransaction;
use App\Models\VillageFinanceTransactionLine;
use App\Support\ExecutiveDashboardData;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ExecutiveSummaryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->travelTo(now()->setDate(2026, 9, 19)->setTime(12, 0));
    }

    public function test_dashboard_integrates_summary_and_population_matches_scope(): void
    {
        $user = $this->activate('operator_desa', 'village');
        Livewire::test(Dashboard::class)->assertSeeLivewire(ExecutiveSummary::class)
            ->call('showPage', 'population_residents')->assertDontSeeLivewire(ExecutiveSummary::class);
        $expected = Resident::where('village_id', $user->scope_id)->where('verification_status', 'VERIFIED')->where('life_status', 'ALIVE')->count();
        Livewire::test(ExecutiveSummary::class)->assertViewHas('sections', fn ($s) => $s['population']['metrics']['Penduduk aktif'] === $expected)
            ->assertSee('Saat ini');
    }

    public function test_regional_filter_rejects_outside_village_and_supports_reset(): void
    {
        $user = $this->activate('admin_kecamatan', 'district');
        $inside = Village::where('district_id', $user->scope_id)->firstOrFail();
        $outside = Village::where('district_id', '!=', $user->scope_id)->firstOrFail();
        Livewire::test(ExecutiveSummary::class)->call('selectVillage', $inside->id)->assertSet('villageId', $inside->id)
            ->call('clearVillage')->assertSet('villageId', null);
        Livewire::test(ExecutiveSummary::class)->call('selectVillage', $outside->id)->assertForbidden();
    }

    public function test_citizen_cannot_read_summary_and_permissions_hide_sections(): void
    {
        $user = $this->activate('operator_desa', 'village');
        $role = $user->roles()->where('code', 'operator_desa')->firstOrFail();
        $role->permissions()->detach();
        $this->actingAs($user->fresh());
        Livewire::test(ExecutiveSummary::class)->assertViewHas('sections', fn ($s) => $s === []);
        $citizen = User::whereHas('roles', fn ($q) => $q->where('code', 'masyarakat'))->firstOrFail();

        $this->actingAs($citizen);
        session(['smart_village_role_code' => 'masyarakat']);
        Livewire::test(ExecutiveSummary::class)->assertForbidden();

    }

    public function test_service_completion_uses_approval_and_local_month_boundary(): void
    {
        $user = $this->activate('operator_desa', 'village');
        $card = FamilyCard::where('village_id', $user->scope_id)->firstOrFail();
        $before = app(ExecutiveDashboardData::class)->data($user)['sections']['services']['metrics']['Selesai · bulan ini'];
        foreach (['2026-08-31 16:00:00', '2026-08-31 15:59:59'] as $i => $approvedAt) {
            BirthRegistration::create([
                'family_card_id' => $card->id, 'registration_number' => 'DASH-TEST-'.$i,
                'child_name' => 'Anak Uji', 'gender' => 'MALE', 'birth_date' => '2026-08-01',
                'birth_place' => 'Desa', 'reporter_name' => 'Pelapor', 'reporter_relationship' => 'FATHER', 'status' => 'APPROVED', 'approved_at' => $approvedAt,
                'reviewed_at' => '2026-09-02 00:00:00', 'submitted_by' => $user->id,
            ]);
        }
        $after = app(ExecutiveDashboardData::class)->data($user)['sections']['services']['metrics']['Selesai · bulan ini'];
        $this->assertSame($before + 1, $after);
    }

    public function test_finance_counts_posted_and_reversal_but_not_drafts_or_future_transactions(): void
    {
        $user = $this->activate('kepala_desa', 'village');
        $year = FinanceFiscalYear::create(['village_id' => $user->scope_id, 'year' => 2026, 'starts_at' => '2026-01-01', 'ends_at' => '2026-12-31', 'status' => 'OPEN', 'created_by' => $user->id]);
        $budget = VillageBudget::create(['village_id' => $user->scope_id, 'fiscal_year_id' => $year->id, 'status' => 'APPROVED', 'created_by' => $user->id]);
        $line = VillageBudgetLine::create(['village_budget_id' => $budget->id, 'finance_account_code_id' => FinanceAccountCode::where('type', 'EXPENSE')->where('is_postable', true)->value('id'), 'amount' => '1000.00']);
        $cash = VillageCashAccount::create(['village_id' => $user->scope_id, 'name' => 'Kas uji', 'type' => 'CASH', 'is_active' => true, 'created_by' => $user->id]);
        $original = null;
        foreach ([['REVERSED', '2026-09-01', 200, false], ['POSTED', '2026-09-02', 200, true], ['POSTED', '2026-09-03', 300, false], ['DRAFT', '2026-09-03', 400, false], ['POSTED', '2026-10-01', 500, false]] as $i => [$status, $date, $amount, $reverse]) {
            $tx = VillageFinanceTransaction::create(['village_id' => $user->scope_id, 'fiscal_year_id' => $year->id, 'cash_account_id' => $cash->id, 'transaction_number' => 'DASH-TX-'.$i, 'transaction_type' => 'EXPENSE', 'transaction_date' => $date, 'status' => $status, 'reversal_of_id' => $reverse ? $original : null, 'description' => 'Uji', 'created_by' => $user->id]);
            $original ??= $tx->id;
            VillageFinanceTransactionLine::create(['village_finance_transaction_id' => $tx->id, 'village_budget_line_id' => $line->id, 'amount' => $amount]);
        }
        $metrics = app(ExecutiveDashboardData::class)->data($user)['sections']['finance']['metrics'];
        $this->assertSame('Rp 1.000,00', $metrics['Anggaran belanja disetujui']);
        $this->assertSame('Rp 300,00', $metrics['Realisasi belanja']);
        $this->assertSame('30,0%', $metrics['Serapan anggaran']);
    }

    public function test_complaints_exclude_other_villages_and_finished_records(): void
    {
        $user = $this->activate('operator_desa', 'village');
        $outside = Village::where('id', '!=', $user->scope_id)->firstOrFail();
        $category = ComplaintCategory::firstOrFail();
        foreach (['SUBMITTED', 'VERIFIED', 'ASSIGNED', 'IN_PROGRESS', 'REOPENED', 'CLOSED', 'DRAFT', 'CANCELLED'] as $status) {
            foreach ([$user->scope_id, $outside->id] as $villageId) {
                Complaint::create(['village_id' => $villageId, 'complaint_category_id' => $category->id,
                    'type' => 'COMPLAINT', 'title' => 'Uji', 'description' => 'Uji ringkasan',
                    'verification_sla_hours' => 24, 'resolution_sla_hours' => 72, 'status' => $status, 'created_by' => $user->id]);
            }
        }
        $metrics = app(ExecutiveDashboardData::class)->data($user)['sections']['complaints']['metrics'];
        $this->assertSame(3, $metrics['Menunggu tindak lanjut']);
        $this->assertSame(2, $metrics['Sedang diproses']);
    }

    public function test_rt_population_cannot_expand_to_whole_village(): void
    {
        $user = $this->activate('operator_desa', 'village');
        $unit = NeighborhoodUnit::firstOrFail();
        $user->update(['scope_type' => 'neighborhood_unit', 'scope_id' => $unit->id]);
        $rtRole = Role::where('code', 'ketua_rt')->firstOrFail();
        $rtRole->permissions()->syncWithoutDetaching([Permission::where('code', 'population.view')->firstOrFail()->id]);
        $user->roles()->sync([$rtRole->id]);
        session(['smart_village_role_code' => 'ketua_rt']);
        $user = $user->fresh();
        $this->actingAs($user);
        $expected = Resident::where('neighborhood_unit_id', $unit->id)->where('verification_status', 'VERIFIED')->where('life_status', 'ALIVE')->count();
        Livewire::test(ExecutiveSummary::class)->assertViewHas('sections', fn ($s) => $s['population']['metrics']['Penduduk aktif'] === $expected && ! isset($s['services']))
            ->call('selectVillage', Village::firstOrFail()->id)->assertForbidden();
    }

    public function test_demographics_breakdown_charts_include_age_education_income_and_social_data(): void
    {
        $user = $this->activate('operator_desa', 'village');
        $outside = Village::where('id', '!=', $user->scope_id)->firstOrFail();

        Resident::create([
            'nik' => '7601010101180091',
            'family_card_number' => '7601010101000091',
            'full_name' => 'Pelajar Uji',
            'gender' => 'FEMALE',
            'birth_place' => 'Topoyo',
            'birth_date' => '2012-05-10',
            'current_address' => 'Jl. Poros Topoyo',
            'education' => 'JUNIOR_HIGH',
            'employment_status' => 'STUDENT',
            'monthly_income' => 0,
            'marital_status' => 'SINGLE',
            'religion' => 'ISLAM',
            'bpjs_status' => 'PBI',
            'has_scholarship' => true,
            'has_disability' => false,
            'village_id' => $user->scope_id,
            'verification_status' => 'VERIFIED',
            'life_status' => 'ALIVE',
        ]);

        Resident::create([
            'nik' => '7601010101900092',
            'family_card_number' => '7601010101000092',
            'full_name' => 'Pekerja Uji',
            'gender' => 'MALE',
            'birth_place' => 'Topoyo',
            'birth_date' => '1990-02-15',
            'current_address' => 'Jl. Poros Topoyo',
            'education' => 'BACHELOR',
            'employment_status' => 'EMPLOYED',
            'monthly_income' => 3500000,
            'marital_status' => 'MARRIED',
            'religion' => 'PROTESTANT',
            'bpjs_status' => 'NON_PBI',
            'has_scholarship' => false,
            'has_disability' => true,
            'village_id' => $user->scope_id,
            'verification_status' => 'VERIFIED',
            'life_status' => 'ALIVE',
        ]);

        // Outside village and pending residents must not leak into the village operator's breakdown
        Resident::create([
            'nik' => '7601010101850093',
            'family_card_number' => '7601010101000093',
            'full_name' => 'Luar Desa Uji',
            'gender' => 'MALE',
            'birth_place' => 'Topoyo',
            'birth_date' => '1985-01-01',
            'current_address' => 'Jl. Poros Luar Desa',
            'education' => 'POSTGRADUATE',
            'employment_status' => 'EMPLOYED',
            'monthly_income' => 9000000,
            'marital_status' => 'MARRIED',
            'religion' => 'ISLAM',
            'village_id' => $outside->id,
            'verification_status' => 'VERIFIED',
            'life_status' => 'ALIVE',
        ]);

        $component = Livewire::test(ExecutiveSummary::class)
            ->assertSee('Grafik & Sebaran Kependudukan', escape: false)
            ->assertSee('Sebaran Kelompok Umur')
            ->assertSee('Pendidikan & Sekolah', escape: false)
            ->assertSee('Sebaran Pendapatan Bulanan')
            ->assertSee('Pekerjaan, Perkawinan & Sosial', escape: false);

        $demo = $component->viewData('overview')['demographics'];

        $this->assertNotEmpty($demo['ageGroups']);
        $this->assertGreaterThanOrEqual(1, $demo['ageSummary']['schoolAgeCount']);
        $this->assertGreaterThanOrEqual(1, $demo['educationSummary']['studentCount']);
        $this->assertGreaterThanOrEqual(1, $demo['educationSummary']['scholarshipCount']);
        $this->assertGreaterThanOrEqual(1, $demo['incomeSummary']['earnerCount']);
        $this->assertGreaterThanOrEqual(1, $demo['disabilityCount']);

        $bachelor = collect($demo['education'])->firstWhere('key', 'BACHELOR');
        $this->assertNotNull($bachelor);
        $this->assertGreaterThanOrEqual(1, $bachelor['count']);

        $midHighIncome = collect($demo['income'])->firstWhere('key', '2_5m_to_5m');
        $this->assertNotNull($midHighIncome);
        $this->assertGreaterThanOrEqual(1, $midHighIncome['count']);
    }

    public function test_kepala_desa_can_export_csv_and_header_notifications_are_clickable(): void
    {
        $expectedFilename = 'ringkasan-eksekutif-'.\App\Support\LocalTime::now()->format('Y-m-d').'.csv';

        foreach ([
            ['super_admin', 'super-admin'],
            ['admin_kabupaten', 'regency'],
            ['admin_kecamatan', 'district'],
            ['kepala_desa', 'village'],
            ['sekretaris_desa', 'village'],
            ['operator_desa', 'village'],
            ['kasi_pemerintahan', 'village'],
        ] as [$username, $portal]) {
            $this->activate($username, $portal);

            Livewire::test(ExecutiveSummary::class)
                ->call('exportCsv')
                ->assertFileDownloaded($expectedFilename);
        }

        $this->activate('kepala_desa', 'village');

        Livewire::test(Dashboard::class)
            ->assertSee('aria-label="Notifikasi"', false)
            ->assertSee('notifOpen = !notifOpen', false);
    }

    public function test_petugas_loket_dashboard_only_displays_permitted_modules(): void
    {
        $petugas = $this->activate('petugas_loket', 'village');
        $resident = \App\Models\Resident::query()->where('village_id', $petugas->scope_id)->firstOrFail();

        \App\Models\OutgoingLetter::query()->create([
            'village_id' => $petugas->scope_id,
            'resident_id' => $resident->id,
            'letter_type' => 'HEIR',
            'letter_date' => now(),
            'recipient_name' => $resident->full_name,
            'subject' => 'Permohonan Ahli Waris',
            'body' => 'Isi surat.',
            'status' => 'IN_PRECHECK',
            'created_by' => $petugas->id,
        ]);

        \App\Models\OutgoingLetter::query()->create([
            'village_id' => $petugas->scope_id,
            'resident_id' => $resident->id,
            'letter_type' => 'POWER_ATT_HEIR',
            'letter_date' => now(),
            'recipient_name' => $resident->full_name,
            'subject' => 'Kuasa Ahli Waris',
            'body' => 'Isi surat.',
            'status' => 'NUMBERED',
            'created_by' => $petugas->id,
        ]);

        Livewire::test(ExecutiveSummary::class)
            ->assertViewHas('overview', function (array $overview): bool {
                $trend = $overview['serviceTrend'];

                return $trend['completed'] >= 1
                    && $trend['processing'] >= 1
                    && collect($trend['months'])->sum('count') >= 2;
            })
            ->assertSee('Layanan Selesai')
            ->assertSee('Pengaduan Terbuka')
            ->assertSee('Layanan & Persuratan', false)
            ->assertSee('Persuratan &amp; Layanan', false)
            ->assertSee('Pengaduan Masyarakat')
            ->assertDontSee('Kepala Keluarga')
            ->assertDontSee('Realisasi APBDes')
            ->assertDontSee('UMKM Aktif')
            ->assertDontSee('Kependudukan &amp; DDK', false)
            ->assertDontSee('Keuangan Desa')
            ->assertDontSee('Kesehatan &amp; Perlindungan Sosial', false)
            ->assertDontSee('Ekonomi &amp; Potensi Desa', false)
            ->assertDontSee('SDGs Desa')
            ->assertDontSee('Bantuan Sosial');
    }

    private function activate(string $username, string $portal): User
    {
        $user = User::where('username', $username)->firstOrFail();
        $this->actingAs($user);
        session(['smart_village_role' => $portal, 'smart_village_role_code' => $username, 'smart_village_user_id' => $user->id, 'smart_village_user_name' => $user->name]);

        return $user;
    }
}
