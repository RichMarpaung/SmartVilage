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
        Schema::create('village_taxpayers', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_id')->constrained()->restrictOnDelete();
            $table->string('type', 20);
            $table->foreignId('resident_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('family_card_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('umkm_business_id')->nullable()->constrained('umkm_businesses')->restrictOnDelete();
            $table->foreignId('bumdes_unit_id')->nullable()->constrained('bumdes_units')->restrictOnDelete();
            $table->string('external_name')->nullable();
            $table->text('tax_identifier')->nullable();
            $table->string('tax_identifier_hash', 64)->nullable();
            $table->text('contact_phone_override')->nullable();
            $table->text('contact_email_override')->nullable();
            $table->text('contact_override_reason')->nullable();
            $table->text('external_identity_reason')->nullable();
            $table->string('status', 16)->default('DRAFT');
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['village_id', 'type', 'status']);
            $table->unique(['village_id', 'resident_id'], 'taxpayer_village_resident_unique');
            $table->unique(['village_id', 'family_card_id'], 'taxpayer_village_family_unique');
            $table->unique(['village_id', 'umkm_business_id'], 'taxpayer_village_umkm_unique');
            $table->unique(['village_id', 'bumdes_unit_id'], 'taxpayer_village_bumdes_unique');
            $table->unique(['village_id', 'tax_identifier_hash'], 'taxpayer_village_identifier_unique');
        });

        Schema::create('village_tax_object_classifications', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('code', 64);
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('object_kind', 24);
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['village_id', 'code'], 'tax_object_classification_scope_unique');
        });

        Schema::create('village_revenue_type_object_classifications', function (Blueprint $table): void {
            $table->foreignId('revenue_type_id')->constrained('village_revenue_types', indexName: 'tax_type_classification_revenue_fk')->restrictOnDelete();
            $table->foreignId('classification_id')->constrained('village_tax_object_classifications', indexName: 'tax_type_classification_class_fk')->restrictOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->primary(['revenue_type_id', 'classification_id'], 'revenue_type_classification_primary');
        });

        Schema::create('village_tax_objects', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_id')->constrained()->restrictOnDelete();
            $table->string('object_number', 100);
            $table->foreignId('classification_id')->constrained('village_tax_object_classifications')->restrictOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->foreignId('hamlet_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('neighborhood_unit_id')->nullable()->constrained()->restrictOnDelete();
            $table->text('address_text')->nullable();
            $table->decimal('land_area_sqm', 15, 2)->nullable();
            $table->decimal('building_area_sqm', 15, 2)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->json('geojson')->nullable();
            $table->string('verification_status', 24)->default('DRAFT');
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('verification_notes')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['village_id', 'object_number']);
            $table->index(['village_id', 'classification_id', 'verification_status'], 'tax_object_scope_index');
            $table->index(['village_id', 'latitude', 'longitude'], 'tax_object_map_index');
        });

        Schema::create('village_tax_object_ownerships', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('tax_object_id')->constrained('village_tax_objects')->restrictOnDelete();
            $table->foreignId('taxpayer_id')->constrained('village_taxpayers')->restrictOnDelete();
            $table->string('ownership_role', 24);
            $table->decimal('share_percent', 5, 2)->nullable();
            $table->date('valid_from')->nullable();
            $table->date('valid_until')->nullable();
            $table->foreignId('source_archive_link_id')->nullable()->constrained('digital_archive_links')->restrictOnDelete();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->index(['tax_object_id', 'is_active']);
        });

        Schema::create('village_tax_staff_assignments', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('hamlet_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('neighborhood_unit_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('role', 16);
            $table->date('starts_at');
            $table->date('ends_at')->nullable();
            $table->string('status', 16)->default('ACTIVE');
            $table->string('reference')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->index(['village_id', 'user_id', 'status'], 'tax_staff_assignment_scope_index');
        });

        Schema::create('village_tax_surveys', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('tax_object_id')->constrained('village_tax_objects')->restrictOnDelete();
            $table->foreignId('assignment_id')->nullable()->constrained('village_tax_staff_assignments')->restrictOnDelete();
            $table->timestamp('surveyed_at');
            $table->foreignId('surveyed_by')->constrained('users')->restrictOnDelete();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->decimal('land_area_sqm', 15, 2)->nullable();
            $table->decimal('building_area_sqm', 15, 2)->nullable();
            $table->text('object_condition')->nullable();
            $table->text('observations')->nullable();
            $table->string('status', 24)->default('DRAFT');
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('revision_reason')->nullable();
            $table->timestamps();
            $table->index(['tax_object_id', 'status']);
        });

        Schema::create('village_tax_object_media', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('tax_object_id')->constrained('village_tax_objects')->restrictOnDelete();
            $table->foreignId('survey_id')->nullable()->constrained('village_tax_surveys')->restrictOnDelete();
            $table->string('kind', 24);
            $table->string('disk', 32)->default('local');
            $table->string('path', 500);
            $table->string('original_name');
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('size_bytes');
            $table->string('checksum', 64);
            $table->string('visibility', 16)->default('STAFF');
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('inactive_at')->nullable();
            $table->timestamps();
            $table->index(['tax_object_id', 'kind', 'inactive_at']);
        });

        Schema::create('village_tax_object_events', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('tax_object_id')->constrained('village_tax_objects')->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->string('action', 32);
            $table->string('from_status', 24)->nullable();
            $table->string('to_status', 24)->nullable();
            $table->text('notes')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('occurred_at')->index();
            $table->timestamps();
        });

        $this->createSourceLinks('village_tax_object_land_links', 'village_land_parcel_id', 'village_land_parcels');
        $this->createSourceLinks('village_tax_object_asset_links', 'village_asset_id', 'village_assets');
        $this->createSourceLinks('village_tax_object_umkm_links', 'umkm_business_id', 'umkm_businesses');
        $this->createSourceLinks('village_tax_object_bumdes_unit_links', 'bumdes_unit_id', 'bumdes_units');

        Schema::table('village_revenue_bills', function (Blueprint $table): void {
            $table->foreignId('taxpayer_id')->nullable()->after('family_card_id')->constrained('village_taxpayers')->restrictOnDelete();
            $table->foreignId('tax_object_id')->nullable()->after('taxpayer_id')->constrained('village_tax_objects')->restrictOnDelete();
            $table->string('source', 16)->default('INTERNAL')->after('tax_object_id');
            $table->text('calculation_basis')->nullable()->after('amount_due');
            $table->text('calculation_notes')->nullable()->after('calculation_basis');
        });
        $this->backfillLegacyBills();

        Schema::create('village_revenue_finance_mappings', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_id')->constrained()->restrictOnDelete();
            $table->foreignId('revenue_type_id')->constrained('village_revenue_types')->restrictOnDelete();
            $table->foreignId('fiscal_year_id')->constrained('finance_fiscal_years')->restrictOnDelete();
            $table->foreignId('village_budget_line_id')->constrained()->restrictOnDelete();
            $table->boolean('is_active')->default(true);
            $table->date('valid_from')->nullable();
            $table->date('valid_until')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->unique(['village_id', 'revenue_type_id', 'fiscal_year_id'], 'revenue_finance_mapping_unique');
        });

        Schema::create('village_tax_reminders', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('revenue_bill_id')->constrained('village_revenue_bills')->restrictOnDelete();
            $table->foreignId('recipient_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('channel', 16)->default('IN_APP');
            $table->timestamp('scheduled_at');
            $table->timestamp('sent_at')->nullable();
            $table->string('status', 16)->default('PENDING');
            $table->string('template', 64);
            $table->string('deduplication_key')->unique();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->index(['status', 'scheduled_at']);
        });

        Schema::create('village_tax_guides', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('type', 20);
            $table->string('title');
            $table->longText('content');
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('village_tax_announcement_links', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('village_id')->constrained()->restrictOnDelete();
            $table->foreignId('village_announcement_id')->constrained()->restrictOnDelete();
            $table->foreignId('linked_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('linked_at');
            $table->foreignId('ended_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('ended_at')->nullable();
            $table->text('end_reason')->nullable();
            $table->timestamps();
            $table->unique(['village_id', 'village_announcement_id'], 'tax_announcement_link_unique');
        });

        Schema::table('digital_archive_links', function (Blueprint $table): void {
            $table->foreignId('linked_by')->nullable()->after('label')->constrained('users')->nullOnDelete();
            $table->foreignId('ended_by')->nullable()->after('linked_by')->constrained('users')->nullOnDelete();
            $table->timestamp('ended_at')->nullable()->after('ended_by');
            $table->text('end_reason')->nullable()->after('ended_at');
        });
    }

    private function createSourceLinks(string $tableName, string $sourceColumn, string $sourceTable): void
    {
        Schema::create($tableName, function (Blueprint $table) use ($sourceColumn, $sourceTable, $tableName): void {
            $table->id();
            $table->foreignId('village_id')->constrained()->restrictOnDelete();
            $table->foreignId('tax_object_id')->constrained('village_tax_objects')->restrictOnDelete();
            $table->foreignId($sourceColumn)->constrained($sourceTable, indexName: $tableName.'_source_fk')->restrictOnDelete();
            $table->foreignId('linked_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('linked_at');
            $table->foreignId('ended_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('ended_at')->nullable();
            $table->text('end_reason')->nullable();
            $table->timestamps();
            $table->unique(['tax_object_id', $sourceColumn], $tableName.'_unique');
        });
    }

    private function backfillLegacyBills(): void
    {
        if (! DB::table('village_revenue_bills')->exists()) {
            return;
        }
        $classificationId = DB::table('village_tax_object_classifications')->insertGetId([
            'uid' => (string) Str::ulid(), 'village_id' => null, 'code' => 'LEGACY_REFERENCE',
            'name' => 'Objek Legacy Perlu Review', 'description' => 'Hasil migrasi nomor objek lama; data teknis wajib diverifikasi.',
            'object_kind' => 'OTHER', 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);

        DB::table('village_revenue_bills')->orderBy('id')->each(function (object $bill) use ($classificationId): void {
            $type = $bill->resident_id ? 'RESIDENT' : ($bill->family_card_id ? 'FAMILY' : null);
            if (! $type) {
                return;
            }
            $sourceColumn = $type === 'RESIDENT' ? 'resident_id' : 'family_card_id';
            $sourceId = $bill->{$sourceColumn};
            $taxpayerId = DB::table('village_taxpayers')->where('village_id', $bill->village_id)->where($sourceColumn, $sourceId)->value('id');
            if (! $taxpayerId) {
                $taxpayerId = DB::table('village_taxpayers')->insertGetId([
                    'uid' => (string) Str::ulid(), 'village_id' => $bill->village_id, 'type' => $type,
                    $sourceColumn => $sourceId, 'status' => 'DRAFT', 'created_by' => $bill->created_by,
                    'updated_by' => $bill->created_by, 'created_at' => $bill->created_at, 'updated_at' => $bill->updated_at,
                ]);
            }
            $objectId = null;
            if (filled($bill->object_number)) {
                $objectId = DB::table('village_tax_objects')->where('village_id', $bill->village_id)->where('object_number', $bill->object_number)->value('id');
                if (! $objectId) {
                    $objectId = DB::table('village_tax_objects')->insertGetId([
                        'uid' => (string) Str::ulid(), 'village_id' => $bill->village_id,
                        'object_number' => $bill->object_number, 'classification_id' => $classificationId,
                        'name' => 'Objek '.$bill->object_number, 'description' => 'Dibentuk dari tagihan lama; koordinat dan data teknis belum diverifikasi.',
                        'verification_status' => 'REVISION_REQUIRED', 'version' => 1,
                        'created_by' => $bill->created_by, 'updated_by' => $bill->created_by,
                        'created_at' => $bill->created_at, 'updated_at' => $bill->updated_at,
                    ]);
                }
                DB::table('village_tax_object_ownerships')->insertOrIgnore([
                    'uid' => (string) Str::ulid(), 'tax_object_id' => $objectId, 'taxpayer_id' => $taxpayerId,
                    'ownership_role' => 'RESPONSIBLE_PARTY', 'is_active' => true,
                    'created_by' => $bill->created_by, 'created_at' => $bill->created_at, 'updated_at' => $bill->updated_at,
                ]);
            }
            DB::table('village_revenue_bills')->where('id', $bill->id)->update(['taxpayer_id' => $taxpayerId, 'tax_object_id' => $objectId]);
        });
    }

    public function down(): void
    {
        Schema::table('digital_archive_links', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('ended_by');
            $table->dropConstrainedForeignId('linked_by');
            $table->dropColumn(['ended_at', 'end_reason']);
        });
        Schema::dropIfExists('village_tax_announcement_links');
        Schema::dropIfExists('village_tax_guides');
        Schema::dropIfExists('village_tax_reminders');
        Schema::dropIfExists('village_revenue_finance_mappings');
        Schema::table('village_revenue_bills', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('tax_object_id');
            $table->dropConstrainedForeignId('taxpayer_id');
            $table->dropColumn(['source', 'calculation_basis', 'calculation_notes']);
        });
        Schema::dropIfExists('village_tax_object_bumdes_unit_links');
        Schema::dropIfExists('village_tax_object_umkm_links');
        Schema::dropIfExists('village_tax_object_asset_links');
        Schema::dropIfExists('village_tax_object_land_links');
        Schema::dropIfExists('village_tax_object_events');
        Schema::dropIfExists('village_tax_object_media');
        Schema::dropIfExists('village_tax_surveys');
        Schema::dropIfExists('village_tax_staff_assignments');
        Schema::dropIfExists('village_tax_object_ownerships');
        Schema::dropIfExists('village_tax_objects');
        Schema::dropIfExists('village_revenue_type_object_classifications');
        Schema::dropIfExists('village_tax_object_classifications');
        Schema::dropIfExists('village_taxpayers');
    }
};
