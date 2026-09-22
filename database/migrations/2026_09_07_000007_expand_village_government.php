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
        Schema::create('village_organizations', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_id')->constrained()->restrictOnDelete();
            $table->string('type', 32);
            $table->string('name');
            $table->string('legal_basis_number')->nullable();
            $table->date('established_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['village_id', 'type', 'name']);
        });

        Schema::table('village_official_assignments', function (Blueprint $table) {
            $hamlet = $table->foreignId('hamlet_id')->nullable()->after('position_id');
            $community = $table->foreignId('community_unit_id')->nullable()->after('hamlet_id');
            $neighborhood = $table->foreignId('neighborhood_unit_id')->nullable()->after('community_unit_id');
            $organization = $table->foreignId('village_organization_id')->nullable()->after('neighborhood_unit_id');
            if (DB::getDriverName() !== 'sqlite') {
                $hamlet->constrained()->restrictOnDelete();
                $community->constrained()->restrictOnDelete();
                $neighborhood->constrained()->restrictOnDelete();
                $organization->constrained()->restrictOnDelete();
            }
        });

        Schema::create('village_official_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('village_official_assignment_id')->constrained(indexName: 'official_doc_assignment_fk')->cascadeOnDelete();
            $table->foreignId('digital_archive_id')->constrained()->restrictOnDelete();
            $table->string('document_type', 24);
            $table->timestamps();
            $table->unique(['village_official_assignment_id', 'digital_archive_id', 'document_type'], 'official_document_unique');
        });

        Schema::create('official_access_grants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('village_official_assignment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('role_id')->constrained()->restrictOnDelete();
            $table->string('scope_type', 32);
            $table->unsignedBigInteger('scope_id');
            $table->timestamp('granted_at');
            $table->foreignId('granted_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('revoked_at')->nullable();
            $table->foreignId('revoked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['user_id', 'role_id', 'revoked_at']);
        });

        foreach ([
            ['ketua_rw', 'Ketua RW', 'VILLAGE_GOVERNMENT', 51, true],
            ['ketua_rt', 'Ketua RT', 'VILLAGE_GOVERNMENT', 52, true],
        ] as [$code, $name, $group, $order, $multiple]) {
            DB::table('positions')->updateOrInsert(['code' => $code], [
                'uid' => DB::table('positions')->where('code', $code)->value('uid') ?: (string) Str::ulid(),
                'name' => $name, 'organization_group' => $group, 'sort_order' => $order,
                'allows_multiple_holders' => $multiple, 'is_active' => true,
                'created_at' => DB::table('positions')->where('code', $code)->value('created_at') ?: now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('official_access_grants');
        Schema::dropIfExists('village_official_documents');
        Schema::table('village_official_assignments', function (Blueprint $table) {
            if (DB::getDriverName() === 'sqlite') {
                $table->dropColumn(['village_organization_id', 'neighborhood_unit_id', 'community_unit_id', 'hamlet_id']);
            } else {
                $table->dropConstrainedForeignId('village_organization_id');
                $table->dropConstrainedForeignId('neighborhood_unit_id');
                $table->dropConstrainedForeignId('community_unit_id');
                $table->dropConstrainedForeignId('hamlet_id');
            }
        });
        Schema::dropIfExists('village_organizations');
        DB::table('positions')->whereIn('code', ['ketua_rt', 'ketua_rw'])->delete();
    }
};
