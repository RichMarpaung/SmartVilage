<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        $this->dropAgricultureLandTriggers();

        Schema::table('village_land_parcels', function (Blueprint $table): void {
            $table->string('parcel_number', 80)->nullable()->after('village_id');
            $table->string('field_number', 80)->nullable()->after('parcel_number');
            $table->foreignId('hamlet_id')->nullable()->after('field_number')->constrained()->nullOnDelete();
            $table->foreignId('community_unit_id')->nullable()->after('hamlet_id')->constrained()->nullOnDelete();
            $table->foreignId('neighborhood_unit_id')->nullable()->after('community_unit_id')->constrained()->nullOnDelete();
            $table->text('location_text')->nullable()->after('hamlet_id');
            $table->string('certification_status', 24)->default('UNKNOWN')->after('version');
            $table->string('issue_status', 24)->default('CLEAR')->after('certification_status');
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('review_notes')->nullable();
            $table->unique(['village_id', 'parcel_number'], 'land_parcel_number_unique');
            $table->index(['village_id', 'status', 'issue_status'], 'land_parcel_workflow_index');
        });
        DB::table('village_land_parcels')->orderBy('id')->each(function (object $parcel): void {
            DB::table('village_land_parcels')->where('id', $parcel->id)->update([
                'parcel_number' => sprintf('LEGACY-%d-%06d', $parcel->village_id, $parcel->id),
                'status' => 'REVISION_REQUIRED', 'review_notes' => 'Nomor sementara hasil migrasi; data wajib direkonsiliasi.',
            ]);
        });

        Schema::create('village_land_parcel_identifiers', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_land_parcel_id')->constrained()->restrictOnDelete();
            $table->foreignId('village_id')->constrained()->restrictOnDelete();
            $table->string('type', 24);
            $table->text('value');
            $table->string('normalized_hash', 64);
            $table->string('source', 24)->default('INTERNAL');
            $table->string('current_key', 16)->nullable()->default('CURRENT');
            $table->timestamp('valid_from');
            $table->timestamp('ended_at')->nullable();
            $table->text('manual_reason')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('ended_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['village_id', 'type', 'normalized_hash', 'current_key'], 'land_identifier_current_unique');
        });

        Schema::create('village_land_parcel_ownerships', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_land_parcel_id')->constrained()->restrictOnDelete();
            $table->foreignId('village_id')->constrained()->restrictOnDelete();
            $table->string('owner_type', 28);
            $table->foreignId('resident_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('family_card_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('village_organization_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('institution_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('owner_name_snapshot');
            $table->text('external_reason')->nullable();
            $table->string('role', 24)->default('OWNER');
            $table->unsignedSmallInteger('share_basis_points')->default(10000);
            $table->foreignId('source_archive_link_id')->nullable()->constrained('digital_archive_links')->restrictOnDelete();
            $table->string('current_key', 16)->nullable()->default('CURRENT');
            $table->date('valid_from');
            $table->date('valid_until')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('ended_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('end_reason')->nullable();
            $table->timestamps();
            $table->index(['village_land_parcel_id', 'current_key'], 'land_parcel_ownership_current_idx');
        });

        Schema::create('village_land_parcel_geometries', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_land_parcel_id')->constrained()->restrictOnDelete();
            $table->foreignId('village_id')->constrained()->restrictOnDelete();
            $table->json('geojson');
            $table->decimal('centroid_latitude', 10, 7);
            $table->decimal('centroid_longitude', 10, 7);
            $table->json('bounds');
            $table->decimal('calculated_area_sqm', 15, 2);
            $table->decimal('declared_area_sqm', 15, 2)->nullable();
            $table->string('method', 24);
            $table->decimal('accuracy_meters', 10, 2)->nullable();
            $table->string('boundary_status', 24)->default('VALID');
            $table->string('overlap_status', 24)->default('NOT_CHECKED');
            $table->text('exception_reason')->nullable();
            $table->unsignedInteger('version');
            $table->boolean('is_current')->default(false);
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
            $table->unique(['village_land_parcel_id', 'version'], 'land_parcel_geometry_version_unique');
            $table->index(['village_id', 'is_current']);
        });

        Schema::create('village_land_parcel_occupancies', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_land_parcel_id')->constrained()->restrictOnDelete();
            $table->foreignId('village_id')->constrained()->restrictOnDelete();
            $table->string('occupant_type', 28);
            $table->foreignId('resident_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('family_card_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('institution_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('occupant_name_snapshot');
            $table->text('external_reason')->nullable();
            $table->string('tenure_type', 24);
            $table->foreignId('source_archive_link_id')->nullable()->constrained('digital_archive_links')->restrictOnDelete();
            $table->string('current_key', 16)->nullable()->default('CURRENT');
            $table->date('valid_from');
            $table->date('valid_until')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('ended_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('end_reason')->nullable();
            $table->timestamps();
            $table->index(['village_land_parcel_id', 'current_key'], 'land_parcel_occupancy_current_idx');
        });

        Schema::create('village_land_survey_assignments', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('hamlet_id')->nullable()->constrained()->nullOnDelete();
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->string('status', 16)->default('ACTIVE');
            $table->foreignId('assigned_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('ended_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('end_reason')->nullable();
            $table->timestamps();
            $table->index(['village_id', 'user_id', 'status']);
        });

        Schema::create('village_land_parcel_surveys', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_land_parcel_id')->constrained()->restrictOnDelete();
            $table->foreignId('assignment_id')->nullable()->constrained('village_land_survey_assignments')->restrictOnDelete();
            $table->string('survey_number', 80)->unique();
            $table->timestamp('surveyed_at');
            $table->foreignId('surveyed_by')->constrained('users')->restrictOnDelete();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->decimal('measured_area_sqm', 15, 2)->nullable();
            $table->string('method', 24);
            $table->decimal('accuracy_meters', 10, 2)->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 24)->default('DRAFT');
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('revision_reason')->nullable();
            $table->timestamps();
        });

        Schema::create('village_land_survey_media', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_land_parcel_survey_id')->constrained()->restrictOnDelete();
            $table->string('kind', 24);
            $table->string('disk', 32)->default('local');
            $table->string('path', 500);
            $table->string('original_name');
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('size_bytes');
            $table->string('checksum', 64);
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('inactive_at')->nullable();
            $table->timestamps();
            $table->index(['village_land_parcel_survey_id', 'kind', 'inactive_at'], 'land_survey_media_index');
        });

        Schema::create('village_land_legalities', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_land_parcel_id')->constrained()->restrictOnDelete();
            $table->foreignId('village_id')->constrained()->restrictOnDelete();
            $table->string('right_type', 24);
            $table->string('document_type', 24);
            $table->text('document_number');
            $table->string('normalized_number_hash', 64);
            $table->date('issued_on')->nullable();
            $table->date('expires_on')->nullable();
            $table->string('issuer')->nullable();
            $table->foreignId('digital_archive_link_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('status', 24)->default('DRAFT');
            $table->string('current_key', 16)->nullable()->default('CURRENT');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['village_id', 'document_type', 'normalized_number_hash', 'current_key'], 'land_legality_current_unique');
        });

        Schema::create('village_land_disputes', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_land_parcel_id')->constrained()->restrictOnDelete();
            $table->foreignId('village_id')->constrained()->restrictOnDelete();
            $table->string('type', 24);
            $table->text('summary');
            $table->date('started_on');
            $table->string('status', 24)->default('OPEN');
            $table->foreignId('complaint_referral_id')->nullable()->constrained()->restrictOnDelete();
            $table->text('result_summary')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['village_id', 'status']);
        });

        Schema::create('village_land_asset_links', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('village_id')->constrained()->restrictOnDelete();
            $table->foreignId('village_land_parcel_id')->constrained()->restrictOnDelete();
            $table->foreignId('village_asset_id')->constrained()->restrictOnDelete();
            $table->foreignId('linked_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('linked_at');
            $table->string('current_key', 16)->nullable()->default('CURRENT');
            $table->foreignId('ended_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('ended_at')->nullable();
            $table->text('end_reason')->nullable();
            $table->timestamps();
            $table->unique(['village_asset_id', 'current_key'], 'land_asset_current_unique');
        });

        $this->backfillOwnerships();
        $this->backfillIdentifiers();
        $this->createAgricultureLandTriggers();
    }

    private function backfillOwnerships(): void
    {
        DB::table('village_land_parcels')->orderBy('id')->each(function (object $parcel): void {
            $type = match ($parcel->owner_type) {
                'INDIVIDUAL' => 'RESIDENT', 'LEGAL_ENTITY' => 'INSTITUTION', default => $parcel->owner_type
            };
            DB::table('village_land_parcel_ownerships')->insert([
                'uid' => (string) Str::ulid(), 'village_land_parcel_id' => $parcel->id, 'village_id' => $parcel->village_id,
                'owner_type' => $type, 'resident_id' => $parcel->resident_id, 'institution_id' => $parcel->institution_id,
                'owner_name_snapshot' => $parcel->owner_name, 'external_reason' => $parcel->external_owner_reason,
                'role' => 'OWNER', 'share_basis_points' => 10000, 'current_key' => 'CURRENT', 'valid_from' => substr((string) $parcel->created_at, 0, 10),
                'created_by' => $parcel->created_by, 'created_at' => now(), 'updated_at' => now(),
            ]);
        });
    }

    private function backfillIdentifiers(): void
    {
        DB::table('village_land_parcels')->orderBy('id')->each(function (object $parcel): void {
            foreach (['PARCEL_NUMBER' => $parcel->parcel_number, 'FIELD_NUMBER' => $parcel->field_number] as $type => $value) {
                if (blank($value)) {
                    continue;
                }
                DB::table('village_land_parcel_identifiers')->insert([
                    'uid' => (string) Str::ulid(), 'village_land_parcel_id' => $parcel->id, 'village_id' => $parcel->village_id,
                    'type' => $type, 'value' => encrypt($value), 'normalized_hash' => hash('sha256', mb_strtolower(trim((string) $value))),
                    'source' => 'INTERNAL', 'current_key' => 'CURRENT', 'valid_from' => now(), 'created_by' => $parcel->created_by,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        });
    }

    public function down(): void
    {
        $this->dropAgricultureLandTriggers();
        foreach (['village_land_asset_links', 'village_land_disputes', 'village_land_legalities', 'village_land_survey_media', 'village_land_parcel_surveys', 'village_land_survey_assignments', 'village_land_parcel_occupancies', 'village_land_parcel_geometries', 'village_land_parcel_ownerships', 'village_land_parcel_identifiers'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('village_land_parcels', function (Blueprint $table): void {
            $table->dropUnique('land_parcel_number_unique');
            $table->dropIndex('land_parcel_workflow_index');
            $table->dropConstrainedForeignId('hamlet_id');
            $table->dropConstrainedForeignId('community_unit_id');
            $table->dropConstrainedForeignId('neighborhood_unit_id');
            $table->dropConstrainedForeignId('submitted_by');
            $table->dropConstrainedForeignId('verified_by');
            $table->dropColumn(['parcel_number', 'field_number', 'location_text', 'certification_status', 'issue_status', 'submitted_at', 'verified_at', 'review_notes']);
        });
        $this->createAgricultureLandTriggers();
    }

    private function dropAgricultureLandTriggers(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            return;
        }

        DB::unprepared('DROP TRIGGER IF EXISTS agri_land_relation_insert');
        DB::unprepared('DROP TRIGGER IF EXISTS agri_land_relation_update');
        DB::unprepared('DROP TRIGGER IF EXISTS fishery_facility_relation_insert');
        DB::unprepared('DROP TRIGGER IF EXISTS fishery_facility_relation_update');
    }

    private function createAgricultureLandTriggers(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            return;
        }

        $condition = '(NEW.village_land_parcel_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM village_land_parcels p WHERE p.id = NEW.village_land_parcel_id AND p.village_id = NEW.village_id)) OR (NEW.agriculture_group_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM agriculture_groups g WHERE g.id = NEW.agriculture_group_id AND g.village_id = NEW.village_id))';
        foreach (['insert' => 'INSERT', 'update' => 'UPDATE'] as $suffix => $operation) {
            DB::unprepared("CREATE TRIGGER agri_land_relation_{$suffix} BEFORE {$operation} ON agriculture_lands WHEN {$condition} BEGIN SELECT RAISE(ABORT, 'Relasi pertanian tidak konsisten'); END");

            $fisheryCondition = '(NEW.hamlet_id IS NOT NULL AND NOT EXISTS(SELECT 1 FROM hamlets h WHERE h.id=NEW.hamlet_id AND h.village_id=NEW.village_id)) OR (NEW.village_land_parcel_id IS NOT NULL AND NOT EXISTS(SELECT 1 FROM village_land_parcels p WHERE p.id=NEW.village_land_parcel_id AND p.village_id=NEW.village_id))';
            DB::unprepared("CREATE TRIGGER fishery_facility_relation_{$suffix} BEFORE {$operation} ON fishery_facilities WHEN {$fisheryCondition} BEGIN SELECT RAISE(ABORT, 'Relasi perikanan tidak konsisten'); END");
        }
    }
};
