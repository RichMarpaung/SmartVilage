<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::rename('masyarakat', 'residents');

        Schema::table('residents', function (Blueprint $table) {
            $table->renameColumn('no_kk', 'family_card_number');
            $table->renameColumn('nama_lengkap', 'full_name');
            $table->renameColumn('foto_path', 'photo_path');
            $table->renameColumn('jenis_kelamin', 'gender');
            $table->renameColumn('tempat_lahir', 'birth_place');
            $table->renameColumn('tanggal_lahir', 'birth_date');
            $table->renameColumn('agama', 'religion');
            $table->renameColumn('status_perkawinan', 'marital_status');
            $table->renameColumn('pekerjaan', 'occupation');
            $table->renameColumn('pendidikan', 'education');
            $table->renameColumn('alamat', 'current_address');
            $table->renameColumn('status_penduduk', 'resident_status');
            $table->renameColumn('nama_ayah', 'father_name');
            $table->renameColumn('nama_ibu', 'mother_name');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->renameColumn('masyarakat_id', 'resident_id');
        });

        Schema::table('residents', function (Blueprint $table) {
            $table->string('blood_type', 8)->nullable()->after('gender');
            $table->string('citizenship', 32)->default('INDONESIAN_CITIZEN')->after('religion');
            $table->string('family_relationship', 32)->default('OTHER')->after('marital_status');
            $table->boolean('has_disability')->default(false)->after('education');
            $table->string('disability_description')->nullable()->after('has_disability');
            $table->string('father_nik', 32)->nullable()->after('father_name');
            $table->string('mother_nik', 32)->nullable()->after('mother_name');
            $table->text('previous_address')->nullable()->after('current_address');
            $table->boolean('has_birth_certificate')->default(false);
            $table->string('birth_certificate_number')->nullable();
            $table->boolean('has_marriage_certificate')->default(false);
            $table->string('marriage_certificate_number')->nullable();
            $table->date('marriage_date')->nullable();
            $table->boolean('has_divorce_certificate')->default(false);
            $table->string('divorce_certificate_number')->nullable();
            $table->date('divorce_date')->nullable();
            $table->string('passport_number')->nullable();
            $table->date('passport_expiry_date')->nullable();
            $table->string('residence_permit_type', 16)->nullable();
            $table->string('residence_permit_number')->nullable();
            $table->date('residence_permit_expiry_date')->nullable();
            $table->string('life_status', 16)->default('ALIVE');
            $table->string('verification_status', 16)->default('VERIFIED')->index();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('source_type', 32)->default('MANUAL');
            $table->string('source_reference')->nullable();
            $table->timestamp('source_updated_at')->nullable();
            $table->foreignId('archived_by')->nullable()->constrained('users')->nullOnDelete();
            $table->softDeletes();
        });

        $this->convertLegacyCodes();

        Schema::create('population_change_requests', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('resident_id')->constrained('residents')->restrictOnDelete();
            $table->string('type', 16);
            $table->string('status', 16)->default('PENDING');
            $table->json('before_payload')->nullable();
            $table->json('proposed_payload')->nullable();
            $table->string('source_type', 32)->default('MANUAL');
            $table->string('source_reference')->nullable();
            $table->timestamp('source_updated_at')->nullable();
            $table->json('source_metadata')->nullable();
            $table->foreignId('submitted_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('review_note')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['resident_id', 'status']);
            $table->index(['status', 'type']);
            $table->index(['source_type', 'source_reference']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('population_change_requests');

        Schema::table('residents', function (Blueprint $table) {
            $table->dropConstrainedForeignId('verified_by');
            $table->dropConstrainedForeignId('archived_by');
            $table->dropIndex(['verification_status']);
            $table->dropColumn([
                'blood_type', 'citizenship', 'family_relationship', 'has_disability',
                'disability_description', 'father_nik', 'mother_nik', 'previous_address',
                'has_birth_certificate', 'birth_certificate_number', 'has_marriage_certificate',
                'marriage_certificate_number', 'marriage_date', 'has_divorce_certificate',
                'divorce_certificate_number', 'divorce_date', 'passport_number',
                'passport_expiry_date', 'residence_permit_type', 'residence_permit_number',
                'residence_permit_expiry_date', 'life_status', 'verification_status',
                'verified_at', 'source_type', 'source_reference', 'source_updated_at', 'deleted_at',
            ]);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->renameColumn('resident_id', 'masyarakat_id');
        });

        Schema::table('residents', function (Blueprint $table) {
            $table->renameColumn('family_card_number', 'no_kk');
            $table->renameColumn('full_name', 'nama_lengkap');
            $table->renameColumn('photo_path', 'foto_path');
            $table->renameColumn('gender', 'jenis_kelamin');
            $table->renameColumn('birth_place', 'tempat_lahir');
            $table->renameColumn('birth_date', 'tanggal_lahir');
            $table->renameColumn('religion', 'agama');
            $table->renameColumn('marital_status', 'status_perkawinan');
            $table->renameColumn('occupation', 'pekerjaan');
            $table->renameColumn('education', 'pendidikan');
            $table->renameColumn('current_address', 'alamat');
            $table->renameColumn('resident_status', 'status_penduduk');
            $table->renameColumn('father_name', 'nama_ayah');
            $table->renameColumn('mother_name', 'nama_ibu');
        });

        Schema::rename('residents', 'masyarakat');
    }

    private function convertLegacyCodes(): void
    {
        $mappings = [
            'gender' => ['L' => 'MALE', 'P' => 'FEMALE'],
            'religion' => [
                'Islam' => 'ISLAM', 'Kristen' => 'PROTESTANT', 'Katolik' => 'CATHOLIC',
                'Hindu' => 'HINDU', 'Buddha' => 'BUDDHIST', 'Khonghucu' => 'CONFUCIAN',
                'Kepercayaan' => 'BELIEF',
            ],
            'marital_status' => [
                'Belum Kawin' => 'SINGLE', 'Kawin' => 'MARRIED',
                'Cerai Hidup' => 'DIVORCED', 'Cerai Mati' => 'WIDOWED',
            ],
            'education' => [
                'Tidak/Belum Sekolah' => 'NONE', 'SD' => 'ELEMENTARY', 'SMP' => 'JUNIOR_HIGH',
                'SMA' => 'SENIOR_HIGH', 'Diploma' => 'DIPLOMA', 'Sarjana' => 'BACHELOR',
                'Pascasarjana' => 'POSTGRADUATE',
            ],
            'resident_status' => ['tetap' => 'PERMANENT', 'sementara' => 'TEMPORARY'],
        ];

        foreach ($mappings as $column => $values) {
            foreach ($values as $legacy => $canonical) {
                DB::table('residents')->where($column, $legacy)->update([$column => $canonical]);
            }
        }
    }
};
