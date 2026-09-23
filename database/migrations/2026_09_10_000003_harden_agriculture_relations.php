<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    private const TRIGGERS = [
        'agri_farmer_village_insert', 'agri_farmer_village_update',
        'agri_group_relation_insert', 'agri_group_relation_update',
        'agri_member_village_insert', 'agri_member_village_update',
        'agri_land_relation_insert', 'agri_land_relation_update',
        'agri_land_actor_village_insert', 'agri_land_actor_village_update',
        'agri_cultivation_village_insert', 'agri_cultivation_village_update',
        'agri_assistance_recipient_insert', 'agri_assistance_recipient_update',
    ];

    public function up(): void
    {
        Schema::table('agriculture_farmers', function (Blueprint $table): void {
            $table->string('livelihood_type', 24)->default('FARMER')->after('resident_id');
        });
        DB::table('agriculture_farmers')->where('farming_status', 'LABORER')->update(['livelihood_type' => 'FARM_LABORER']);

        Schema::table('agriculture_groups', function (Blueprint $table): void {
            $table->foreignId('village_organization_id')->nullable()->after('village_id')->unique()->constrained()->restrictOnDelete();
        });
        Schema::table('agriculture_assistance_programs', function (Blueprint $table): void {
            $table->string('distribution_unit', 24)->nullable()->after('type');
        });
        Schema::table('agriculture_cultivations', function (Blueprint $table): void {
            $table->index('agriculture_land_id', 'agri_cultivation_land_idx');
            $table->dropUnique('agri_cultivation_base_unique');
            $table->unsignedSmallInteger('cycle_number')->default(1)->after('agriculture_season_id');
            $table->unique(['agriculture_land_id', 'agriculture_commodity_id', 'agriculture_season_id', 'cycle_number'], 'agri_cultivation_cycle_unique');
        });

        Schema::create('agriculture_land_actors', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('agriculture_land_id')->constrained('agriculture_lands')->cascadeOnDelete();
            $table->foreignId('agriculture_farmer_id')->constrained('agriculture_farmers')->restrictOnDelete();
            $table->string('role', 16);
            $table->date('valid_from')->nullable();
            $table->date('valid_until')->nullable();
            $table->decimal('share_percentage', 5, 2)->nullable();
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['agriculture_land_id', 'agriculture_farmer_id', 'role'], 'agri_land_actor_unique');
            $table->index(['agriculture_land_id', 'role', 'is_active'], 'agri_land_actor_active_idx');
        });
        Schema::create('agriculture_harvests', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('agriculture_cultivation_id')->constrained('agriculture_cultivations')->cascadeOnDelete();
            $table->date('harvested_at');
            $table->decimal('quantity', 16, 3);
            $table->string('unit', 16);
            $table->string('quality_grade', 24)->nullable();
            $table->decimal('farmgate_price', 16, 2)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->index(['agriculture_cultivation_id', 'harvested_at'], 'agri_harvest_date_idx');
        });
        Schema::create('agriculture_assistance_distributions', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('agriculture_assistance_application_id')->constrained('agriculture_assistance_applications', indexName: 'agri_assistance_event_app_fk')->cascadeOnDelete();
            $table->date('distributed_at');
            $table->decimal('quantity', 14, 3);
            $table->text('notes')->nullable();
            $table->foreignId('distributed_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
        Schema::create('agriculture_assistance_events', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('agriculture_assistance_application_id')->constrained('agriculture_assistance_applications', indexName: 'agri_assistance_distribution_app_fk')->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('from_status', 16)->nullable();
            $table->string('to_status', 16);
            $table->text('notes')->nullable();
            $table->timestamp('occurred_at');
            $table->timestamps();
            $table->index(['agriculture_assistance_application_id', 'occurred_at'], 'agri_assistance_event_idx');
        });

        $this->backfillOrganizations();
        $this->backfillLandActors();
        $this->backfillHarvests();
        $this->backfillAssistanceHistory();

        Schema::table('agriculture_farmers', fn (Blueprint $table) => $table->dropColumn('farming_status'));
        Schema::table('agriculture_groups', function (Blueprint $table): void {
            $table->dropColumn(['name', 'legal_basis_number', 'established_at', 'is_active', 'notes']);
        });
        Schema::table('agriculture_lands', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('owner_farmer_id');
            $table->dropConstrainedForeignId('operator_farmer_id');
            $table->dropColumn('tenure_status');
        });
        Schema::table('agriculture_cultivations', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('village_id');
            $table->dropColumn(['harvest_date', 'harvest_quantity', 'quality_grade', 'selling_price']);
        });
        if (DB::getDriverName() === 'sqlite') {
            // SQLite membangun ulang tabel saat kolom dihapus. Lepaskan indeks pada
            // langkah tersendiri agar indeks tidak masih merujuk village_id ketika
            // operasi dropConstrainedForeignId membangun ulang tabel berikutnya.
            Schema::table('agriculture_assistance_applications', function (Blueprint $table): void {
                $table->dropIndex(['village_id', 'status']);
            });
        }
        Schema::table('agriculture_assistance_applications', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('village_id');
            $table->dropConstrainedForeignId('distributed_by');
            $table->dropColumn(['unit', 'distributed_quantity', 'distributed_at']);
            $table->index('status');
        });

        $this->createIntegrityTriggers();
    }

    private function backfillOrganizations(): void
    {
        DB::table('agriculture_groups')->orderBy('id')->each(function ($group): void {
            $organizationId = DB::table('village_organizations')->insertGetId([
                'uid' => (string) Str::ulid(), 'village_id' => $group->village_id, 'type' => 'FARMER_GROUP',
                'name' => $group->name, 'legal_basis_number' => $group->legal_basis_number,
                'established_at' => $group->established_at, 'is_active' => $group->is_active,
                'notes' => $group->notes, 'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('agriculture_groups')->where('id', $group->id)->update(['village_organization_id' => $organizationId]);
        });
    }

    private function backfillLandActors(): void
    {
        DB::table('agriculture_lands')->orderBy('id')->each(function ($land): void {
            foreach ([['farmer' => $land->owner_farmer_id, 'role' => 'OWNER'], ['farmer' => $land->operator_farmer_id, 'role' => 'OPERATOR']] as $actor) {
                if (! $actor['farmer']) {
                    continue;
                }
                DB::table('agriculture_land_actors')->insertOrIgnore([
                    'uid' => (string) Str::ulid(), 'agriculture_land_id' => $land->id, 'agriculture_farmer_id' => $actor['farmer'],
                    'role' => $actor['role'], 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        });
    }

    private function backfillHarvests(): void
    {
        DB::table('agriculture_cultivations')->whereNotNull('harvest_date')->orderBy('id')->each(function ($cultivation): void {
            DB::table('agriculture_harvests')->insert([
                'uid' => (string) Str::ulid(), 'agriculture_cultivation_id' => $cultivation->id,
                'harvested_at' => $cultivation->harvest_date, 'quantity' => $cultivation->harvest_quantity,
                'unit' => DB::table('agriculture_commodities')->where('id', $cultivation->agriculture_commodity_id)->value('harvest_unit') ?: 'kg',
                'quality_grade' => $cultivation->quality_grade, 'farmgate_price' => $cultivation->selling_price,
                'notes' => $cultivation->notes, 'recorded_by' => $cultivation->created_by, 'created_at' => now(), 'updated_at' => now(),
            ]);
        });
    }

    private function backfillAssistanceHistory(): void
    {
        DB::table('agriculture_assistance_programs')->orderBy('id')->each(function ($program): void {
            $unit = DB::table('agriculture_assistance_applications')->where('agriculture_assistance_program_id', $program->id)->value('unit') ?: 'unit';
            DB::table('agriculture_assistance_programs')->where('id', $program->id)->update(['distribution_unit' => $unit]);
        });
        DB::table('agriculture_assistance_applications')->orderBy('id')->each(function ($application): void {
            DB::table('agriculture_assistance_events')->insert([
                'uid' => (string) Str::ulid(), 'agriculture_assistance_application_id' => $application->id,
                'actor_id' => $application->submitted_by, 'from_status' => null, 'to_status' => 'SUBMITTED',
                'notes' => $application->proposal_notes, 'occurred_at' => $application->created_at ?: now(), 'created_at' => now(), 'updated_at' => now(),
            ]);
            if ($application->distributed_quantity && $application->distributed_at && $application->distributed_by) {
                DB::table('agriculture_assistance_distributions')->insert([
                    'uid' => (string) Str::ulid(), 'agriculture_assistance_application_id' => $application->id,
                    'distributed_at' => $application->distributed_at, 'quantity' => $application->distributed_quantity,
                    'distributed_by' => $application->distributed_by, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        });
    }

    private function createIntegrityTriggers(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            $checks = [
                'agri_farmer_village' => ['agriculture_farmers', 'NOT EXISTS (SELECT 1 FROM residents r WHERE r.id = NEW.resident_id AND r.village_id = NEW.village_id)'],
                'agri_group_relation' => ['agriculture_groups', "NOT EXISTS (SELECT 1 FROM village_organizations o WHERE o.id = NEW.village_organization_id AND o.village_id = NEW.village_id AND o.type = 'FARMER_GROUP') OR (NEW.chair_farmer_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM agriculture_farmers f WHERE f.id = NEW.chair_farmer_id AND f.village_id = NEW.village_id))"],
                'agri_member_village' => ['agriculture_group_members', 'NOT EXISTS (SELECT 1 FROM agriculture_groups g JOIN agriculture_farmers f ON f.id = NEW.agriculture_farmer_id WHERE g.id = NEW.agriculture_group_id AND g.village_id = f.village_id)'],
                'agri_land_relation' => ['agriculture_lands', '(NEW.village_land_parcel_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM village_land_parcels p WHERE p.id = NEW.village_land_parcel_id AND p.village_id = NEW.village_id)) OR (NEW.agriculture_group_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM agriculture_groups g WHERE g.id = NEW.agriculture_group_id AND g.village_id = NEW.village_id))'],
                'agri_land_actor_village' => ['agriculture_land_actors', 'NOT EXISTS (SELECT 1 FROM agriculture_lands l JOIN agriculture_farmers f ON f.id = NEW.agriculture_farmer_id WHERE l.id = NEW.agriculture_land_id AND l.village_id = f.village_id)'],
                'agri_cultivation_village' => ['agriculture_cultivations', 'NOT EXISTS (SELECT 1 FROM agriculture_lands l JOIN agriculture_seasons s ON s.id = NEW.agriculture_season_id WHERE l.id = NEW.agriculture_land_id AND l.village_id = s.village_id)'],
                'agri_assistance_recipient' => ['agriculture_assistance_applications', '((NEW.agriculture_farmer_id IS NULL) = (NEW.agriculture_group_id IS NULL)) OR NOT EXISTS (SELECT 1 FROM agriculture_assistance_programs p WHERE p.id = NEW.agriculture_assistance_program_id AND ((NEW.agriculture_farmer_id IS NOT NULL AND EXISTS (SELECT 1 FROM agriculture_farmers f WHERE f.id = NEW.agriculture_farmer_id AND f.village_id = p.village_id)) OR (NEW.agriculture_group_id IS NOT NULL AND EXISTS (SELECT 1 FROM agriculture_groups g WHERE g.id = NEW.agriculture_group_id AND g.village_id = p.village_id))))'],
            ];
            foreach ($checks as $name => [$table, $condition]) {
                foreach (['insert' => 'INSERT', 'update' => 'UPDATE'] as $suffix => $operation) {
                    DB::unprepared("CREATE TRIGGER {$name}_{$suffix} BEFORE {$operation} ON {$table} WHEN {$condition} BEGIN SELECT RAISE(ABORT, 'Relasi pertanian tidak konsisten'); END");
                }
            }
        }
    }

    public function down(): void
    {
        foreach (self::TRIGGERS as $trigger) {
            DB::unprepared('DROP TRIGGER IF EXISTS '.$trigger);
        }
        Schema::table('agriculture_farmers', function (Blueprint $table): void {
            $table->string('farming_status', 24)->default('OWNER');
        });
        DB::table('agriculture_farmers')->where('livelihood_type', 'FARM_LABORER')->update(['farming_status' => 'LABORER']);
        Schema::table('agriculture_farmers', fn (Blueprint $table) => $table->dropColumn('livelihood_type'));
        Schema::table('agriculture_assistance_applications', function (Blueprint $table): void {
            $table->dropIndex(['status']);
            $table->foreignId('village_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('unit', 24)->nullable();
            $table->decimal('distributed_quantity', 14, 3)->nullable();
            $table->date('distributed_at')->nullable();
            $table->foreignId('distributed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->index(['village_id', 'status']);
        });
        Schema::table('agriculture_cultivations', function (Blueprint $table): void {
            $table->foreignId('village_id')->nullable()->constrained()->restrictOnDelete();
            $table->date('harvest_date')->nullable();
            $table->decimal('harvest_quantity', 16, 3)->nullable();
            $table->string('quality_grade', 24)->nullable();
            $table->decimal('selling_price', 16, 2)->nullable();
        });
        Schema::table('agriculture_lands', function (Blueprint $table): void {
            $table->foreignId('owner_farmer_id')->nullable()->constrained('agriculture_farmers')->nullOnDelete();
            $table->foreignId('operator_farmer_id')->nullable()->constrained('agriculture_farmers')->nullOnDelete();
            $table->string('tenure_status', 24)->nullable();
        });
        Schema::table('agriculture_groups', function (Blueprint $table): void {
            $table->string('name')->nullable();
            $table->string('legal_basis_number')->nullable();
            $table->date('established_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->dropConstrainedForeignId('village_organization_id');
        });
        Schema::table('agriculture_assistance_programs', fn (Blueprint $table) => $table->dropColumn('distribution_unit'));
        Schema::table('agriculture_cultivations', function (Blueprint $table): void {
            $table->dropUnique('agri_cultivation_cycle_unique');
            $table->dropColumn('cycle_number');
            $table->unique(['agriculture_land_id', 'agriculture_commodity_id', 'agriculture_season_id'], 'agri_cultivation_base_unique');
            $table->dropIndex('agri_cultivation_land_idx');
        });
        Schema::dropIfExists('agriculture_assistance_events');
        Schema::dropIfExists('agriculture_assistance_distributions');
        Schema::dropIfExists('agriculture_harvests');
        Schema::dropIfExists('agriculture_land_actors');
    }
};
