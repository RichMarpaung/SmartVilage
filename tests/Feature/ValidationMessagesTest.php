<?php

namespace Tests\Feature;

use App\Support\StuntingCatalog;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\FileUploadController;
use Tests\TestCase;

class ValidationMessagesTest extends TestCase
{
    public function test_family_member_required_messages_use_readable_indonesian_labels(): void
    {
        $validator = Validator::make([], [
            'memberForm.birth_date' => 'required|date',
            'memberForm.education' => 'required',
            'memberForm.occupation' => 'required',
        ]);

        $this->assertSame([
            'Tanggal Lahir wajib diisi.',
            'Pendidikan wajib diisi.',
            'Pekerjaan wajib diisi.',
        ], $validator->errors()->all());
    }

    public function test_date_comparisons_translate_both_fields_and_date_keywords(): void
    {
        $validator = Validator::make([
            'form' => ['letter_date' => '2026-01-02', 'received_date' => '2026-01-01'],
            'memberForm' => ['birth_date' => '2999-01-01'],
        ], [
            'form.received_date' => 'date|after_or_equal:form.letter_date',
            'memberForm.birth_date' => 'date|before_or_equal:today',
        ]);

        $this->assertSame('Tanggal diterima tidak boleh sebelum Tanggal surat.', $validator->errors()->first('form.received_date'));
        $this->assertSame('Tanggal Lahir tidak boleh melewati hari ini.', $validator->errors()->first('memberForm.birth_date'));
    }

    public function test_conditional_validation_uses_labels_instead_of_enum_codes(): void
    {
        $validator = Validator::make(['form' => ['owner_type' => 'EXTERNAL']], [
            'form.owner_name' => 'required_if:form.owner_type,EXTERNAL',
        ]);

        $this->assertSame('Nama Pemilik wajib diisi ketika Jenis pemilik adalah Pihak eksternal.', $validator->errors()->first('form.owner_name'));
    }

    public function test_repeated_rows_and_scalar_selections_have_readable_errors(): void
    {
        $validator = Validator::make([
            'productionLines' => [['quantity' => -1]],
            'splitForm' => ['member_ids' => ['invalid']],
        ], [
            'productionLines.*.quantity' => 'numeric|gt:0',
            'splitForm.member_ids.*' => 'integer',
        ]);

        $this->assertSame('Jumlah harus lebih dari 0.', $validator->errors()->first('productionLines.0.quantity'));
        $this->assertSame('Anggota harus berupa bilangan bulat.', $validator->errors()->first('splitForm.member_ids.0'));
    }

    public function test_invalid_choices_and_uploads_tell_the_user_how_to_correct_them(): void
    {
        $validator = Validator::make(['form' => ['gender' => 'INVALID']], ['form.gender' => 'in:MALE,FEMALE']);

        $this->assertSame('Pilihan Jenis Kelamin tidak tersedia. Silakan pilih kembali.', $validator->errors()->first());
        $this->assertSame('Berkas dokumen gagal diunggah. Silakan unggah ulang berkas.', Validator::make([], [])->getTranslator()->get('validation.uploaded', ['attribute' => 'Berkas dokumen']));
    }

    public function test_dynamic_stunting_fields_also_have_translated_labels(): void
    {
        $validator = Validator::make([], []);
        $labels = __('validation.attributes');

        foreach (array_keys(StuntingCatalog::KINDS) as $kind) {
            foreach (StuntingCatalog::fields($kind) as $field => $definition) {
                $this->assertContains($validator->getDisplayableAttribute('payload.'.$field), $labels, "Missing label for {$kind}: {$field}");
            }
        }
    }

    public function test_date_formats_and_identity_requirements_do_not_expose_rule_syntax(): void
    {
        $validator = Validator::make([
            'birthForm' => ['birth_time' => 'invalid'],
            'registrationForm' => ['nik' => '123'],
            'recorded_at' => 'invalid',
        ], [
            'birthForm.birth_time' => 'date_format:H:i',
            'registrationForm.nik' => 'regex:/^[0-9]{16}$/',
            'recorded_at' => 'date_format:Y-m-d',
        ]);

        $this->assertSame('Waktu Lahir harus berupa jam dan menit, misalnya 08:30.', $validator->errors()->first('birthForm.birth_time'));
        $this->assertSame('NIK harus terdiri dari 16 angka.', $validator->errors()->first('registrationForm.nik'));
        $this->assertSame('Pilih tanggal yang valid untuk Tanggal pencatatan.', $validator->errors()->first('recorded_at'));
    }

    public function test_temporary_livewire_upload_errors_do_not_show_files_array_keys(): void
    {
        try {
            app(FileUploadController::class)->validateAndStore([UploadedFile::fake()->create('terlalu-besar.pdf', 13000, 'application/pdf')], 'local');
            $this->fail('An oversized temporary upload must be rejected.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('Berkas unggahan', $exception->errors()['files.0'][0]);
            $this->assertStringNotContainsString('files.0', $exception->errors()['files.0'][0]);
        }
    }

    public function test_application_validation_fields_have_explicit_translated_labels(): void
    {
        $validator = Validator::make([], []);
        $labels = __('validation.attributes');
        $count = 0;
        $rule = '(?:required|nullable|sometimes|boolean|integer|string|array|date|numeric|file|image|present|accepted|email|url|json|date_format|regex)';
        $firstRule = '(?:\$[^\]\r\n]+?\?\s*)?[\'\"]'.$rule;
        $pattern = '/[\'\"]([\w.*]+)[\'\"]\s*=>\s*(?:\[\s*(?:'.$firstRule.'|Rule::)|[\'\"]'.$rule.'\b|\$this->\w*Rules\(\))/';

        // Audit literal rule keys across Livewire, controllers, actions, and services.
        foreach ([...File::allFiles(app_path()), ...File::allFiles(base_path('routes'))] as $file) {
            preg_match_all($pattern, $file->getContents(), $matches);

            foreach ($matches[1] as $field) {
                $attribute = str_replace('*', '0', $field);
                $label = $validator->getDisplayableAttribute($attribute);
                $this->assertContains($label, $labels, "Missing validation label for {$field} in {$file->getRelativePathname()}");
                $count++;
            }
        }

        $this->assertGreaterThan(500, $count);
    }
}
