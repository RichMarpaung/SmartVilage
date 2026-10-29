<?php

namespace Tests\Feature;

use App\Actions\ManageResidentDocuments;
use App\Livewire\Dashboard;
use App\Livewire\ResidentDocuments;
use App\Models\Resident;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class ResidentDocumentsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('local');
    }

    public function test_operator_records_manual_dukcapil_workflow_without_changing_resident_master(): void
    {
        $operator = $this->activate('operator_desa', 'operator_desa');
        $resident = Resident::query()->where('village_id', $operator->scope_id)->firstOrFail();
        $manager = app(ManageResidentDocuments::class);
        $originalNik = $resident->nik;

        $application = $manager->createApplication($operator, $resident, ['document_type' => 'KTP_EL', 'notes' => 'Penggantian KTP rusak']);
        $application = $manager->transition($operator, $application, 'DOCUMENTS_COMPLETE');
        $application = $manager->transition($operator, $application, 'SENT_TO_DUKCAPIL', externalReference: 'DUK-2026-001');
        $application = $manager->transition($operator, $application, 'IN_PROCESS');
        $application = $manager->transition($operator, $application, 'COMPLETED');
        $application = $manager->transition($operator, $application, 'DOCUMENT_RECEIVED');

        $this->assertSame('DOCUMENT_RECEIVED', $application->status);
        $this->assertSame('DUK-2026-001', $application->external_reference);
        $this->assertCount(6, $application->events);
        $this->assertSame($originalNik, $resident->fresh()->nik);
        $this->assertDatabaseHas('user_activity_logs', ['action' => 'DOCUMENT_APPLICATION_STATUS_CHANGED']);
    }

    public function test_invalid_transition_shows_status_labels_instead_of_internal_codes(): void
    {
        $operator = $this->activate('operator_desa', 'operator_desa');
        $resident = Resident::query()->where('village_id', $operator->scope_id)->firstOrFail();
        $manager = app(ManageResidentDocuments::class);
        $application = $manager->createApplication($operator, $resident, ['document_type' => 'KTP_EL']);

        try {
            $manager->transition($operator, $application, 'DOCUMENT_RECEIVED');
            $this->fail('An invalid transition must be rejected.');
        } catch (ValidationException $exception) {
            $message = $exception->errors()['status'][0];
            $this->assertStringContainsString('Ikuti urutan pemrosesan dokumen.', $message);
            $this->assertStringNotContainsString('DRAFT', $message);
            $this->assertStringNotContainsString('DOCUMENT_RECEIVED', $message);
        }
    }

    public function test_document_upload_is_private_checksummed_and_versioned(): void
    {
        $operator = $this->activate('operator_desa', 'operator_desa');
        $resident = Resident::query()->where('village_id', $operator->scope_id)->firstOrFail();
        $manager = app(ManageResidentDocuments::class);

        $document = $manager->storeDocument($operator, $resident, UploadedFile::fake()->createWithContent('ktp.pdf', 'versi pertama'), ['type' => 'KTP_EL', 'document_number' => '7312000000000001']);
        $document = $manager->storeDocument($operator, $resident, UploadedFile::fake()->createWithContent('ktp-baru.pdf', 'versi kedua'), ['type' => 'KTP_EL', 'document_number' => '7312000000000001']);

        $this->assertCount(2, $document->versions);
        $this->assertSame(1, $document->versions->where('is_current', true)->count());
        $this->assertSame(hash('sha256', 'versi kedua'), $document->versions->first()->checksum);
        Storage::disk('local')->assertExists($document->versions->first()->path);
        $this->get(route('resident-document-versions.show', $document->versions->first()->uid))->assertOk();
        $this->assertDatabaseHas('user_activity_logs', ['action' => 'RESIDENT_DOCUMENT_DOWNLOADED']);
    }

    public function test_citizen_can_apply_for_self_but_cannot_upload_official_document(): void
    {
        $citizen = $this->activate('masyarakat', 'masyarakat', 'citizen');
        $manager = app(ManageResidentDocuments::class);
        $application = $manager->createApplication($citizen, $citizen->resident, ['document_type' => 'KK']);

        $this->assertSame($citizen->resident_id, $application->resident_id);

        $this->expectException(HttpException::class);
        $manager->storeDocument($citizen, $citizen->resident, UploadedFile::fake()->createWithContent('kk.pdf', 'file'), ['type' => 'KK']);
    }

    public function test_family_card_cannot_be_uploaded_as_a_resident_document(): void
    {
        $operator = $this->activate('operator_desa', 'operator_desa');
        $resident = Resident::query()->where('village_id', $operator->scope_id)->firstOrFail();

        $this->expectException(ValidationException::class);
        app(ManageResidentDocuments::class)->storeDocument(
            $operator,
            $resident,
            UploadedFile::fake()->createWithContent('kk.pdf', 'file kartu keluarga'),
            ['type' => 'KK'],
        );
    }

    public function test_document_screen_is_available_in_operator_and_citizen_navigation(): void
    {
        $this->activate('operator_desa', 'operator_desa');
        Livewire::test(Dashboard::class)->call('showPage', 'population_documents')->assertSet('activePage', 'population_documents');
        Livewire::test(ResidentDocuments::class)->assertSee('Mode Lokal')->assertSee('diterbitkan oleh Dukcapil');

        $this->activate('masyarakat', 'masyarakat', 'citizen');
        Livewire::test(Dashboard::class)->call('showPage', 'population_documents')->assertSet('activePage', 'population_documents');
    }

    private function activate(string $username, string $roleCode, string $portal = 'village'): User
    {
        $user = User::query()->where('username', $username)->firstOrFail();
        $this->actingAs($user);
        session([
            'smart_village_role' => $portal,
            'smart_village_role_code' => $roleCode,
            'smart_village_user_id' => $user->id,
            'smart_village_user_name' => $user->name,
        ]);

        return $user;
    }
}
