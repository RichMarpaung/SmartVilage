<?php

namespace Tests\Feature;

use App\Livewire\JdihWorkspace;
use App\Models\JdihDocument;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class JdihWorkspaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_village_operator_can_create_upload_and_download_jdih_document(): void
    {
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);

        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $this->actingAs($operator);
        session([
            'smart_village_role' => 'village',
            'smart_village_role_code' => 'operator_desa',
            'smart_village_user_id' => $operator->id,
            'smart_village_user_name' => $operator->name,
        ]);

        $this->get(route('portal.jdih'))
            ->assertOk()
            ->assertSee('Jaringan Dokumentasi');

        $pdf = UploadedFile::fake()->create('perdes-retribusi.pdf', 256, 'application/pdf');

        Livewire::test(JdihWorkspace::class)
            ->call('openCreate')
            ->set('form.document_type', 'PERATURAN_DESA')
            ->set('form.title', 'Peraturan Desa tentang Pengelolaan Sampah')
            ->set('form.regulation_number', '05/PERDES/2026')
            ->set('form.year', '2026')
            ->set('form.main_entry_heading', 'Pemerintah Desa Tobadak')
            ->set('form.subject', 'SAMPAH - KEBERSIHAN')
            ->set('form.stipulated_place', 'Tobadak')
            ->set('form.stipulated_at', '2026-08-17')
            ->set('form.promulgated_at', '2026-08-17')
            ->set('form.effective_at', '2026-08-17')
            ->set('form.source', 'Lembaran Desa')
            ->set('form.language', 'Indonesia')
            ->set('form.legal_field', 'Hukum Lingkungan Desa')
            ->set('form.location', 'Desa Tobadak')
            ->set('form.status', 'BERLAKU')
            ->set('documentFile', $pdf)
            ->call('save')
            ->assertHasNoErrors();

        $document = JdihDocument::query()->where('regulation_number', '05/PERDES/2026')->firstOrFail();
        $this->assertSame($operator->scope_id, $document->village_id);
        $this->assertNotNull($document->document_path);
        Storage::disk('local')->assertExists($document->document_path);

        Livewire::test(JdihWorkspace::class)
            ->call('showDetail', $document->uid)
            ->assertSee('Peraturan Desa tentang Pengelolaan Sampah')
            ->assertSee('Hukum Lingkungan Desa')
            ->assertSee('perdes-retribusi.pdf');

        $this->get(route('jdih.document.show', $document->uid))
            ->assertOk();
    }

    public function test_village_operator_cannot_edit_other_village_jdih_document(): void
    {
        $this->seed(DatabaseSeeder::class);

        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $otherVillageId = \App\Models\Village::query()->where('id', '!=', $operator->scope_id)->value('id');
        $foreignDoc = JdihDocument::query()->create([
            'uid' => (string) \Illuminate\Support\Str::ulid(),
            'village_id' => $otherVillageId,
            'document_type' => 'PERATURAN_DESA',
            'title' => 'Perdes Desa Lain',
            'year' => 2026,
            'status' => 'BERLAKU',
        ]);

        $this->actingAs($operator);
        session([
            'smart_village_role' => 'village',
            'smart_village_role_code' => 'operator_desa',
            'smart_village_user_id' => $operator->id,
            'smart_village_user_name' => $operator->name,
        ]);

        Livewire::test(JdihWorkspace::class)
            ->call('openEdit', $foreignDoc->uid)
            ->assertStatus(404);
    }
}
