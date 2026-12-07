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
use App\Models\UmkmTraining;
use App\Models\UmkmTrainingParticipant;
use App\Models\User;
use App\Models\Village;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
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

    public function test_operator_can_manage_umkm_trainings_participants_and_certificates(): void
    {
        $operator = $this->activate('operator_desa');
        $business = $this->business($operator);

        Livewire::test(UmkmWorkspace::class, ['section' => 'umkm_trainings'])
            ->call('openCreate')
            ->set('form.title', 'Pelatihan Kemasan & Pemasaran Digital')
            ->set('form.category', 'DIGITAL_MARKETING')
            ->set('form.location', 'Balai Desa')
            ->set('form.training_date', '2026-12-20')
            ->set('form.start_time', '08:30')
            ->set('form.end_time', '12:00')
            ->set('form.quota', 25)
            ->set('form.status', 'OPEN')
            ->call('save')
            ->assertHasNoErrors();

        $training = UmkmTraining::query()->sole();
        $this->assertSame('Pelatihan Kemasan & Pemasaran Digital', $training->title);

        Livewire::test(UmkmWorkspace::class, ['section' => 'umkm_trainings'])
            ->call('openTrainingRoster', $training->uid)
            ->set('rosterBusinessId', (string) $business->id)
            ->call('addTrainingParticipant')
            ->assertHasNoErrors();

        $participant = UmkmTrainingParticipant::query()->sole();
        Livewire::test(UmkmWorkspace::class, ['section' => 'umkm_trainings'])
            ->call('updateParticipantStatus', $participant->uid, 'COMPLETED');

        $participant->refresh();
        $this->assertSame('COMPLETED', $participant->attendance_status);
        $this->assertStringStartsWith('SERT-UMKM/', (string) $participant->certificate_number);
    }

    public function test_public_storefront_only_exposes_approved_active_published_products_without_private_data(): void
    {
        $operator = $this->activate('operator_desa');
        $business = $this->business($operator);
        $business->update([
            'verification_status' => 'APPROVED',
            'operational_status' => 'ACTIVE',
            'is_published_in_storefront' => true,
            'whatsapp_number' => '081234567890',
            'latitude' => -2.1475000,
            'longitude' => 119.3398000,
        ]);

        $catId = ProductCategory::query()->value('id');
        UmkmProduct::query()->create([
            'umkm_business_id' => $business->id,
            'product_category_id' => $catId,
            'code' => 'PUB-01',
            'name' => 'Abon Cakalang Publik',
            'type' => 'GOODS',
            'unit' => 'pack',
            'price' => 35000,
            'stock_status' => 'AVAILABLE',
            'is_active' => true,
            'is_featured' => true,
        ]);

        // Draft business product must NOT appear in public storefront
        $draft = app(ManageUmkmBusiness::class)->save($operator, null, [
            'village_id' => $operator->scope_id, 'owner_resident_id' => $business->owner_resident_id,
            'business_category_id' => BusinessCategory::query()->where('code', 'FOOD')->value('id'), 'hamlet_id' => null, 'neighborhood_unit_id' => null,
            'code' => 'UMK-DRAFT', 'name' => 'Usaha Masih Draf', 'business_type' => 'GOODS', 'established_year' => 2025,
            'scale' => 'MICRO', 'scale_effective_on' => '2026-01-01', 'scale_basis' => 'Manual', 'address' => 'Draf',
            'operating_hours' => null, 'phone' => null, 'email' => null, 'operational_status' => 'ACTIVE', 'notes' => null,
        ]);
        UmkmProduct::query()->create([
            'umkm_business_id' => $draft->id,
            'product_category_id' => $catId,
            'code' => 'DRF-01',
            'name' => 'Produk Rahasia Draf',
            'type' => 'GOODS',
            'unit' => 'pack',
            'price' => 10000,
            'is_active' => true,
        ]);

        auth()->logout();
        session()->flush();

        $this->get(route('umkm.storefront'))
            ->assertOk()
            ->assertSee('Abon Cakalang Publik')
            ->assertSee('wa.me', false)
            ->assertSee('6281234567890', false)
            ->assertDontSee('Produk Rahasia Draf')
            ->assertDontSee($business->owner->nik);
    }

    public function test_product_photo_is_uploaded_and_respects_publication_access(): void
    {
        Storage::fake('local');
        $operator = $this->activate('operator_desa');
        $business = $this->business($operator);
        $catId = ProductCategory::query()->value('id');

        Livewire::test(UmkmWorkspace::class, ['section' => 'umkm_products'])
            ->call('openCreate')
            ->set('form.umkm_business_id', $business->id)
            ->set('form.product_category_id', $catId)
            ->set('form.code', 'IMG-01')
            ->set('form.name', 'Keripik Foto')
            ->set('form.unit', 'pack')
            ->set('form.price', 20000)
            ->set('form.stock_status', 'AVAILABLE')
            ->set('productPhoto', UploadedFile::fake()->image('keripik.jpg', 400, 400))
            ->call('save')
            ->assertHasNoErrors();

        $product = UmkmProduct::query()->sole();
        $this->assertNotNull($product->photo_path);
        Storage::disk('local')->assertExists($product->photo_path);

        // Guest cannot access media while business is still DRAFT
        auth()->logout();
        session()->flush();
        $this->get(route('umkm.media.show', ['type' => 'product', 'uid' => $product->uid]))->assertForbidden();

        // Once APPROVED & ACTIVE & published, public storefront can view product photo
        $business->update(['verification_status' => 'APPROVED', 'operational_status' => 'ACTIVE', 'is_published_in_storefront' => true]);
        $this->get(route('umkm.media.show', ['type' => 'product', 'uid' => $product->uid]))->assertOk();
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
