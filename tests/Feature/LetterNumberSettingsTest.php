<?php

namespace Tests\Feature;

use App\Actions\IssueLetterNumber;
use App\Actions\ManageBirthRegistration;
use App\Actions\ManageDeathRegistration;
use App\Actions\ManageLetterNumberSettings;
use App\Actions\ManageMovementRegistration;
use App\Actions\ManageOutgoingLetter;
use App\Livewire\Dashboard;
use App\Livewire\LetterNumberSettings;
use App\Livewire\PublicServices;
use App\Models\BirthRegistration;
use App\Models\DeathRegistration;
use App\Models\FamilyCard;
use App\Models\MovementRegistration;
use App\Models\Resident;
use App\Models\User;
use App\Models\Village;
use App\Support\LetterWorkflow;
use App\Support\VillageLetterPresentation;
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class LetterNumberSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-10-13 11:30:00', 'Asia/Makassar'));
        $this->seed(DatabaseSeeder::class);
        Storage::fake('local');
    }

    public function test_settings_are_accessible_from_public_services_and_preview_can_be_customized(): void
    {
        $operator = $this->activate('operator_desa');
        Livewire::test(Dashboard::class)->call('showPage', 'public_service_numbers')
            ->assertSet('activePage', 'public_service_numbers')->assertSee('Pengaturan Nomor Surat');
        Livewire::test(PublicServices::class)->assertSee('Pengaturan Nomor Surat');
        Livewire::test(LetterNumberSettings::class)->assertSee('400.12')->assertSee('400.13.2')
            ->call('edit', 'sktm')->set('form.classification_code', '470')
            ->set('form.number_format', '{kode} / {nomor} / {kode_desa} / {bulan_romawi} / {tahun}')
            ->set('form.sequence_digits', 4)->assertSee('470 / 0001 / '.Village::findOrFail($operator->scope_id)->code.' / X / 2026')
            ->call('save')->assertHasNoErrors();
        $this->assertDatabaseHas('letter_number_settings', ['village_id' => $operator->scope_id, 'letter_type' => 'sktm', 'classification_code' => '470', 'sequence_digits' => 4]);
        $this->assertDatabaseHas('user_activity_logs', ['action' => 'LETTER_NUMBER_CONFIGURED', 'actor_id' => $operator->id]);
    }

    public function test_four_services_share_the_sequence_but_use_their_own_classification(): void
    {
        $operator = $this->activate('operator_desa');
        $settings = app(ManageLetterNumberSettings::class);
        $settings->setNext($operator, $operator->scope_id, ['year' => 2026, 'next_number' => 45]);
        $flow = app(ManageOutgoingLetter::class);
        $resident = Resident::where('village_id', $operator->scope_id)->where('life_status', 'ALIVE')->firstOrFail();
        $sktm = $flow->create($operator, ['letter_type' => 'SKTM', 'resident_id' => $resident->id, 'purpose' => 'Biaya sekolah', 'economic_condition' => 'Pendapatan tidak tetap', 'supporting_reference' => 'Pengantar RT nomor 1']);
        $flow->submit($operator, $sktm);
        $flow->precheck($this->activate('kasi_pemerintahan'), $sktm->fresh(), true);
        $flow->approve($this->activate('kepala_desa'), $sktm->fresh());
        $this->assertSame('400.12/045/Kec.'.$resident->village->district->name.'/X/2026', $sktm->fresh()->letter_number);

        $operator = $this->activate('operator_desa');
        $birth = BirthRegistration::create(['family_card_id' => FamilyCard::where('village_id', $operator->scope_id)->value('id'), 'registration_number' => 'KLH-TEST', 'child_name' => 'Anak Uji', 'gender' => 'MALE', 'birth_date' => '2026-10-10', 'birth_place' => 'Desa', 'reporter_name' => 'Pelapor', 'reporter_relationship' => 'FATHER', 'submitted_by' => $operator->id, 'status' => 'PENDING']);
        $death = DeathRegistration::create(['resident_id' => $resident->id, 'family_card_id' => $resident->family_card_id, 'registration_number' => 'KMT-TEST', 'death_date' => '2026-10-11', 'death_place' => 'Desa', 'cause_category' => 'OTHER', 'death_cause' => 'Sakit', 'reporter_name' => 'Pelapor', 'reporter_relationship' => 'CHILD', 'submitted_by' => $operator->id, 'status' => 'PENDING']);
        $movement = MovementRegistration::create(['resident_id' => $resident->id, 'registration_number' => 'PDH-TEST', 'movement_type' => 'DEPARTURE', 'nik' => $resident->nik, 'full_name' => $resident->full_name, 'gender' => $resident->gender, 'origin_village_id' => $operator->scope_id, 'destination_village_id' => Village::where('id', '!=', $operator->scope_id)->value('id'), 'origin_address' => 'Alamat asal', 'destination_address' => 'Alamat tujuan', 'movement_date' => '2026-10-12', 'movement_reason' => 'Pekerjaan', 'reporter_name' => 'Pelapor', 'reporter_relationship' => 'SELF', 'submitted_by' => $operator->id, 'status' => 'PENDING']);
        foreach ([[$birth, ManageBirthRegistration::class, '400.13.1/046'], [$death, ManageDeathRegistration::class, '400.13.2/047'], [$movement, ManageMovementRegistration::class, '400.13.1/048']] as [$source, $action, $prefix]) {
            $operator = $this->activate('operator_desa');
            app(LetterWorkflow::class)->start($source, $operator);
            app($action)->verify($this->activate('kasi_pemerintahan'), $source, true);
            $this->assertNull($source->fresh()->letter_number);
            app($action)->approve($this->activate('kepala_desa'), $source->fresh());
            $source->refresh();
            $this->assertSame($prefix.'/Kec.'.$resident->village->district->name.'/X/2026', $source->letter_number);
            $view = match ($source::class) {
                BirthRegistration::class => 'birth-registrations.print', DeathRegistration::class => 'death-registrations.print', default => 'movement-registrations.print'
            };
            $this->assertStringContainsString($source->letter_number, view($view, ['registration' => $source, 'presentation' => app(VillageLetterPresentation::class)->for($source)])->render());
            $number = $source->letter_number;
            app(IssueLetterNumber::class)->handle($this->activate('kepala_desa'), $source);
            $this->assertSame($number, $source->fresh()->letter_number);
        }
        $this->assertDatabaseHas('letter_number_sequences', ['village_id' => $operator->scope_id, 'type' => 'OUTGOING_LETTER', 'year' => 2026, 'current_number' => 48]);
        Livewire::test(PublicServices::class, ['section' => 'public_service_documents'])->assertSee($birth->letter_number)->assertSee($death->letter_number)->assertSee($movement->letter_number);
    }

    public function test_format_validation_rejects_unknown_tokens_and_missing_sequence_or_year(): void
    {
        $this->activate('operator_desa');
        $ui = Livewire::test(LetterNumberSettings::class)->call('edit', 'birth');
        foreach (['{kode}/{tahun}', '{kode}/{nomor}', '{nomor}/{tahun}/{tidak_ada}', '{nomor}/{tahun}/{desa'] as $format) {
            $ui->set('form.number_format', $format)->call('save')->assertHasErrors('number_format');
        }
        $ui->set('form.number_format', '{kode}/{nomor}/{tahun}')->call('save')->assertHasNoErrors();
    }

    public function test_sequence_cannot_be_rewound_and_is_independent_per_village_and_year(): void
    {
        $operator = $this->activate('operator_desa');
        $ui = Livewire::test(LetterNumberSettings::class)->call('openSequence')->set('sequenceForm.next_number', 45)->call('saveSequence')->assertHasNoErrors();
        $ui->call('openSequence')->set('sequenceForm.next_number', 44)->call('saveSequence')->assertHasErrors('next_number');
        $ui->set('sequenceForm.year', 2027)->assertSet('sequenceForm.next_number', 1)
            ->set('sequenceForm.next_number', 10)->call('saveSequence')->assertHasNoErrors();
        $this->assertDatabaseHas('letter_number_sequences', ['village_id' => $operator->scope_id, 'year' => 2026, 'type' => 'OUTGOING_LETTER', 'current_number' => 44]);
        $this->assertDatabaseHas('letter_number_sequences', ['village_id' => $operator->scope_id, 'year' => 2027, 'type' => 'OUTGOING_LETTER', 'current_number' => 9]);
        $other = Village::where('id', '!=', $operator->scope_id)->firstOrFail();
        $this->assertDatabaseMissing('letter_number_sequences', ['village_id' => $other->id]);
    }

    public function test_settings_require_permission_and_reject_other_villages(): void
    {
        $operator = $this->activate('operator_desa');
        $other = Village::where('id', '!=', $operator->scope_id)->firstOrFail();
        Livewire::test(LetterNumberSettings::class)->call('selectVillage', $other->id)->assertForbidden();
        $this->activate('kasi_pemerintahan');
        Livewire::test(LetterNumberSettings::class)->assertForbidden();
    }

    public function test_changing_format_does_not_renumber_issued_letters(): void
    {
        $operator = $this->activate('operator_desa');
        $birth = BirthRegistration::create(['family_card_id' => FamilyCard::where('village_id', $operator->scope_id)->value('id'), 'registration_number' => 'KLH-FROZEN', 'child_name' => 'Anak Uji', 'gender' => 'MALE', 'birth_date' => '2026-10-10', 'birth_place' => 'Desa', 'reporter_name' => 'Pelapor', 'reporter_relationship' => 'FATHER', 'submitted_by' => $operator->id, 'status' => 'PENDING']);
        app(LetterWorkflow::class)->start($birth, $operator);
        app(ManageBirthRegistration::class)->verify($this->activate('kasi_pemerintahan'), $birth, true);
        app(ManageBirthRegistration::class)->approve($this->activate('kepala_desa'), $birth->fresh());
        $number = $birth->fresh()->letter_number;
        app(ManageLetterNumberSettings::class)->save($this->activate('operator_desa'), $operator->scope_id, 'birth', ['classification_code' => '470', 'number_format' => '{nomor}/{kode}/{kode_desa}/{tahun}', 'sequence_digits' => 4]);
        app(IssueLetterNumber::class)->handle($this->activate('kepala_desa'), $birth);
        $this->assertSame($number, $birth->fresh()->letter_number);
        $this->assertSame('KLH-FROZEN', $birth->fresh()->registration_number);
    }

    public function test_each_village_can_use_its_own_format_without_changing_another_village(): void
    {
        $operator = $this->activate('operator_desa');
        $first = Village::findOrFail($operator->scope_id);
        $second = Village::where('id', '!=', $first->id)->firstOrFail();
        $admin = $this->activate('super_admin');
        $ui = Livewire::test(LetterNumberSettings::class)->call('selectVillage', $first->id)
            ->call('edit', 'birth')->set('form.classification_code', '470')
            ->set('form.number_format', '{nomor}/{kode}/{kode_desa}/{tahun}')->call('save')->assertHasNoErrors();
        $ui->call('selectVillage', $second->id)->call('edit', 'birth')
            ->assertSet('form.classification_code', '400.13.1')
            ->set('form.classification_code', '400.13')
            ->set('form.number_format', '{kode}/{nomor}/{desa}/{bulan}/{tahun}')->call('save')->assertHasNoErrors();
        app(ManageLetterNumberSettings::class)->setNext($admin, $second->id, ['year' => 2026, 'next_number' => 100]);
        $ui->call('selectVillage', $first->id)->call('edit', 'birth')->assertSet('form.classification_code', '470')
            ->assertSee('001/470/'.$first->code.'/2026');
        $ui->call('selectVillage', $second->id)->assertSee('400.13/100/'.$second->name.'/10/2026');
    }

    private function activate(string $code): User
    {
        $user = User::where('username', $code)->firstOrFail();
        $this->actingAs($user);
        session(['smart_village_role' => 'village', 'smart_village_role_code' => $code, 'smart_village_user_id' => $user->id]);

        return $user;
    }
}
