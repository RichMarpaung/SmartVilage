<?php

namespace Tests\Feature;

use App\Actions\ManageUmkmBusiness;
use App\Livewire\Dashboard;
use App\Livewire\UmkmWorkspace;
use App\Models\BusinessCategory;
use App\Models\ProductCategory;
use App\Models\Resident;
use App\Models\Role;
use App\Models\UmkmBusiness;
use App\Models\UmkmLegality;
use App\Models\UmkmMonthlyMetric;
use App\Models\UmkmProduct;
use App\Models\User;
use App\Models\Village;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class UmkmMvpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_operator_can_register_business_product_legality_and_monthly_metric(): void
    {
        $operator = $this->activate('operator_desa');
        $resident = Resident::query()
            ->where('village_id', $operator->scope_id)
            ->where('life_status', 'ALIVE')
            ->find($operator->resident_id)
            ?? Resident::query()->where('village_id', $operator->scope_id)->where('life_status', 'ALIVE')->firstOrFail();
        $businessCategory = BusinessCategory::query()->where('code', 'FOOD')->firstOrFail();
        $productCategory = ProductCategory::query()->where('code', 'FOOD')->firstOrFail();

        Livewire::test(Dashboard::class)->assertSee('UMKM')->call('showPage', 'umkm_businesses')->assertSet('activePage', 'umkm_businesses');
        Livewire::test(UmkmWorkspace::class, ['section' => 'umkm_businesses'])
            ->call('openCreate')->set('residentSearch', $resident->full_name)->call('selectResident', $resident->id)
            ->set('form.business_category_id', $businessCategory->id)->set('form.code', 'UMK-001')->set('form.name', 'Dapur Desa')
            ->set('form.established_year', 2024)->set('form.scale', 'MICRO')->set('form.scale_basis', 'Pernyataan omzet tahun 2025')
            ->set('form.address', 'Dusun Jampu')->call('save')->assertHasNoErrors();

        $business = UmkmBusiness::query()->sole();
        $this->assertSame($resident->id, $business->owner_resident_id);
        $this->assertDatabaseCount('umkm_business_scale_histories', 1);

        Livewire::test(UmkmWorkspace::class, ['section' => 'umkm_products'])
            ->call('openCreate')->set('form.umkm_business_id', $business->id)->set('form.product_category_id', $productCategory->id)
            ->set('form.code', 'PRD-001')->set('form.name', 'Keripik Pisang')->set('form.unit', 'pack')->set('form.price', 15000)->call('save')->assertHasNoErrors();
        Livewire::test(UmkmWorkspace::class, ['section' => 'umkm_legalities'])
            ->call('openCreate')->set('form.umkm_business_id', $business->id)->set('form.type', 'NIB')->set('form.document_number', '1234-5678-9012')->call('save')->assertHasNoErrors();
        Livewire::test(UmkmWorkspace::class, ['section' => 'umkm_metrics'])
            ->call('openCreate')->set('form.umkm_business_id', $business->id)->set('form.period_month', '2026-09')
            ->set('form.turnover', 5000000)->set('form.expenses', 3000000)->set('form.online_sales', 2000000)
            ->set('form.offline_sales', 3000000)->set('form.employee_count', 3)->call('save')->assertHasNoErrors();

        $this->assertDatabaseHas('umkm_products', ['umkm_business_id' => $business->id, 'code' => 'PRD-001']);
        $this->assertSame('2026-09-01', UmkmMonthlyMetric::query()->sole()->period_month->toDateString());
        $this->assertNotSame('1234-5678-9012', UmkmLegality::query()->sole()->getRawOriginal('document_number'));
        $this->assertDatabaseHas('user_activity_logs', ['action' => 'UMKM_METRIC_CREATED', 'village_id' => $operator->scope_id]);
    }

    public function test_business_follows_separated_verification_and_approval_flow(): void
    {
        $operator = $this->activate('operator_desa');
        $business = $this->business($operator);
        $manager = app(ManageUmkmBusiness::class);
        $manager->transition($operator, $business, 'SUBMITTED');

        try {
            $manager->transition($operator, $business->fresh(), 'VERIFIED');
            $this->fail('Pengaju seharusnya tidak dapat memverifikasi pengajuannya sendiri.');
        } catch (HttpException|ValidationException $exception) {
            $this->assertTrue(true);
        }

        $secretary = $this->activate('sekretaris_desa');
        $manager->transition($secretary, $business->fresh(), 'VERIFIED');
        $head = $this->activate('kepala_desa');
        $manager->transition($head, $business->fresh(), 'APPROVED');

        $this->assertSame('APPROVED', $business->fresh()->verification_status);
        $this->assertDatabaseCount('umkm_business_events', 4);
    }

    public function test_owner_scope_and_cross_village_mutation_are_enforced(): void
    {
        $operator = $this->activate('operator_desa');
        $business = $this->business($operator);
        $owner = User::query()->where('resident_id', $business->owner_resident_id)->firstOrFail();
        $owner->update(['scope_type' => 'village', 'scope_id' => $business->village_id]);
        $owner->roles()->syncWithoutDetaching(Role::query()->where('code', 'pelaku_umkm')->firstOrFail());
        $this->actingAs($owner);
        session(['smart_village_role' => 'village', 'smart_village_role_code' => 'pelaku_umkm', 'smart_village_user_id' => $owner->id]);
        Livewire::test(UmkmWorkspace::class, ['section' => 'umkm_businesses'])->assertSee($business->name);

        $outside = Village::query()->whereKeyNot($business->village_id)->firstOrFail();
        $this->expectException(HttpException::class);
        app(ManageUmkmBusiness::class)->save($owner, null, [
            'village_id' => $outside->id, 'owner_resident_id' => $business->owner_resident_id,
            'business_category_id' => BusinessCategory::query()->value('id'), 'hamlet_id' => null, 'neighborhood_unit_id' => null,
            'code' => 'OUT-001', 'name' => 'Usaha Luar', 'business_type' => 'GOODS', 'established_year' => 2026,
            'scale' => 'MICRO', 'scale_effective_on' => '2026-09-15', 'scale_basis' => 'Manual', 'address' => 'Luar desa',
            'operating_hours' => null, 'phone' => null, 'email' => null, 'operational_status' => 'ACTIVE', 'notes' => null,
        ]);
    }

    public function test_report_is_scoped_and_available_as_pdf_and_csv(): void
    {
        $operator = $this->activate('operator_desa');
        $business = $this->business($operator);
        UmkmProduct::query()->create(['umkm_business_id' => $business->id, 'product_category_id' => ProductCategory::query()->value('id'), 'code' => 'P-1', 'name' => 'Produk Uji', 'type' => 'GOODS', 'unit' => 'unit', 'price' => 10000, 'is_active' => true]);
        UmkmMonthlyMetric::query()->create(['umkm_business_id' => $business->id, 'period_month' => '2026-09-01', 'turnover' => 1000000, 'expenses' => 400000, 'online_sales' => 300000, 'offline_sales' => 700000, 'employee_count' => 2, 'recorded_by' => $operator->id]);

        $this->assertPdfResponse($this->get(route('umkm.report.print', ['village_id' => $business->village_id, 'year' => 2026])));
        $this->get(route('umkm.report.download', ['village_id' => $business->village_id, 'year' => 2026]))->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }

    private function business(User $operator): UmkmBusiness
    {
        $resident = Resident::query()
            ->where('village_id', $operator->scope_id)
            ->where('life_status', 'ALIVE')
            ->find($operator->resident_id)
            ?? Resident::query()->where('village_id', $operator->scope_id)->where('life_status', 'ALIVE')->firstOrFail();

        return app(ManageUmkmBusiness::class)->save($operator, null, [
            'village_id' => $operator->scope_id, 'owner_resident_id' => $resident->id,
            'business_category_id' => BusinessCategory::query()->where('code', 'FOOD')->value('id'), 'hamlet_id' => null, 'neighborhood_unit_id' => null,
            'code' => 'UMK-TEST', 'name' => 'Usaha Uji', 'business_type' => 'GOODS', 'established_year' => 2024,
            'scale' => 'MICRO', 'scale_effective_on' => '2026-01-01', 'scale_basis' => 'Pendataan manual', 'address' => 'Desa Uji',
            'operating_hours' => null, 'phone' => null, 'email' => null, 'operational_status' => 'ACTIVE', 'notes' => null,
        ]);
    }

    private function activate(string $role): User
    {
        $user = User::query()->where('username', $role)->firstOrFail();
        $this->actingAs($user);
        session(['smart_village_role' => $user->scope_type === 'village' ? 'village' : $user->scope_type, 'smart_village_role_code' => $role, 'smart_village_user_id' => $user->id, 'smart_village_user_name' => $user->name]);

        return $user;
    }
}
