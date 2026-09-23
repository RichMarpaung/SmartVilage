<?php

namespace Tests\Feature;

use App\Actions\ManageDigitalArchive;
use App\Contracts\OcrEngine;
use App\Livewire\Dashboard;
use App\Livewire\DigitalArchives;
use App\Models\DigitalArchive;
use App\Models\OcrJob;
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

class DigitalArchivesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('local');
    }

    public function test_operator_can_create_versioned_village_document_archive_without_public_file(): void
    {
        $operator = $this->user('operator_desa');
        $this->activate($operator, 'operator_desa');
        $file = $this->storedFile('village-rule.pdf', 'application/pdf', 'dokumen peraturan desa');

        $archive = app(ManageDigitalArchive::class)->createStandalone($operator, [
            'title' => 'Peraturan Desa tentang Administrasi', 'category' => 'VILLAGE_REGULATION',
            'document_number' => '03/2026', 'document_date' => '2026-07-19',
            'classification_code' => '180', 'description' => 'Peraturan administrasi desa.',
        ], $file);

        $this->assertSame('ARS/2026/000001', $archive->archive_number);
        $this->assertSame('ACTIVE', $archive->status);
        $this->assertCount(1, $archive->versions);
        $this->assertSame('local', $archive->versions->first()->disk);
        $this->assertDatabaseHas('village_documents', ['digital_archive_id' => $archive->id, 'document_number' => '03/2026']);
    }

    public function test_ocr_result_requires_human_confirmation_before_becoming_searchable(): void
    {
        $this->app->bind(OcrEngine::class, fn () => new class implements OcrEngine
        {
            public function recognize(string $path, string $mimeType, string $languages): array
            {
                return ['text' => "Nomor: 005/2026\nPerihal: Musyawarah Desa", 'confidence' => 91.5, 'searchable_pdf_path' => null];
            }

            public function available(): bool
            {
                return true;
            }
        });
        $operator = $this->user('operator_desa');
        $this->activate($operator, 'operator_desa');
        $archive = app(ManageDigitalArchive::class)->createStandalone($operator, [
            'title' => 'Scan Undangan', 'category' => 'OTHER', 'document_date' => '2026-07-19',
        ], $this->storedFile('scan.png', 'image/png', 'fake png'));

        $job = app(ManageDigitalArchive::class)->queueOcr($operator, $archive->versions->first())->fresh();
        $this->assertSame('REVIEW_REQUIRED', $job->status);
        $this->assertSame('REVIEW_REQUIRED', $archive->fresh()->ocr_status);
        $this->assertSame('005/2026', $job->metadata_suggestions['document_number']);
        $this->assertStringNotContainsString('Musyawarah Desa', $archive->fresh()->search_text ?? '');

        try {
            app(ManageDigitalArchive::class)->queueOcr($operator, $archive->versions->first());
            $this->fail('OCR duplikat seharusnya ditolak.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('ocr', $exception->errors());
        }
        $this->assertSame(1, OcrJob::query()->where('digital_archive_version_id', $archive->versions->first()->id)->count());

        try {
            app(ManageDigitalArchive::class)->confirmOcr($operator, $job, 'Tidak boleh dikonfirmasi operator.');
            $this->fail('Operator Desa seharusnya tidak dapat mengonfirmasi OCR.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }

        $administrationHead = $this->user('kaur_tata_usaha');
        $this->activate($administrationHead, 'kaur_tata_usaha');
        app(ManageDigitalArchive::class)->confirmOcr($administrationHead, $job, "Nomor: 005/2026\nPerihal: Musyawarah Desa Tahunan");

        $this->assertSame('CONFIRMED', $archive->fresh()->ocr_status);
        $this->assertStringContainsString('Musyawarah Desa Tahunan', $archive->fresh()->search_text);
        $this->assertSame('CONFIRMED', OcrJob::query()->findOrFail($job->id)->status);
        $this->assertSame($administrationHead->id, OcrJob::query()->findOrFail($job->id)->reviewed_by);
    }

    public function test_retention_review_never_deletes_file_directly(): void
    {
        $operator = $this->user('operator_desa');
        $this->activate($operator, 'operator_desa');
        $archive = app(ManageDigitalArchive::class)->createStandalone($operator, [
            'title' => 'Dokumen Lama', 'category' => 'OTHER', 'document_date' => '2020-01-01',
        ], $this->storedFile('lama.pdf', 'application/pdf', 'dokumen lama'));
        $administrationHead = $this->user('kaur_tata_usaha');
        $this->activate($administrationHead, 'kaur_tata_usaha');

        app(ManageDigitalArchive::class)->decideRetention($administrationHead, $archive, 'PROPOSE_DESTRUCTION', 'Masa retensi telah berakhir.');

        $this->assertSame('DESTRUCTION_PROPOSED', $archive->fresh()->status);
        Storage::disk('local')->assertExists($archive->versions->first()->path);
        $this->assertDatabaseHas('archive_retention_decisions', ['digital_archive_id' => $archive->id, 'decision' => 'PROPOSE_DESTRUCTION']);
    }

    public function test_retention_form_shows_validation_and_persists_visible_history(): void
    {
        $operator = $this->user('operator_desa');
        $this->activate($operator, 'operator_desa');
        $archive = app(ManageDigitalArchive::class)->createStandalone($operator, [
            'title' => 'Dokumen Retensi', 'category' => 'OTHER', 'document_date' => '2026-07-19',
        ], $this->storedFile('retensi.pdf', 'application/pdf', 'dokumen retensi'));

        $administrationHead = $this->user('kaur_tata_usaha');
        $this->activate($administrationHead, 'kaur_tata_usaha');

        Livewire::test(DigitalArchives::class)
            ->set('detailUid', $archive->uid)
            ->set('retentionForm.decision', 'KEEP')
            ->set('retentionForm.new_date', now()->toDateString())
            ->call('decideRetention')
            ->assertHasErrors(['retentionForm.reason' => 'required'])
            ->assertSee('Alasan keputusan wajib diisi.')
            ->set('retentionForm.reason', 'Dokumen masih digunakan untuk pelayanan.')
            ->call('decideRetention')
            ->assertHasNoErrors()
            ->assertSee('Keputusan berhasil disimpan dan tercatat dalam riwayat retensi.')
            ->assertSee('Dipertahankan')
            ->assertSee('Dokumen masih digunakan untuk pelayanan.');

        $this->assertDatabaseHas('archive_retention_decisions', [
            'digital_archive_id' => $archive->id,
            'decision' => 'KEEP',
            'reason' => 'Dokumen masih digunakan untuk pelayanan.',
            'new_retention_until' => null,
        ]);
    }

    public function test_operator_can_use_archive_workspace_and_private_download_is_village_scoped(): void
    {
        $operator = $this->user('operator_desa');
        $this->activate($operator, 'operator_desa');

        Livewire::test(Dashboard::class)
            ->assertSee('Arsip Digital & Dokumen')
            ->call('showPage', 'administration_archives')
            ->assertSet('activePage', 'administration_archives')
            ->assertSee('Unggah Dokumen Desa');

        Livewire::test(DigitalArchives::class)
            ->call('openCreate')
            ->set('form.title', 'Berita Acara Musyawarah Desa')
            ->set('form.category', 'MINUTES')
            ->set('form.document_number', 'BA-01/2026')
            ->set('form.document_date', '2026-07-19')
            ->set('form.access_level', 'INTERNAL')
            ->set('documentFile', UploadedFile::fake()->create('berita-acara.pdf', 80, 'application/pdf'))
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('Dokumen berhasil disimpan sebagai arsip digital.');

        $archive = DigitalArchive::query()->where('title', 'Berita Acara Musyawarah Desa')->firstOrFail();
        $version = $archive->versions()->firstOrFail();
        Storage::disk('local')->assertExists($version->path);
        $this->get(route('digital-archive-versions.show', $version->uid))->assertOk();

        $outsideVillage = Village::query()->whereKeyNot($operator->scope_id)->firstOrFail();
        $operator->update(['scope_id' => $outsideVillage->id]);
        $this->get(route('digital-archive-versions.show', $version->uid))->assertForbidden();
    }

    public function test_missing_temporary_upload_shows_validation_message_instead_of_server_error(): void
    {
        $operator = $this->user('operator_desa');
        $this->activate($operator, 'operator_desa');

        $component = Livewire::test(DigitalArchives::class)
            ->call('openCreate')
            ->set('form.title', 'Arsip dengan unggahan kedaluwarsa')
            ->set('documentFile', UploadedFile::fake()->image('dokumen.jpeg'));

        $instance = $component->instance();
        $instance->documentFile->delete();
        $this->assertFalse($instance->documentFile->exists());

        $instance->save(app(ManageDigitalArchive::class));

        $this->assertNull($instance->documentFile);
        $this->assertSame(
            'File unggahan sementara sudah tidak tersedia. Silakan pilih ulang file, lalu simpan kembali.',
            $instance->getErrorBag()->first('documentFile'),
        );

        $this->assertDatabaseMissing('digital_archives', ['title' => 'Arsip dengan unggahan kedaluwarsa']);
    }

    public function test_archive_detail_does_not_become_not_found_when_list_filters_change(): void
    {
        $operator = $this->user('operator_desa');
        $this->activate($operator, 'operator_desa');
        $archive = app(ManageDigitalArchive::class)->createStandalone($operator, [
            'title' => 'Arsip Tetap Terbuka', 'category' => 'OTHER', 'document_date' => '2026-08-04',
        ], $this->storedFile('tetap-terbuka.pdf', 'application/pdf', 'dokumen pengujian'));

        Livewire::test(DigitalArchives::class)
            ->call('showDetail', $archive->uid)
            ->assertSee('Arsip Tetap Terbuka')
            ->set('search', 'kata kunci yang tidak cocok')
            ->set('status', 'ARCHIVED')
            ->assertSet('detailUid', $archive->uid)
            ->assertSee('Arsip Tetap Terbuka');
    }

    public function test_archive_detail_uses_a_readable_modal_with_grouped_tabs(): void
    {
        $operator = $this->user('operator_desa');
        $this->activate($operator, 'operator_desa');
        $archive = app(ManageDigitalArchive::class)->createStandalone($operator, [
            'title' => 'Laporan Kegiatan Desa', 'category' => 'REPORT',
            'document_number' => 'LAP-08/2026', 'classification_code' => '900',
            'description' => 'Laporan pelaksanaan kegiatan desa.', 'document_date' => '2026-08-04',
        ], $this->storedFile('laporan-kegiatan.pdf', 'application/pdf', 'laporan kegiatan desa'));

        Livewire::test(DigitalArchives::class)
            ->call('showDetail', $archive->uid)
            ->assertSet('detailTab', 'summary')
            ->assertSee('aria-label="Tutup"', false)
            ->assertDontSee('Kembali ke Daftar Arsip')
            ->assertSee('Informasi Dokumen')
            ->assertSee('Internal Desa')
            ->assertDontSee('arsip ditemukan')
            ->call('selectDetailTab', 'versions')
            ->assertSet('detailTab', 'versions')
            ->assertSee('Buka file, tambahkan versi terbaru')
            ->assertSee('Dokumen asli')
            ->assertDontSee('ORIGINAL')
            ->call('selectDetailTab', 'retention')
            ->assertSee('Tentukan tindak lanjut dokumen')
            ->call('selectDetailTab', 'history')
            ->assertSee('Riwayat Arsip')
            ->call('closeDetail')
            ->assertSet('detailUid', null)
            ->assertSet('detailTab', 'summary')
            ->assertSee('Temukan dokumen, periksa hasil OCR');
    }

    public function test_missing_archive_detail_returns_to_list_without_not_found_popup(): void
    {
        $operator = $this->user('operator_desa');
        $this->activate($operator, 'operator_desa');

        Livewire::test(DigitalArchives::class)
            ->set('detailUid', 'arsip-yang-sudah-tidak-ada')
            ->assertSet('detailUid', null)
            ->assertSee('Arsip tidak lagi tersedia atau berada di luar cakupan akses Anda.');
    }

    private function storedFile(string $name, string $mime, string $contents): array
    {
        $path = 'administration/testing/'.$name;
        Storage::disk('local')->put($path, $contents);

        return [
            'disk' => 'local', 'path' => $path, 'original_name' => $name, 'mime_type' => $mime,
            'size_bytes' => strlen($contents), 'checksum' => hash('sha256', $contents),
        ];
    }

    private function user(string $username): User
    {
        return User::query()->where('username', $username)->firstOrFail();
    }

    private function activate(User $user, string $roleCode): void
    {
        $this->actingAs($user);
        session([
            'smart_village_role' => 'village',
            'smart_village_role_code' => $roleCode,
            'smart_village_user_id' => $user->id,
            'smart_village_user_name' => $user->name,
        ]);
    }
}
