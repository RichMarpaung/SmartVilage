<?php

namespace Tests\Feature;

use App\Actions\ManageFamilyDecileRecord;
use App\Livewire\FamilyCards;
use App\Models\FamilyCard;
use App\Models\FamilyDecileRecord;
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

class FamilyDecileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('local');
    }

    public function test_decile_is_recorded_verified_and_shown_separately_from_missing_data(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $verifier = User::query()->where('username', 'kasi_pemerintahan')->firstOrFail();
        $card = FamilyCard::query()->firstOrFail();

        $this->actingAs($operator);
        Livewire::test(FamilyCards::class)
            ->call('openDetail', $card->uid)
            ->call('selectDetailTab', 'socioeconomic')
            ->assertSee('Belum ada catatan desil terverifikasi')
            ->call('openDecileModal')
            ->assertSeeHtml('value="10"')
            ->set('decileForm.decile', '10')
            ->set('decileForm.source_name', 'Dinas Sosial')
            ->set('decileForm.source_period', '2026 versi 3')
            ->set('decileForm.reference_number', 'REF-001')
            ->set('decileEvidence', $this->evidence())
            ->call('saveDecile')
            ->assertHasNoErrors()
            ->assertSee('Menunggu Verifikasi')
            ->assertSee('Belum ada desil terverifikasi')
            ->assertSee('Menunggu verifikasi oleh Kasi Pemerintahan atau petugas verifikasi desa yang berwenang.')
            ->assertSee('Anda mencatat data ini. Verifikasi harus dilakukan oleh petugas lain.')
            ->assertDontSee('@else')
            ->assertDontSee('Pemeriksa harus berbeda dari pencatat dan memiliki akses ke desa keluarga ini.');

        $record = FamilyDecileRecord::query()->firstOrFail();
        $this->assertSame(10, $record->decile);
        $this->assertSame('PENDING', $record->status);
        Storage::disk('local')->assertExists($record->evidence_path);
        $this->get(route('family-deciles.evidence', $record->uid))->assertOk();
        $operator->forceFill(['scope_id' => Village::query()->whereKeyNot($card->village_id)->value('id')])->save();
        $this->get(route('family-deciles.evidence', $record->uid))->assertForbidden();

        $this->actingAs($verifier);
        Livewire::test(FamilyCards::class)
            ->call('openDetail', $card->uid)
            ->call('selectDetailTab', 'socioeconomic')
            ->assertSee('Pemeriksa harus berbeda dari pencatat dan memiliki akses ke desa keluarga ini.')
            ->assertDontSee('Anda mencatat data ini.')
            ->call('openDecileReview', $record->uid)
            ->call('reviewDecile', 'VERIFY')
            ->assertHasNoErrors()
            ->assertSee('Desil terverifikasi terbaru')
            ->assertSee('Desil 10');

        $this->assertSame('VERIFIED', $record->fresh()->status);
    }

    public function test_decile_above_ten_is_rejected(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $card = FamilyCard::query()->firstOrFail();
        $this->actingAs($operator);

        $form = $this->validForm();
        $form['decile'] = 11;
        $this->expectException(ValidationException::class);
        app(ManageFamilyDecileRecord::class)->create($operator, $card, $form, $this->evidence());
    }

    public function test_record_without_evidence_is_rejected_with_a_clear_message(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $card = FamilyCard::query()->firstOrFail();
        $this->actingAs($operator);

        Livewire::test(FamilyCards::class)
            ->call('openDetail', $card->uid)
            ->call('openDecileModal')
            ->set('decileForm', $this->validForm())
            ->call('saveDecile')
            ->assertHasErrors(['decileEvidence' => 'required'])
            ->assertSee('Unggah bukti sumber dalam format PDF sebelum menyimpan catatan.');

        $this->assertDatabaseCount('family_decile_records', 0);
    }

    public function test_evidence_upload_is_validated_and_can_recover_after_invalid_file(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $card = FamilyCard::query()->firstOrFail();
        $this->actingAs($operator);

        Livewire::test(FamilyCards::class)
            ->call('openDetail', $card->uid)
            ->call('openDecileModal')
            ->set('decileEvidence', UploadedFile::fake()->image('bukti.jpg'))
            ->assertHasErrors(['decileEvidence' => 'mimes'])
            ->assertSee('Bukti sumber harus berformat PDF.')
            ->set('decileEvidence', UploadedFile::fake()->create('besar.pdf', 5121, 'application/pdf'))
            ->assertHasErrors(['decileEvidence' => 'max'])
            ->assertSee('Ukuran bukti sumber maksimal 5 MB.')
            ->set('decileEvidence', $this->evidence())
            ->assertHasNoErrors(['decileEvidence'])
            ->assertSee('Siap disimpan: bukti-desil.pdf');
    }

    public function test_out_of_scope_record_does_not_store_a_decile_number(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $verifier = User::query()->where('username', 'kasi_pemerintahan')->firstOrFail();
        $card = FamilyCard::query()->firstOrFail();
        $form = $this->validForm();
        $form['value_type'] = 'OUT_OF_SCOPE';
        $form['decile'] = '';

        $record = app(ManageFamilyDecileRecord::class)->create($operator, $card, $form, $this->evidence());

        $this->assertNull($record->decile);
        $this->assertSame('OUT_OF_SCOPE', $record->value_type);
        app(ManageFamilyDecileRecord::class)->review($verifier, $record, 'VERIFY');

        $this->actingAs($verifier);
        Livewire::test(FamilyCards::class)->call('openDetail', $card->uid)->call('selectDetailTab', 'socioeconomic')
            ->assertSee('Di luar cakupan 1–10');
    }

    public function test_operator_cannot_verify_own_record(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $card = FamilyCard::query()->firstOrFail();
        $record = app(ManageFamilyDecileRecord::class)->create($operator, $card, $this->validForm(), $this->evidence());

        $this->actingAs($operator);
        Livewire::test(FamilyCards::class)->call('openDetail', $card->uid)->call('openDecileReview', $record->uid)->assertForbidden();
    }

    public function test_older_source_does_not_replace_newer_verified_value_and_void_restores_prior_value(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $verifier = User::query()->where('username', 'kasi_pemerintahan')->firstOrFail();
        $card = FamilyCard::query()->firstOrFail();
        $manager = app(ManageFamilyDecileRecord::class);

        $older = $this->validForm();
        $older['source_date'] = today()->subMonth()->toDateString();
        $older['decile'] = 2;
        $oldRecord = $manager->create($operator, $card, $older, $this->evidence());

        $newer = $this->validForm();
        $newer['reference_number'] = 'REF-002';
        $newer['decile'] = 4;
        $newRecord = $manager->create($operator, $card, $newer, $this->evidence());
        $manager->review($verifier, $newRecord, 'VERIFY');
        $manager->review($verifier, $oldRecord, 'VERIFY');

        $this->actingAs($verifier);
        Livewire::test(FamilyCards::class)->call('openDetail', $card->uid)->call('selectDetailTab', 'socioeconomic')
            ->assertSee('Desil 4');

        $manager->review($verifier, $newRecord, 'VOID', 'Rujukan dibatalkan oleh instansi sumber.');
        $this->assertSame('VOID', $newRecord->fresh()->status);
        $this->assertSame($oldRecord->id, $card->decileRecords()->where('status', 'VERIFIED')->orderByDesc('source_date')->orderByDesc('id')->first()->id);
    }

    public function test_operator_cannot_record_decile_for_family_in_another_village(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $homeCard = FamilyCard::query()->firstOrFail();
        $otherVillage = Village::query()->whereKeyNot($homeCard->village_id)->firstOrFail();
        $otherCard = FamilyCard::query()->create([
            'number' => '7300000000000001',
            'address' => 'Alamat uji',
            'village_id' => $otherVillage->id,
            'status' => 'ACTIVE',
        ]);

        $this->expectException(HttpException::class);
        app(ManageFamilyDecileRecord::class)->create($operator, $otherCard, $this->validForm(), $this->evidence());
    }

    private function validForm(): array
    {
        return [
            'value_type' => 'DECILE', 'decile' => 3, 'source_type' => 'DTSEN',
            'source_name' => 'Dinas Sosial', 'source_period' => '2026 versi 3',
            'reference_number' => 'REF-001', 'source_date' => today()->toDateString(),
        ];
    }

    private function evidence(): UploadedFile
    {
        return UploadedFile::fake()->create('bukti-desil.pdf', 100, 'application/pdf');
    }
}
