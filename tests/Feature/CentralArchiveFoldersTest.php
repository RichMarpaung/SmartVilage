<?php

namespace Tests\Feature;

use App\Actions\ManageArchiveFolders;
use App\Actions\ManageDigitalArchive;
use App\Livewire\DigitalArchives;
use App\Livewire\ResidentDocuments;
use App\Models\DigitalArchive;
use App\Models\Resident;
use App\Models\ResidentDocument;
use App\Models\User;
use App\Models\VillageDocument;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class CentralArchiveFoldersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('local');
    }

    public function test_manager_can_create_nested_folder_and_move_an_archive_into_it(): void
    {
        $manager = $this->activate('kaur_tata_usaha', 'kaur_tata_usaha');
        $folders = app(ManageArchiveFolders::class);
        $root = $folders->create($manager, $manager->scope_id, null, 'Arsip Proyek');
        $child = $folders->create($manager, $manager->scope_id, $root, 'Tahun 2026');

        $archive = app(ManageDigitalArchive::class)->createStandalone($manager, [
            'title' => 'Dokumen Proyek Desa',
            'category' => 'OTHER',
            'archive_folder_id' => $root->id,
        ], $this->storedFile('proyek.pdf', 'isi proyek'));

        $folders->moveArchive($manager, $archive, $child);

        $this->assertSame($child->id, $archive->fresh()->archive_folder_id);
        $this->assertDatabaseHas('archive_folders', ['parent_id' => $root->id, 'name' => 'Tahun 2026']);
    }

    public function test_archive_keeps_an_independent_copy_of_a_module_file(): void
    {
        $operator = $this->activate('operator_desa', 'operator_desa');
        $source = VillageDocument::query()->create([
            'village_id' => $operator->scope_id,
            'document_type' => 'REPORT',
            'title' => 'Laporan Sumber',
            'status' => 'ACTIVE',
            'created_by' => $operator->id,
        ]);
        $sourceFile = $this->storedFile('laporan.pdf', 'isi sumber yang harus tetap diarsipkan');

        $archive = app(ManageDigitalArchive::class)->archiveSourceFile($operator, $source, $source->village_id, [
            'title' => $source->title,
            'category' => 'REPORT',
        ], $sourceFile);
        $archivePath = $archive->versions->first()->path;

        $this->assertNotSame($sourceFile['path'], $archivePath);
        Storage::disk('local')->delete($sourceFile['path']);
        Storage::disk('local')->assertExists($archivePath);
        $this->assertDatabaseHas('digital_archive_links', [
            'digital_archive_id' => $archive->id,
            'source_type' => VillageDocument::class,
            'source_id' => $source->id,
        ]);
    }

    public function test_resident_document_can_be_saved_directly_to_a_selected_archive_folder(): void
    {
        $operator = $this->activate('operator_desa', 'operator_desa');
        $resident = Resident::query()->where('village_id', $operator->scope_id)->firstOrFail();
        $folder = app(ManageArchiveFolders::class)->defaultFolder($resident->village_id, 'RESIDENT_DOCUMENT');

        Livewire::test(ResidentDocuments::class)
            ->call('openUploadForm')
            ->set('documentForm.resident_id', $resident->id)
            ->set('documentForm.type', 'KTP_EL')
            ->set('documentForm.document_number', 'DOC-ARSIP-001')
            ->set('saveToArchive', true)
            ->set('archiveFolderId', (string) $folder->id)
            ->set('documentFile', UploadedFile::fake()->createWithContent('ktp.pdf', 'dokumen ktp untuk arsip'))
            ->call('uploadDocument')
            ->assertHasNoErrors()
            ->assertSee('salinannya masuk ke folder arsip pilihan');

        $document = ResidentDocument::query()->where('document_number', 'DOC-ARSIP-001')->firstOrFail();
        $archive = DigitalArchive::query()->whereMorphedTo('source', $document)->firstOrFail();
        $this->assertSame($folder->id, $archive->archive_folder_id);
        $this->assertSame('RESIDENT_DOCUMENT', $archive->category);
        Storage::disk('local')->assertExists($archive->versions()->firstOrFail()->path);
    }

    public function test_restricted_archives_are_hidden_and_cannot_be_downloaded_by_operator(): void
    {
        $manager = $this->activate('kaur_tata_usaha', 'kaur_tata_usaha');
        $archive = app(ManageDigitalArchive::class)->createStandalone($manager, [
            'title' => 'Arsip Terbatas',
            'category' => 'OTHER',
            'access_level' => 'RESTRICTED',
        ], $this->storedFile('terbatas.pdf', 'isi terbatas'));
        $version = $archive->versions->first();

        $this->activate('operator_desa', 'operator_desa');
        Livewire::test(DigitalArchives::class)->assertDontSee('Arsip Terbatas');
        $this->get(route('digital-archive-versions.show', $version->uid))->assertForbidden();
    }

    private function storedFile(string $name, string $contents): array
    {
        $path = 'testing/'.$name;
        Storage::disk('local')->put($path, $contents);

        return [
            'disk' => 'local',
            'path' => $path,
            'original_name' => $name,
            'mime_type' => 'application/pdf',
            'size_bytes' => strlen($contents),
            'checksum' => hash('sha256', $contents),
        ];
    }

    private function activate(string $username, string $roleCode): User
    {
        $user = User::query()->where('username', $username)->firstOrFail();
        $this->actingAs($user);
        session([
            'smart_village_role' => 'village',
            'smart_village_role_code' => $roleCode,
            'smart_village_user_id' => $user->id,
            'smart_village_user_name' => $user->name,
        ]);

        return $user;
    }
}
