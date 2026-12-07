<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('death_registrations')) {
            Schema::table('death_registrations', function (Blueprint $table) {
                if (! Schema::hasColumn('death_registrations', 'reporter_resident_id')) {
                    $table->foreignId('reporter_resident_id')->nullable()->after('reporter_name')->constrained('residents')->nullOnDelete();
                }
                if (! Schema::hasColumn('death_registrations', 'reporter_source')) {
                    $table->string('reporter_source', 20)->default('RESIDENT')->after('reporter_relationship');
                }
                if (! Schema::hasColumn('death_registrations', 'reporter_manual_reason')) {
                    $table->string('reporter_manual_reason', 255)->nullable()->after('reporter_source');
                }
            });
        }

        if (Schema::hasTable('birth_registrations')) {
            Schema::table('birth_registrations', function (Blueprint $table) {
                if (! Schema::hasColumn('birth_registrations', 'reporter_resident_id')) {
                    $table->foreignId('reporter_resident_id')->nullable()->after('reporter_name')->constrained('residents')->nullOnDelete();
                }
                if (! Schema::hasColumn('birth_registrations', 'reporter_nik')) {
                    $table->string('reporter_nik', 32)->nullable()->after('reporter_resident_id');
                }
                if (! Schema::hasColumn('birth_registrations', 'reporter_source')) {
                    $table->string('reporter_source', 20)->default('RESIDENT')->after('reporter_relationship');
                }
                if (! Schema::hasColumn('birth_registrations', 'reporter_manual_reason')) {
                    $table->string('reporter_manual_reason', 255)->nullable()->after('reporter_source');
                }
            });
        }

        if (Schema::hasTable('movement_registrations')) {
            Schema::table('movement_registrations', function (Blueprint $table) {
                if (! Schema::hasColumn('movement_registrations', 'reporter_resident_id')) {
                    $table->foreignId('reporter_resident_id')->nullable()->after('reporter_name')->constrained('residents')->nullOnDelete();
                }
                if (! Schema::hasColumn('movement_registrations', 'reporter_source')) {
                    $table->string('reporter_source', 20)->default('RESIDENT')->after('reporter_relationship');
                }
                if (! Schema::hasColumn('movement_registrations', 'reporter_manual_reason')) {
                    $table->string('reporter_manual_reason', 255)->nullable()->after('reporter_source');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('death_registrations')) {
            Schema::table('death_registrations', function (Blueprint $table) {
                $table->dropConstrainedForeignId('reporter_resident_id');
                $table->dropColumn(['reporter_source', 'reporter_manual_reason']);
            });
        }

        if (Schema::hasTable('birth_registrations')) {
            Schema::table('birth_registrations', function (Blueprint $table) {
                $table->dropConstrainedForeignId('reporter_resident_id');
                $table->dropColumn(['reporter_nik', 'reporter_source', 'reporter_manual_reason']);
            });
        }

        if (Schema::hasTable('movement_registrations')) {
            Schema::table('movement_registrations', function (Blueprint $table) {
                $table->dropConstrainedForeignId('reporter_resident_id');
                $table->dropColumn(['reporter_source', 'reporter_manual_reason']);
            });
        }
    }
};
