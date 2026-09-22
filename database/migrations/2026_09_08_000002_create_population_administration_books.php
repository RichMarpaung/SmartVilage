<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('population_book_sequences', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('village_id')->constrained()->cascadeOnDelete();
            $table->string('book_type', 32);
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('month')->default(0);
            $table->unsignedBigInteger('current_number')->default(0);
            $table->timestamps();
            $table->unique(['village_id', 'book_type', 'year', 'month'], 'population_book_sequence_unique');
        });

        Schema::create('population_register_events', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_id')->constrained()->cascadeOnDelete();
            $table->foreignId('hamlet_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('neighborhood_unit_id')->nullable()->constrained()->nullOnDelete();
            $table->nullableMorphs('source');
            $table->foreignId('resident_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('family_card_id')->nullable()->constrained()->nullOnDelete();
            $table->string('event_type', 16)->index();
            $table->date('event_date')->index();
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('month');
            $table->unsignedBigInteger('mutation_sequence')->nullable();
            $table->string('nik', 32)->nullable();
            $table->string('family_card_number', 32)->nullable();
            $table->string('full_name');
            $table->string('nickname')->nullable();
            $table->string('gender', 16);
            $table->string('citizenship', 32);
            $table->string('family_relationship', 32)->nullable();
            $table->string('birth_place')->nullable();
            $table->date('birth_date')->nullable();
            $table->text('origin_address')->nullable();
            $table->text('destination_address')->nullable();
            $table->string('death_place')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_backfilled')->default(false);
            $table->foreignId('registered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('registered_at');
            $table->timestamps();
            $table->unique(['source_type', 'source_id'], 'population_register_source_unique');
            $table->unique(['village_id', 'year', 'month', 'mutation_sequence'], 'population_mutation_sequence_unique');
            $table->index(['village_id', 'year', 'month']);
        });

        Schema::create('temporary_resident_visits', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->unsignedBigInteger('sequence');
            $table->foreignId('resident_id')->nullable()->constrained()->nullOnDelete();
            $table->string('full_name');
            $table->string('gender', 16);
            $table->string('identity_type', 24);
            $table->string('identity_number', 64);
            $table->string('birth_place')->nullable();
            $table->date('birth_date')->nullable();
            $table->unsignedTinyInteger('age_years')->nullable();
            $table->string('occupation')->nullable();
            $table->string('citizenship', 32);
            $table->string('origin_country')->nullable();
            $table->text('origin_address');
            $table->string('visit_purpose', 32);
            $table->text('visit_purpose_detail')->nullable();
            $table->string('destination_type', 24);
            $table->foreignId('visited_resident_id')->nullable()->constrained('residents')->nullOnDelete();
            $table->foreignId('institution_id')->nullable()->constrained()->nullOnDelete();
            $table->string('visited_name');
            $table->text('visited_address');
            $table->date('arrived_on');
            $table->date('departed_on')->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 16)->default('ACTIVE')->index();
            $table->text('cancellation_reason')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
            $table->unique(['village_id', 'year', 'sequence'], 'temporary_resident_sequence_unique');
            $table->index(['village_id', 'arrived_on', 'departed_on'], 'temporary_resident_visit_dates_idx');
        });

        Schema::create('population_monthly_recaps', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('month');
            $table->string('status', 16)->default('DRAFT')->index();
            $table->boolean('is_initial_baseline')->default(false);
            $table->text('notes')->nullable();
            $table->foreignId('prepared_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('prepared_at');
            $table->foreignId('finalized_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('finalized_at')->nullable();
            $table->timestamps();
            $table->unique(['village_id', 'year', 'month'], 'population_monthly_recap_unique');
        });

        Schema::create('population_monthly_recap_rows', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('population_monthly_recap_id')->constrained(indexName: 'population_recap_row_recap_fk')->cascadeOnDelete();
            $table->foreignId('hamlet_id')->nullable()->constrained()->nullOnDelete();
            $table->string('area_name_snapshot');
            foreach (['opening', 'closing'] as $phase) {
                foreach (['wna_male', 'wna_female', 'wni_male', 'wni_female', 'family_heads', 'family_members'] as $field) {
                    $table->unsignedBigInteger("{$phase}_{$field}")->default(0);
                }
            }
            foreach (['birth', 'arrival', 'death', 'departure'] as $event) {
                foreach (['wna_male', 'wna_female', 'wni_male', 'wni_female'] as $field) {
                    $table->unsignedBigInteger("{$event}_{$field}")->default(0);
                }
            }
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['population_monthly_recap_id', 'hamlet_id'], 'population_recap_area_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('population_monthly_recap_rows');
        Schema::dropIfExists('population_monthly_recaps');
        Schema::dropIfExists('temporary_resident_visits');
        Schema::dropIfExists('population_register_events');
        Schema::dropIfExists('population_book_sequences');
    }
};
