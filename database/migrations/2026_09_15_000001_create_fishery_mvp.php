<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLES = [
        'fishery_assistance_events', 'fishery_assistance_distributions', 'fishery_assistance_applications', 'fishery_assistance_programs',
        'fishery_culture_harvests', 'fishery_culture_cycles', 'fishery_capture_records', 'fishery_capture_trips',
        'fishery_facility_assignments', 'fishery_facilities', 'fishery_vessel_gears', 'fishery_vessel_assignments', 'fishery_vessels',
        'fishery_group_memberships', 'fishery_groups', 'fishery_actor_activities', 'fishery_actors',
        'fishery_gear_types', 'fishery_units', 'fish_species',
    ];

    public function up(): void
    {
        Schema::create('fish_species', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->string('code', 32)->unique();
            $table->string('name');
            $table->string('local_name')->nullable();
            $table->string('category', 24);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('fishery_units', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 16)->unique();
            $table->string('name');
            $table->decimal('factor_to_kg', 16, 6);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('fishery_gear_types', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->string('code', 32)->unique();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('fishery_actors', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_id')->constrained()->restrictOnDelete();
            $table->foreignId('resident_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('experience_years')->default(0);
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['village_id', 'resident_id']);
        });
        Schema::create('fishery_actor_activities', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('fishery_actor_id')->constrained()->restrictOnDelete();
            $table->string('type', 32);
            $table->date('valid_from')->nullable();
            $table->date('valid_until')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['fishery_actor_id', 'type', 'is_active']);
        });
        Schema::create('fishery_groups', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_id')->constrained()->restrictOnDelete();
            $table->foreignId('village_organization_id')->unique()->constrained()->restrictOnDelete();
            $table->string('code', 32);
            $table->timestamps();
            $table->unique(['village_id', 'code']);
        });
        Schema::create('fishery_group_memberships', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('fishery_group_id')->constrained()->restrictOnDelete();
            $table->foreignId('fishery_actor_id')->constrained()->restrictOnDelete();
            $table->string('role', 24)->default('MEMBER');
            $table->date('valid_from')->nullable();
            $table->date('valid_until')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['fishery_group_id', 'fishery_actor_id', 'role'], 'fishery_group_member_role_idx');
        });
        Schema::create('fishery_vessels', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_id')->constrained()->restrictOnDelete();
            $table->string('code', 32);
            $table->string('registration_number')->nullable();
            $table->string('name');
            $table->string('type', 24);
            $table->decimal('gross_tonnage', 10, 2)->nullable();
            $table->string('material', 32)->nullable();
            $table->string('status', 16)->default('ACTIVE');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['village_id', 'code']);
            $table->index(['village_id', 'status']);
        });
        Schema::create('fishery_vessel_assignments', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('fishery_vessel_id')->constrained()->restrictOnDelete();
            $table->foreignId('fishery_actor_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('fishery_group_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('village_asset_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('role', 16);
            $table->date('valid_from')->nullable();
            $table->date('valid_until')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['fishery_vessel_id', 'role', 'is_active'], 'fishery_vessel_role_active_idx');
        });
        Schema::create('fishery_vessel_gears', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('fishery_vessel_id')->constrained()->restrictOnDelete();
            $table->foreignId('fishery_gear_type_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('quantity')->default(1);
            $table->timestamps();
            $table->unique(['fishery_vessel_id', 'fishery_gear_type_id'], 'fishery_vessel_gear_unique');
        });
        Schema::create('fishery_facilities', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_id')->constrained()->restrictOnDelete();
            $table->foreignId('hamlet_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('village_land_parcel_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('code', 32);
            $table->string('name');
            $table->string('type', 16);
            $table->decimal('area_sqm', 14, 2)->nullable();
            $table->decimal('capacity', 14, 3)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('status', 16)->default('ACTIVE');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['village_id', 'code']);
            $table->index(['village_id', 'type', 'status']);
        });
        Schema::create('fishery_facility_assignments', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('fishery_facility_id')->constrained()->restrictOnDelete();
            $table->foreignId('fishery_actor_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('fishery_group_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('village_asset_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('role', 16);
            $table->date('valid_from')->nullable();
            $table->date('valid_until')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['fishery_facility_id', 'role', 'is_active'], 'fishery_facility_role_active_idx');
        });
        Schema::create('fishery_capture_trips', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_id')->constrained()->restrictOnDelete();
            $table->foreignId('fishery_actor_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('fishery_group_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('fishery_vessel_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('landing_hamlet_id')->nullable()->constrained('hamlets')->restrictOnDelete();
            $table->dateTime('departed_at');
            $table->dateTime('arrived_at');
            $table->string('status', 24)->default('DRAFT');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
            $table->index(['village_id', 'status', 'arrived_at']);
        });
        Schema::create('fishery_capture_records', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('fishery_capture_trip_id')->constrained()->restrictOnDelete();
            $table->foreignId('fish_species_id')->constrained()->restrictOnDelete();
            $table->foreignId('fishery_unit_id')->constrained()->restrictOnDelete();
            $table->decimal('quantity', 16, 3);
            $table->decimal('quantity_kg', 16, 3);
            $table->decimal('farmgate_price', 16, 2)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
        Schema::create('fishery_culture_cycles', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_id')->constrained()->restrictOnDelete();
            $table->foreignId('fishery_facility_id')->constrained()->restrictOnDelete();
            $table->foreignId('fish_species_id')->constrained()->restrictOnDelete();
            $table->foreignId('fishery_actor_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('fishery_group_id')->nullable()->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('cycle_number');
            $table->date('started_at');
            $table->decimal('stocked_quantity', 16, 3)->nullable();
            $table->string('status', 16)->default('ACTIVE');
            $table->date('closed_at')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['fishery_facility_id', 'fish_species_id', 'cycle_number'], 'fishery_cycle_unique');
            $table->index(['village_id', 'status']);
        });
        Schema::create('fishery_culture_harvests', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('fishery_culture_cycle_id')->constrained()->restrictOnDelete();
            $table->foreignId('fishery_unit_id')->constrained()->restrictOnDelete();
            $table->date('harvested_at');
            $table->decimal('quantity', 16, 3);
            $table->decimal('quantity_kg', 16, 3);
            $table->decimal('farmgate_price', 16, 2)->nullable();
            $table->string('status', 24)->default('DRAFT');
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });
        Schema::create('fishery_assistance_programs', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('type', 32);
            $table->string('distribution_unit', 24);
            $table->string('period', 64);
            $table->decimal('quota', 16, 3)->nullable();
            $table->date('opens_at');
            $table->date('closes_at');
            $table->text('eligibility_notes')->nullable();
            $table->string('status', 16)->default('DRAFT');
            $table->timestamps();
        });
        Schema::create('fishery_assistance_applications', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('fishery_assistance_program_id')->constrained(indexName: 'fishery_assistance_app_program_fk')->restrictOnDelete();
            $table->foreignId('fishery_actor_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('fishery_group_id')->nullable()->constrained()->restrictOnDelete();
            $table->decimal('requested_quantity', 16, 3);
            $table->decimal('approved_quantity', 16, 3)->nullable();
            $table->text('proposal_notes')->nullable();
            $table->string('status', 32)->default('SUBMITTED');
            $table->foreignId('submitted_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->text('decision_notes')->nullable();
            $table->timestamps();
            $table->index('status');
        });
        Schema::create('fishery_assistance_distributions', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('fishery_assistance_application_id')->constrained(indexName: 'fishery_assistance_distribution_app_fk')->restrictOnDelete();
            $table->date('distributed_at');
            $table->decimal('quantity', 16, 3);
            $table->text('notes')->nullable();
            $table->foreignId('distributed_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
        Schema::create('fishery_assistance_events', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('fishery_assistance_application_id')->constrained(indexName: 'fishery_assistance_event_app_fk')->restrictOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('from_status', 32)->nullable();
            $table->string('to_status', 32);
            $table->text('notes')->nullable();
            $table->timestamp('occurred_at');
            $table->timestamps();
            $table->index(['fishery_assistance_application_id', 'occurred_at'], 'fishery_assistance_event_idx');
        });

        if (DB::getDriverName() === 'sqlite') {
            DB::unprepared('CREATE UNIQUE INDEX fishery_actor_activity_one_active ON fishery_actor_activities (fishery_actor_id, type) WHERE is_active = 1');
            DB::unprepared("CREATE UNIQUE INDEX fishery_group_one_chair ON fishery_group_memberships (fishery_group_id) WHERE role = 'CHAIR' AND is_active = 1");
            DB::unprepared('CREATE UNIQUE INDEX fishery_vessel_one_active_role ON fishery_vessel_assignments (fishery_vessel_id, role) WHERE is_active = 1');
            DB::unprepared('CREATE UNIQUE INDEX fishery_facility_one_active_role ON fishery_facility_assignments (fishery_facility_id, role) WHERE is_active = 1');
            foreach ($this->sqliteChecks() as $name => [$table, $condition]) {
                foreach (['insert' => 'INSERT', 'update' => 'UPDATE'] as $suffix => $operation) {
                    DB::unprepared("CREATE TRIGGER {$name}_{$suffix} BEFORE {$operation} ON {$table} WHEN {$condition} BEGIN SELECT RAISE(ABORT, 'Relasi perikanan tidak konsisten'); END");
                }
            }
        }
    }

    private function sqliteChecks(): array
    {
        return [
            'fishery_actor_village' => ['fishery_actors', 'NOT EXISTS (SELECT 1 FROM residents r WHERE r.id=NEW.resident_id AND r.village_id=NEW.village_id)'],
            'fishery_group_village' => ['fishery_groups', "NOT EXISTS (SELECT 1 FROM village_organizations o WHERE o.id=NEW.village_organization_id AND o.village_id=NEW.village_id AND o.type IN ('FISHER_GROUP','AQUACULTURE_GROUP'))"],
            'fishery_membership_village' => ['fishery_group_memberships', 'NOT EXISTS (SELECT 1 FROM fishery_groups g JOIN fishery_actors a ON a.id=NEW.fishery_actor_id WHERE g.id=NEW.fishery_group_id AND g.village_id=a.village_id)'],
            'fishery_vessel_assignment_target' => ['fishery_vessel_assignments', '((NEW.fishery_actor_id IS NOT NULL)+(NEW.fishery_group_id IS NOT NULL)+(NEW.village_asset_id IS NOT NULL)) != 1 OR (NEW.village_asset_id IS NOT NULL AND NEW.role != \'OWNER\') OR NOT EXISTS (SELECT 1 FROM fishery_vessels v WHERE v.id=NEW.fishery_vessel_id AND ((NEW.fishery_actor_id IS NOT NULL AND EXISTS(SELECT 1 FROM fishery_actors a WHERE a.id=NEW.fishery_actor_id AND a.village_id=v.village_id)) OR (NEW.fishery_group_id IS NOT NULL AND EXISTS(SELECT 1 FROM fishery_groups g WHERE g.id=NEW.fishery_group_id AND g.village_id=v.village_id)) OR (NEW.village_asset_id IS NOT NULL AND EXISTS(SELECT 1 FROM village_assets x WHERE x.id=NEW.village_asset_id AND x.village_id=v.village_id))))'],
            'fishery_facility_relation' => ['fishery_facilities', '(NEW.hamlet_id IS NOT NULL AND NOT EXISTS(SELECT 1 FROM hamlets h WHERE h.id=NEW.hamlet_id AND h.village_id=NEW.village_id)) OR (NEW.village_land_parcel_id IS NOT NULL AND NOT EXISTS(SELECT 1 FROM village_land_parcels p WHERE p.id=NEW.village_land_parcel_id AND p.village_id=NEW.village_id))'],
            'fishery_facility_assignment_target' => ['fishery_facility_assignments', '((NEW.fishery_actor_id IS NOT NULL)+(NEW.fishery_group_id IS NOT NULL)+(NEW.village_asset_id IS NOT NULL)) != 1 OR (NEW.village_asset_id IS NOT NULL AND NEW.role != \'OWNER\') OR NOT EXISTS (SELECT 1 FROM fishery_facilities f WHERE f.id=NEW.fishery_facility_id AND ((NEW.fishery_actor_id IS NOT NULL AND EXISTS(SELECT 1 FROM fishery_actors a WHERE a.id=NEW.fishery_actor_id AND a.village_id=f.village_id)) OR (NEW.fishery_group_id IS NOT NULL AND EXISTS(SELECT 1 FROM fishery_groups g WHERE g.id=NEW.fishery_group_id AND g.village_id=f.village_id)) OR (NEW.village_asset_id IS NOT NULL AND EXISTS(SELECT 1 FROM village_assets x WHERE x.id=NEW.village_asset_id AND x.village_id=f.village_id))))'],
            'fishery_trip_relation' => ['fishery_capture_trips', '((NEW.fishery_actor_id IS NULL)=(NEW.fishery_group_id IS NULL)) OR NOT EXISTS(SELECT 1 FROM villages v WHERE v.id=NEW.village_id AND (NEW.fishery_actor_id IS NULL OR EXISTS(SELECT 1 FROM fishery_actors a WHERE a.id=NEW.fishery_actor_id AND a.village_id=v.id)) AND (NEW.fishery_group_id IS NULL OR EXISTS(SELECT 1 FROM fishery_groups g WHERE g.id=NEW.fishery_group_id AND g.village_id=v.id)) AND (NEW.fishery_vessel_id IS NULL OR EXISTS(SELECT 1 FROM fishery_vessels s WHERE s.id=NEW.fishery_vessel_id AND s.village_id=v.id)) AND (NEW.landing_hamlet_id IS NULL OR EXISTS(SELECT 1 FROM hamlets h WHERE h.id=NEW.landing_hamlet_id AND h.village_id=v.id)))'],
            'fishery_cycle_relation' => ['fishery_culture_cycles', '((NEW.fishery_actor_id IS NULL)=(NEW.fishery_group_id IS NULL)) OR NOT EXISTS(SELECT 1 FROM fishery_facilities f WHERE f.id=NEW.fishery_facility_id AND f.village_id=NEW.village_id AND (NEW.fishery_actor_id IS NULL OR EXISTS(SELECT 1 FROM fishery_actors a WHERE a.id=NEW.fishery_actor_id AND a.village_id=NEW.village_id)) AND (NEW.fishery_group_id IS NULL OR EXISTS(SELECT 1 FROM fishery_groups g WHERE g.id=NEW.fishery_group_id AND g.village_id=NEW.village_id)))'],
            'fishery_assistance_recipient' => ['fishery_assistance_applications', '((NEW.fishery_actor_id IS NULL)=(NEW.fishery_group_id IS NULL)) OR NOT EXISTS(SELECT 1 FROM fishery_assistance_programs p WHERE p.id=NEW.fishery_assistance_program_id AND (NEW.fishery_actor_id IS NULL OR EXISTS(SELECT 1 FROM fishery_actors a WHERE a.id=NEW.fishery_actor_id AND a.village_id=p.village_id)) AND (NEW.fishery_group_id IS NULL OR EXISTS(SELECT 1 FROM fishery_groups g WHERE g.id=NEW.fishery_group_id AND g.village_id=p.village_id)))'],
        ];
    }

    public function down(): void
    {
        foreach (self::TABLES as $table) {
            Schema::dropIfExists($table);
        }
    }
};
