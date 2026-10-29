<?php

namespace Tests\Feature;

use App\Livewire;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageCashLand;
use App\Models\VillageInventory;
use App\Support\LetterTemplate;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Livewire\Livewire as LivewireTest;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ModuleValidationMessagesTest extends TestCase
{
    use RefreshDatabase;

    public static function createForms(): array
    {
        return [
            'penduduk' => [Livewire\PopulationResidents::class, []],
            'kartu keluarga' => [Livewire\FamilyCards::class, []],
            'kelahiran' => [Livewire\BirthRegistrations::class, []],
            'kematian' => [Livewire\DeathRegistrations::class, []],
            'pindah datang' => [Livewire\MovementRegistrations::class, []],
            'data khusus penduduk' => [Livewire\SpecialPopulationData::class, []],
            'surat masuk' => [Livewire\IncomingLetters::class, []],
            'surat keluar' => [Livewire\OutgoingLetters::class, []],
            'arsip digital' => [Livewire\DigitalArchives::class, []],
            'peraturan desa' => [Livewire\VillageRegulations::class, []],
            'keputusan kepala desa' => [Livewire\VillageHeadDecisions::class, []],
            'aparatur desa' => [Livewire\VillageOfficials::class, []],
            'lembaga desa' => [Livewire\VillageOrganizations::class, []],
            'agenda desa' => [Livewire\VillageAgendas::class, []],
            'pengumuman' => [Livewire\VillageAnnouncements::class, []],
            'wilayah administratif' => [Livewire\AdministrativeRegions::class, []],
            'pengguna' => [Livewire\UserManagement::class, []],
            'inventaris' => [Livewire\VillageInventories::class, []],
            'aset desa' => [Livewire\VillageAssets::class, []],
            'tanah kas desa' => [Livewire\VillageCashLands::class, []],
            'tanah di desa' => [Livewire\VillageLands::class, []],
            'jenis pendapatan' => [Livewire\VillageRevenueTypes::class, []],
            'bantuan sosial' => [Livewire\SocialAssistanceWorkspace::class, ['section' => 'bansos_programs']],
            'pertanian' => [Livewire\AgricultureWorkspace::class, ['section' => 'agriculture_farmers']],
            'perikanan' => [Livewire\FisheryWorkspace::class, ['section' => 'fishery_actors']],
            'pariwisata' => [Livewire\TourismWorkspace::class, ['section' => 'tourism_destinations']],
            'umkm' => [Livewire\UmkmWorkspace::class, ['section' => 'umkm_businesses']],
            'pengaduan' => [Livewire\ComplaintWorkspace::class, []],
            'pengaturan pengaduan' => [Livewire\ComplaintRoutingSettings::class, []],
        ];
    }

    #[DataProvider('createForms')]
    public function test_empty_forms_report_readable_validation_messages(string $component, array $parameters): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('username', 'super_admin')->firstOrFail();
        $this->actingAs($admin);
        session(['smart_village_role' => 'super-admin', 'smart_village_role_code' => 'super_admin']);

        $form = LivewireTest::test($component, $parameters);
        if (in_array($component, [Livewire\VillageOrganizations::class, Livewire\AdministrativeRegions::class, Livewire\SocialAssistanceWorkspace::class, Livewire\AgricultureWorkspace::class, Livewire\FisheryWorkspace::class, Livewire\TourismWorkspace::class, Livewire\UmkmWorkspace::class, Livewire\ComplaintRoutingSettings::class], true)) {
            $form->call('selectVillage', Village::query()->where('name', 'Jampu')->firstOrFail()->id);
        }
        if ($component === Livewire\AdministrativeRegions::class) {
            $form->call('setTab', 'hamlets');
        }
        $form->call('openCreate')->call('save')->assertHasErrors();
        $errors = $form->instance()->getErrorBag();
        $validator = Validator::make([], []);
        $labels = __('validation.attributes');

        foreach ($errors->messages() as $field => $messages) {
            $this->assertContains($validator->getDisplayableAttribute($field), $labels, "Missing label for {$component}: {$field}");
            foreach ($messages as $message) {
                $this->assertDoesNotMatchRegularExpression('/\b(?:[a-zA-Z]+Form|form|payload)\.[a-z_]+|\b[a-z]+_[a-z_]+\b|validation\.|:attribute/', $message);
                $this->assertNotSame('Kolom ini wajib diisi.', $message);
            }
        }

        $form->assertSee($errors->first());
    }

    public function test_generated_inventory_land_and_letter_header_fields_have_labels(): void
    {
        $fields = [
            ...array_map(fn ($field) => 'form.'.$field, VillageInventory::QUANTITY_FIELDS),
            ...array_map(fn ($field) => 'form.'.$field, VillageCashLand::AREA_FIELDS),
            ...array_keys(LetterTemplate::defaults()),
            'expected_version', 'expected_parcel_version', 'masterForm.province_id', 'masterForm.key',
        ];
        $validator = Validator::make([], array_fill_keys($fields, 'required'));
        $labels = __('validation.attributes');

        foreach ($fields as $field) {
            $label = $validator->getDisplayableAttribute($field);
            $this->assertContains($label, $labels, "Missing label for dynamic field {$field}");
            $this->assertSame($label.' wajib diisi.', $validator->errors()->first($field));
        }
    }

    public function test_master_data_uses_the_label_of_the_current_module(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->where('username', 'super_admin')->firstOrFail());
        session(['smart_village_role' => 'super-admin', 'smart_village_role_code' => 'super_admin']);

        foreach (['master_provinces' => 'Nama Provinsi', 'master_regencies' => 'Nama Kabupaten/Kota', 'master_districts' => 'Nama Kecamatan', 'master_villages' => 'Nama Desa/Kelurahan'] as $page => $label) {
            LivewireTest::test(Livewire\Dashboard::class)
                ->call('showPage', $page)
                ->call('openCreateMaster')
                ->call('saveMaster')
                ->assertHasErrors(['masterForm.name' => 'required'])
                ->assertSee($label.' wajib diisi.');
        }
    }

    public function test_dynamic_inventory_and_land_errors_identify_the_specific_column(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->where('username', 'operator_desa')->firstOrFail());

        foreach ([Livewire\VillageInventories::class => VillageInventory::QUANTITY_FIELDS, Livewire\VillageCashLands::class => VillageCashLand::AREA_FIELDS] as $component => $fields) {
            $form = LivewireTest::test($component)->call('openCreate');
            foreach ($fields as $field) {
                $form->set('form.'.$field, '');
            }
            $form->call('save')->assertHasErrors();
            foreach ($fields as $field) {
                $label = Validator::make([], [])->getDisplayableAttribute('form.'.$field);
                $this->assertSame($label.' wajib diisi.', $form->instance()->getErrorBag()->first('form.'.$field));
            }
        }
    }
}
