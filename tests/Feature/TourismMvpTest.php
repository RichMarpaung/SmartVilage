<?php

namespace Tests\Feature;

use App\Actions\ManageTourism;
use App\Actions\ManageTourismMedia;
use App\Livewire\Dashboard;
use App\Livewire\TourismWorkspace;
use App\Models\TourismCategory;
use App\Models\TourismDailyVisit;
use App\Models\TourismDestination;
use App\Models\User;
use App\Models\Village;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class TourismMvpTest extends TestCase
{
    use RefreshDatabase;

    private User $operator;

    private Village $village;

    private Village $otherVillage;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->operator = User::where('username', 'operator_desa')->firstOrFail();
        $this->village = Village::findOrFail($this->operator->scope_id);
        $this->otherVillage = Village::whereKeyNot($this->village->id)->firstOrFail();
        $this->actingAs($this->operator);
        session(['smart_village_role' => 'village', 'smart_village_role_code' => 'operator_desa', 'smart_village_user_id' => $this->operator->id]);
    }

    private function destination(?Village $village = null, string $code = 'DST-01'): TourismDestination
    {
        return app(ManageTourism::class)->saveDestination($this->operator, null, ['village_id' => ($village ?? $this->village)->id, 'tourism_category_id' => TourismCategory::first()->id, 'code' => $code, 'name' => $code === 'DST-01' ? 'Pantai Harapan' : 'Bukit Harapan', 'description' => '', 'address' => 'Dusun Bahari', 'latitude' => $code === 'DST-01' ? -5.12 : -5.30, 'longitude' => 119.41, 'operating_hours' => '08.00-17.00', 'facilities' => ['TOILET'], 'operational_status' => 'ACTIVE', 'duplicate_reason' => '']);
    }

    public function test_operator_can_record_unclassified_visits_and_cancel_with_audit(): void
    {
        $d = $this->destination();
        $visit = app(ManageTourism::class)->saveVisit($this->operator, $d, null, ['visit_date' => now('Asia/Makassar')->toDateString(), 'domestic_count' => 10, 'international_count' => 2, 'unclassified_count' => 3, 'source_type' => 'GUEST_BOOK', 'source_note' => 'Buku tamu A', 'notes' => '', 'lock_version' => 1, 'correction_reason' => '']);
        $this->assertSame(15, $visit->total());
        app(ManageTourism::class)->cancelVisit($this->operator, $visit, 1, 'Salah catat');
        $this->assertDatabaseHas('tourism_daily_visits', ['id' => $visit->id, 'status' => 'CANCELLED', 'domestic_count' => 10, 'lock_version' => 2]);
        $this->assertDatabaseHas('user_activity_logs', ['subject_id' => $visit->id, 'action' => 'TOURISM_VISIT_CANCELLED', 'village_id' => $this->village->id]);
    }

    public function test_cross_village_mutation_is_rejected(): void
    {
        $foreign = TourismDestination::create(['village_id' => $this->otherVillage->id, 'tourism_category_id' => TourismCategory::first()->id, 'code' => 'OTHER', 'name' => 'Asing', 'address' => 'B', 'latitude' => -5, 'longitude' => 119, 'facilities' => [], 'operational_status' => 'ACTIVE', 'created_by' => $this->operator->id]);
        $this->expectException(HttpException::class);
        app(ManageTourism::class)->saveVisit($this->operator, $foreign, null, ['visit_date' => now('Asia/Makassar')->toDateString(), 'domestic_count' => 1, 'international_count' => 0, 'unclassified_count' => 0, 'source_type' => 'GUEST_BOOK', 'source_note' => 'Buku', 'notes' => '', 'lock_version' => 1, 'correction_reason' => '']);
    }

    public function test_unique_daily_record_and_database_constraints_are_enforced(): void
    {
        $d = $this->destination();
        $payload = ['tourism_destination_id' => $d->id, 'visit_date' => '2026-09-01', 'domestic_count' => 1, 'international_count' => 0, 'unclassified_count' => 0, 'status' => 'RECORDED', 'source_type' => 'GUEST_BOOK', 'source_note' => 'Buku', 'recorded_by' => $this->operator->id, 'lock_version' => 1];
        TourismDailyVisit::create($payload);
        $this->expectException(QueryException::class);
        TourismDailyVisit::create($payload);
    }

    public function test_stale_visit_correction_is_rejected(): void
    {
        $d = $this->destination();
        $visit = app(ManageTourism::class)->saveVisit($this->operator, $d, null, ['visit_date' => '2026-09-01', 'domestic_count' => 1, 'international_count' => 0, 'unclassified_count' => 0, 'source_type' => 'GUEST_BOOK', 'source_note' => 'Buku', 'notes' => '', 'lock_version' => 1, 'correction_reason' => '']);
        $visit->update(['lock_version' => 2]);
        $this->expectException(ValidationException::class);
        app(ManageTourism::class)->saveVisit($this->operator, $d, $visit, ['visit_date' => '2026-09-01', 'domestic_count' => 2, 'international_count' => 0, 'unclassified_count' => 0, 'source_type' => 'GUEST_BOOK', 'source_note' => 'Buku', 'notes' => '', 'lock_version' => 1, 'correction_reason' => 'Koreksi']);
    }

    public function test_report_and_private_media_routes_enforce_permissions(): void
    {
        $viewer = User::where('username', 'masyarakat')->firstOrFail();
        $this->actingAs($viewer);
        session(['smart_village_role' => 'citizen', 'smart_village_role_code' => 'masyarakat', 'smart_village_user_id' => $viewer->id]);
        $this->get(route('tourism.report.download', ['village_id' => $this->village->id, 'start' => '2026-09-01', 'end' => '2026-09-02']))->assertForbidden();
        $this->actingAs($this->operator);
        session(['smart_village_role' => 'village', 'smart_village_role_code' => 'operator_desa', 'smart_village_user_id' => $this->operator->id]);
        $destination = $this->destination();
        app(ManageTourism::class)->saveVisit($this->operator, $destination, null, ['visit_date' => '2026-09-01', 'domestic_count' => 2, 'international_count' => 1, 'unclassified_count' => 3, 'source_type' => 'GUEST_BOOK', 'source_note' => 'Buku tamu', 'notes' => '', 'lock_version' => 1, 'correction_reason' => '']);
        $csv = $this->get(route('tourism.report.download', ['village_id' => $this->village->id, 'start' => '2026-09-01', 'end' => '2026-09-02']))->assertOk();
        $this->assertStringContainsString('Pantai Harapan', $csv->streamedContent());
        $this->assertPdfResponse($this->get(route('tourism.report.print', ['village_id' => $this->village->id, 'start' => '2026-09-01', 'end' => '2026-09-02'])), 'laporan-pariwisata');
    }

    public function test_archived_destination_keeps_children_and_rejects_new_mutation(): void
    {
        $d = $this->destination();
        app(ManageTourism::class)->setArchived($this->operator, $d, true, 'Tidak beroperasi');
        $d->refresh();
        $this->assertTrue($d->trashed());
        $this->expectException(HttpException::class);
        app(ManageTourism::class)->saveVisit($this->operator, $d, null, ['visit_date' => '2026-09-01', 'domestic_count' => 1, 'international_count' => 0, 'unclassified_count' => 0, 'source_type' => 'GUEST_BOOK', 'source_note' => 'Buku', 'notes' => '', 'lock_version' => 1, 'correction_reason' => '']);
    }

    public function test_workspace_and_dashboard_menu_follow_canonical_flow(): void
    {
        Livewire::test(Dashboard::class)->assertSee('Pariwisata Desa')->call('showPage', 'tourism_destinations')->assertSet('activePage', 'tourism_destinations');
        Livewire::test(TourismWorkspace::class, ['section' => 'tourism_destinations'])->assertSee('Destinasi Wisata')->call('openCreate')->set('form.tourism_category_id', TourismCategory::first()->id)->set('form.code', 'DST-UI')->set('form.name', 'Air Terjun Uji')->set('form.address', 'Dusun Uji')->set('form.latitude', -5.2)->set('form.longitude', 119.5)->call('save')->assertHasNoErrors()->assertSee('Air Terjun Uji');
    }

    public function test_move_visit_is_atomic_and_links_audit_records(): void
    {
        $sourceDestination = $this->destination();
        $targetDestination = $this->destination(null, 'DST-02');
        $source = app(ManageTourism::class)->saveVisit($this->operator, $sourceDestination, null, ['visit_date' => '2026-09-01', 'domestic_count' => 5, 'international_count' => 1, 'unclassified_count' => 2, 'source_type' => 'GUEST_BOOK', 'source_note' => 'Buku', 'notes' => '', 'lock_version' => 1, 'correction_reason' => '']);
        $target = app(ManageTourism::class)->moveVisit($this->operator, $source, $targetDestination, '2026-09-02', 1, 'Salah tujuan');
        $this->assertSame('CANCELLED', $source->fresh()->status);
        $this->assertSame(8, $target->total());
        $this->assertDatabaseHas('user_activity_logs', ['action' => 'TOURISM_VISIT_MOVED_SOURCE']);
        $this->assertDatabaseHas('user_activity_logs', ['action' => 'TOURISM_VISIT_MOVED_TARGET']);
    }

    public function test_photo_is_reencoded_to_private_storage_and_authorized(): void
    {
        Storage::fake('local');
        $destination = $this->destination();
        $media = app(ManageTourismMedia::class)->upload($this->operator, $destination, UploadedFile::fake()->image('pantai.jpg', 800, 600), 'Tampak depan');
        $this->assertSame('image/webp', $media->mime_type);
        Storage::disk('local')->assertExists($media->path);
        $this->get(route('tourism.media.show', $media->uid))->assertOk()->assertHeader('content-type', 'image/webp');
    }

    public function test_database_rejects_invalid_visit_status_metadata(): void
    {
        $destination = $this->destination();
        $this->expectException(QueryException::class);
        TourismDailyVisit::create(['tourism_destination_id' => $destination->id, 'visit_date' => '2026-09-01', 'domestic_count' => 1, 'international_count' => 0, 'unclassified_count' => 0, 'status' => 'CANCELLED', 'source_type' => 'GUEST_BOOK', 'source_note' => 'Buku', 'recorded_by' => $this->operator->id, 'lock_version' => 1]);
    }

    public function test_visit_identity_cannot_be_changed_through_numeric_correction(): void
    {
        $destination = $this->destination();
        $visit = app(ManageTourism::class)->saveVisit($this->operator, $destination, null, ['visit_date' => '2026-09-01', 'domestic_count' => 1, 'international_count' => 0, 'unclassified_count' => 0, 'source_type' => 'GUEST_BOOK', 'source_note' => 'Buku', 'notes' => '', 'lock_version' => 1, 'correction_reason' => '']);
        $this->expectException(HttpException::class);
        app(ManageTourism::class)->saveVisit($this->operator, $destination, $visit, ['visit_date' => '2026-09-02', 'domestic_count' => 1, 'international_count' => 0, 'unclassified_count' => 0, 'source_type' => 'GUEST_BOOK', 'source_note' => 'Buku', 'notes' => '', 'lock_version' => 1, 'correction_reason' => 'Mencoba pindah tanggal']);
    }

    public function test_public_tourism_showcase_shows_published_active_destinations_and_protects_unpublished_media(): void
    {
        Storage::fake('local');

        $published = app(ManageTourism::class)->saveDestination($this->operator, null, [
            'village_id' => $this->village->id,
            'tourism_category_id' => TourismCategory::first()->id,
            'code' => 'DST-PUB',
            'name' => 'Pantai Publik Uji',
            'tagline' => 'Pasir putih desa',
            'description' => 'Wisata pantai terbuka untuk umum.',
            'address' => 'Dusun Pesisir',
            'latitude' => -2.14,
            'longitude' => 119.34,
            'operating_hours' => '08.00-17.00',
            'ticket_price' => 10000,
            'manager_name' => 'Pokdarwis Uji',
            'whatsapp_number' => '081234567890',
            'facilities' => ['TOILET', 'PARKING'],
            'operational_status' => 'ACTIVE',
            'is_published' => true,
            'is_featured' => true,
            'duplicate_reason' => '',
        ]);

        $unpublished = app(ManageTourism::class)->saveDestination($this->operator, null, [
            'village_id' => $this->village->id,
            'tourism_category_id' => TourismCategory::first()->id,
            'code' => 'DST-PRIV',
            'name' => 'Lokasi Internal Rahasia',
            'description' => '',
            'address' => 'Dusun Dalam',
            'latitude' => -2.19,
            'longitude' => 119.39,
            'facilities' => [],
            'operational_status' => 'ACTIVE',
            'is_published' => false,
            'duplicate_reason' => '',
        ]);

        $pubMedia = app(ManageTourismMedia::class)->upload($this->operator, $published, UploadedFile::fake()->image('pub.jpg', 640, 480), 'Foto Publik');
        $privMedia = app(ManageTourismMedia::class)->upload($this->operator, $unpublished, UploadedFile::fake()->image('priv.jpg', 640, 480), 'Foto Internal');

        auth()->logout();
        session()->flush();

        $this->get(route('tourism.showcase'))
            ->assertOk()
            ->assertSee('Pantai Publik Uji')
            ->assertSee('Rp 10.000')
            ->assertSee('wa.me')
            ->assertDontSee('Lokasi Internal Rahasia');

        $this->get(route('tourism.public-media.show', $pubMedia->uid))
            ->assertOk()
            ->assertHeader('content-type', 'image/webp');

        $this->get(route('tourism.public-media.show', $privMedia->uid))
            ->assertNotFound();
    }

    public function test_can_upload_destination_cover_photo_and_facilities_with_documentation(): void
    {
        Storage::fake('local');

        $cover = UploadedFile::fake()->image('sampul-air-terjun.jpg', 1200, 800);

        Livewire::test(TourismWorkspace::class, ['section' => 'tourism_destinations'])
            ->call('openCreate')
            ->set('form.tourism_category_id', TourismCategory::first()->id)
            ->set('form.code', 'DST-COV')
            ->set('form.name', 'Air Terjun Sampul')
            ->set('form.address', 'Dusun Sampul')
            ->set('form.latitude', -5.2)
            ->set('form.longitude', 119.5)
            ->set('form.facilities', ['HOTEL', 'PARKING'])
            ->set('coverPhoto', $cover)
            ->call('save')
            ->assertHasNoErrors();

        $destination = TourismDestination::query()->where('code', 'DST-COV')->firstOrFail();
        $this->assertNotNull($destination->cover_photo_path);
        Storage::disk('local')->assertExists($destination->cover_photo_path);

        $this->get(route('tourism.cover.show', $destination->uid))
            ->assertOk();

        $facilityDoc = UploadedFile::fake()->image('hotel-tobadak.jpg', 800, 600);

        Livewire::test(TourismWorkspace::class, ['section' => 'tourism_destinations'])
            ->call('openDetail', $destination->uid)
            ->assertSee(route('tourism.cover.show', $destination->uid))
            ->call('openCreateFacility')
            ->set('facilityCategory', 'HOTEL')
            ->set('facilityName', 'Hotel Melati Tobadak')
            ->set('facilityDistance', '500 m dari lokasi')
            ->set('facilityDescription', 'Tersedia 15 kamar dan area parkir luas.')
            ->set('facilityDocument', $facilityDoc)
            ->call('saveFacility')
            ->assertHasNoErrors()
            ->assertSee('Hotel Melati Tobadak')
            ->assertSee('500 m dari lokasi');

        $facility = \App\Models\TourismFacility::query()
            ->where('tourism_destination_id', $destination->id)
            ->firstOrFail();
        $this->assertNotNull($facility->document_path);
        Storage::disk('local')->assertExists($facility->document_path);

        $this->get(route('tourism.facility-document.show', $facility->uid))
            ->assertOk();

        // Ganti sampul langsung lewat modal Unggah / Ganti Sampul
        $newCover = UploadedFile::fake()->image('sampul-baru.jpg', 1200, 800);
        Livewire::test(TourismWorkspace::class, ['section' => 'tourism_destinations'])
            ->call('openDetail', $destination->uid)
            ->call('openCoverModal')
            ->assertSet('coverModalOpen', true)
            ->set('coverPhoto', $newCover)
            ->call('saveCoverPhoto')
            ->assertHasNoErrors()
            ->assertSet('coverModalOpen', false);
    }
}
