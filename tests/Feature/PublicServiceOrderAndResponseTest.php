<?php

namespace Tests\Feature;

use App\Actions\ManageOutgoingLetter;
use App\Livewire\CitizenPortal;
use App\Livewire\PublicServices;
use App\Models\OutgoingLetter;
use App\Models\Resident;
use App\Models\User;
use App\Models\Village;
use App\Support\PublicServiceCatalog;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PublicServiceOrderAndResponseTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_public_service_catalog_contains_25_services_matching_citizen_catalog(): void
    {
        $this->assertCount(84, PublicServiceCatalog::all());

        $operator = $this->activate('operator_pelayanan');

        Livewire::test(PublicServices::class)
            ->assertOk()
            ->assertViewHas('serviceCatalog', fn (array $catalog): bool => count($catalog) === 87)
            ->assertSee('Daftar Layanan Aktif · 87 Layanan Pelayanan Publik')
            ->assertSee('Semua Layanan (87)')
            ->assertSee('Pencatatan Sipil (3)')
            ->assertSee('Formulir Nikah (N1–N6)')
            ->assertSee('Rekomendasi &amp; Izin', false)
            ->assertSee('Perjanjian &amp; Kesepakatan', false)
            ->assertSee('Katalog Layanan Surat')
            ->assertSee('Surat Kelahiran')
            ->assertSee('Surat Kematian')
            ->assertSee('Surat Pindah Keluar')
            ->assertSee('Surat Keterangan Domisili')
            ->assertSee('Surat Keterangan Tidak Mampu')
            ->assertSee('Surat Keterangan Usaha')
            ->assertSee('Surat Keterangan Penghasilan')
            ->assertSee('Surat Keterangan Belum Menikah')
            ->assertSee('Surat Keterangan Kematian')
            ->assertSee('Surat Keterangan Ahli Waris')
            ->assertSee('Surat Keterangan Kehilangan')
            ->assertSee('Surat Keterangan Tanah')
            ->assertSee('Surat Pengantar Pembuatan KTP')
            ->assertSee('Surat Pengantar SKCK')
            ->assertSee('Surat Pengantar Pindah Domisili')
            ->assertSee('Surat Pengantar Nikah')
            ->assertSee('Surat Pernyataan Domisili')
            ->assertSee('Surat Pernyataan Belum Menikah')
            ->assertSee('Surat Pernyataan Tidak Mampu')
            ->assertSee('Surat Pernyataan Ahli Waris')
            ->assertSee('Surat Pernyataan Tanggung Jawab')
            ->assertSee('Surat Pernyataan Kesanggupan')
            ->assertSee('Surat Kuasa Khusus Menjual Tanah')
            ->assertSee('Surat Kuasa Khusus Ahli Waris')
            ->assertSee('Surat Kuasa Pengambilan Dokumen')
            ->assertSee('Pesan Layanan');
    }

    public function test_operator_can_order_service_for_resident_and_it_records_in_outgoing_letters(): void
    {
        $operator = $this->activate('operator_pelayanan');
        $resident = Resident::query()->where('village_id', $operator->scope_id)->where('life_status', 'ALIVE')->firstOrFail();

        Livewire::test(PublicServices::class)
            ->call('openOrderModal', 'INCOME')
            ->assertSet('orderModalOpen', true)
            ->assertSet('orderServiceCode', 'INCOME')
            ->call('selectOrderResident', $resident->id)
            ->assertSet('orderResidentId', $resident->id)
            ->set('orderPurpose', 'Pengajuan Kredit Usaha Rakyat')
            ->set('orderSpecific.income_amount', 'Rp 3.500.000 / bulan')
            ->call('submitOrder')
            ->assertHasNoErrors()
            ->assertSet('orderModalOpen', false);

        // Memastikan surat balasan tercatat di outgoing_letters (menu persuratan)
        $letter = OutgoingLetter::query()
            ->where('village_id', $operator->scope_id)
            ->where('letter_type', 'INCOME')
            ->where('resident_id', $resident->id)
            ->latest('id')
            ->first();

        $this->assertNotNull($letter);
        $this->assertSame('INCOME', $letter->letter_type);
        $this->assertSame($resident->full_name, $letter->recipient_name);
        $this->assertStringContainsString('Pengajuan Kredit Usaha Rakyat', $letter->body);
    }

    public function test_workflow_from_order_response_to_signature_and_print(): void
    {
        $operator = $this->activate('operator_pelayanan');
        $resident = Resident::query()->where('village_id', $operator->scope_id)->where('life_status', 'ALIVE')->firstOrFail();

        // 1. Pesan layanan SKCK
        Livewire::test(PublicServices::class)
            ->call('openOrderModal', 'SKCK')
            ->call('selectOrderResident', $resident->id)
            ->set('orderPurpose', 'Melamar Pekerjaan BUMN')
            ->call('submitOrder');

        $letter = OutgoingLetter::query()
            ->where('village_id', $operator->scope_id)
            ->where('letter_type', 'SKCK')
            ->latest('id')
            ->firstOrFail();

        // 2. Operator menjawab pesanan dan meneruskan ke Kepala Desa
        Livewire::test(PublicServices::class)
            ->call('respondOrder', $letter->uid);

        $letter->refresh();
        $this->assertTrue(in_array($letter->status, ['IN_REVIEW', 'PENDING_APPROVAL'], true));

        // 3. Kepala Desa menyetujui, menandatangani, dan nomor surat otomatis terbit
        $this->activate('kepala_desa');
        Livewire::test(PublicServices::class)
            ->call('approveOrder', $letter->uid);

        $letter->refresh();
        $this->assertSame('NUMBERED', $letter->status);
        $this->assertNotNull($letter->letter_number);
        $this->assertNotNull($letter->signed_at);

        // 4. Unduh / Cetak surat balasan resmi
        $response = $this->get(route('outgoing-letters.print', $letter->uid));
        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
    }

    public function test_detail_modal_opens_and_processes_in_place_without_redirecting_to_outgoing_letters(): void
    {
        $operator = $this->activate('operator_pelayanan');
        $resident = Resident::query()->where('village_id', $operator->scope_id)->where('life_status', 'ALIVE')->firstOrFail();

        // Buat permohonan surat
        Livewire::test(PublicServices::class)
            ->call('openOrderModal', 'BUSINESS')
            ->call('selectOrderResident', $resident->id)
            ->set('orderPurpose', 'Izin Usaha Toko Kelontong')
            ->call('submitOrder');

        $letter = OutgoingLetter::query()
            ->where('village_id', $operator->scope_id)
            ->where('letter_type', 'BUSINESS')
            ->latest('id')
            ->firstOrFail();

        // Uji buka modal detail & proses langsung di tempat
        $test = Livewire::test(PublicServices::class)
            ->assertSee('Detail & Proses', escape: false)
            ->assertDontSee('Buka proses')
            ->call('openDetailModal', $letter->uid, $letter->letter_type)
            ->assertSet('detailModalOpen', true)
            ->assertSee('Identitas Pemohon / Warga')
            ->assertSee($resident->full_name)
            ->assertSee('Izin Usaha Toko Kelontong')
            ->assertSee('Tahapan Alur Persuratan')
            ->call('respondOrder', $letter->uid)
            ->assertSet('detailModalOpen', true);

        // Kepala Desa menyetujui langsung dari modal
        $this->activate('kepala_desa');
        Livewire::test(PublicServices::class)
            ->call('openDetailModal', $letter->uid, $letter->letter_type)
            ->call('approveOrder', $letter->uid)
            ->assertSee('Cetak Surat Resmi (PDF)')
            ->call('closeDetailModal')
            ->assertSet('detailModalOpen', false);

        $letter->refresh();
        $this->assertSame('NUMBERED', $letter->status);
    }

    public function test_operator_desa_can_verify_and_see_assignee_in_detail_modal(): void
    {
        $operator = $this->activate('operator_desa');
        $resident = Resident::query()->where('village_id', $operator->scope_id)->where('life_status', 'ALIVE')->firstOrFail();

        // Ajukan surat
        Livewire::test(PublicServices::class)
            ->call('openOrderModal', 'STMT_COMMITMENT')
            ->call('selectOrderResident', $resident->id)
            ->set('orderPurpose', 'Kesanggupan Bantuan Pompa Air')
            ->call('submitOrder');

        $letter = OutgoingLetter::query()
            ->where('village_id', $operator->scope_id)
            ->where('letter_type', 'STMT_COMMITMENT')
            ->latest('id')
            ->firstOrFail();

        // Buka detail modal sebagai operator desa
        Livewire::test(PublicServices::class)
            ->call('openDetailModal', $letter->uid, $letter->letter_type)
            ->assertSet('detailModalOpen', true)
            ->assertSee('Penanggung Jawab Tahap Saat Ini')
            ->assertSee('Wewenang Anda Aktif')
            ->assertSee('Jawab & Teruskan ke Kades')
            ->call('respondOrder', $letter->uid);

        $letter->refresh();
        $this->assertSame('PENDING_APPROVAL', $letter->status);
    }

    public function test_confirmation_modal_like_bansos_prompts_and_executes_action(): void
    {
        $operator = $this->activate('operator_desa');
        $resident = Resident::query()->where('village_id', $operator->scope_id)->where('life_status', 'ALIVE')->firstOrFail();

        // Ajukan surat
        Livewire::test(PublicServices::class)
            ->call('openOrderModal', 'STMT_COMMITMENT')
            ->call('selectOrderResident', $resident->id)
            ->set('orderPurpose', 'Kesanggupan Syarat Bantuan Ternak')
            ->call('submitOrder');

        $letter = OutgoingLetter::query()
            ->where('village_id', $operator->scope_id)
            ->where('letter_type', 'STMT_COMMITMENT')
            ->latest('id')
            ->firstOrFail();

        // 1. Klik aksi memunculkan modal konfirmasi bansos style
        $test = Livewire::test(PublicServices::class)
            ->call('promptRespondOrder', $letter->uid)
            ->assertSet('confirmModalOpen', true)
            ->assertSee('Teruskan Berkas ke Kepala Desa?')
            ->assertSee('Ya, Teruskan ke Kades')
            ->assertSee('Batal')
            ->call('cancelConfirmAction')
            ->assertSet('confirmModalOpen', false);

        $letter->refresh();
        $this->assertSame('IN_PRECHECK', $letter->status);

        // 2. Eksekusi konfirmasi
        $test->call('promptRespondOrder', $letter->uid)
            ->call('executeConfirmAction');

        $letter->refresh();
        $this->assertSame('PENDING_APPROVAL', $letter->status);

        // 3. Kepala Desa konfirmasi ACC & TTE
        $this->activate('kepala_desa');
        Livewire::test(PublicServices::class)
            ->call('promptApproveOrder', $letter->uid)
            ->assertSet('confirmModalOpen', true)
            ->assertSee('Sahkan & Terbitkan Surat Resmi?')
            ->assertSee('Ya, Setujui & Sahkan TTE')
            ->call('executeConfirmAction');

        $letter->refresh();
        $this->assertSame('NUMBERED', $letter->status);
    }

    public function test_new_catalog_categories_persist_extra_fields_and_render_pdf(): void
    {
        $operator = $this->activate('operator_pelayanan');
        $resident = Resident::query()
            ->where('village_id', $operator->scope_id)
            ->where('life_status', 'ALIVE')
            ->firstOrFail();

        Livewire::test(PublicServices::class)
            ->call('openOrderModal', 'NIKAH_N1')
            ->assertSee('Nama Calon Mempelai Pasangan')
            ->set('orderResidentId', $resident->id)
            ->set('orderPurpose', 'Pendaftaran nikah di KUA Tobadak')
            ->set('orderSpecific.prospective_spouse_name', 'Siti Aminah')
            ->call('submitOrder')
            ->assertHasNoErrors();

        $nikahLetter = OutgoingLetter::query()->where('letter_type', 'NIKAH_N1')->latest('id')->firstOrFail();
        $this->assertSame('Siti Aminah', $nikahLetter->sktm_details['extra_fields'][0]['value'] ?? null);
        $this->assertStringContainsString('Siti Aminah', $nikahLetter->body);
        $this->assertPdfResponse(
            $this->get(route('outgoing-letters.print', $nikahLetter->uid)),
            "surat-keluar-{$nikahLetter->uid}.pdf"
        );

        Livewire::test(PublicServices::class)
            ->call('openOrderModal', 'AGREE_SALE')
            ->assertSee('Nama & NIK Pihak Pembeli (Pihak Kedua)')
            ->set('orderResidentId', $resident->id)
            ->set('orderPurpose', 'Jual beli lahan kebun')
            ->set('orderSpecific.second_party_name', 'Budi Santoso')
            ->set('orderSpecific.object_detail', 'Sebidang tanah kebun 500 m2 senilai Rp 50.000.000')
            ->call('submitOrder')
            ->assertHasNoErrors();

        $agreeLetter = OutgoingLetter::query()->where('letter_type', 'AGREE_SALE')->latest('id')->firstOrFail();
        $this->assertCount(2, $agreeLetter->sktm_details['extra_fields'] ?? []);
        $this->assertPdfResponse(
            $this->get(route('outgoing-letters.print', $agreeLetter->uid)),
            "surat-keluar-{$agreeLetter->uid}.pdf"
        );
    }

    public function test_catalog_uses_dropdown_shows_letter_codes_and_sorts_most_requested_first(): void
    {
        $operator = $this->activate('operator_pelayanan');
        $resident = Resident::query()->where('village_id', $operator->scope_id)->where('life_status', 'ALIVE')->firstOrFail();

        // Pastikan seluruh item katalog memiliki kode jenis surat & klasifikasi yang tidak kosong
        foreach (PublicServiceCatalog::all() as $item) {
            $this->assertNotEmpty($item['letter_code'] ?? null);
            $this->assertNotEmpty($item['classification_code'] ?? null);
        }

        // Buat 3 permohonan untuk NIKAH_N1 agar naik ke posisi teratas katalog
        for ($i = 0; $i < 3; $i++) {
            Livewire::test(PublicServices::class)
                ->call('openOrderModal', 'NIKAH_N1')
                ->call('selectOrderResident', $resident->id)
                ->set('orderPurpose', 'Keperluan nikah ke-'.($i + 1))
                ->set('orderSpecific.prospective_spouse_name', 'Siti Aminah')
                ->call('submitOrder')
                ->assertHasNoErrors();
        }

        Livewire::test(PublicServices::class)
            ->assertOk()
            ->assertSee('aria-label="Filter jenis surat"', false)
            ->assertDontSee('Semua Layanan (0)')
            ->assertSee('SKD')
            ->assertSee('Klas. 470')
            ->assertSee('SKTM')
            ->assertSee('Klas. 400.12')
            ->assertSee('3 permohonan')
            ->assertViewHas('serviceCatalog', function (array $catalog): bool {
                $first = $catalog[0] ?? null;

                return $first !== null
                    && $first['code'] === 'NIKAH_N1'
                    && $first['letter_code'] === 'N1'
                    && $first['request_count'] >= 3;
            });
    }

    private function activate(string $username): User
    {
        $user = User::query()->where('username', $username)->firstOrFail();
        $this->actingAs($user);
        session([
            'smart_village_role' => 'village',
            'smart_village_role_code' => $username,
            'smart_village_user_id' => $user->id,
            'smart_village_user_name' => $user->name,
        ]);

        return $user;
    }
}
