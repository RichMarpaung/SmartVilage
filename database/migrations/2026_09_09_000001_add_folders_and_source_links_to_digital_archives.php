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
        Schema::create('archive_folders', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('archive_folders')->restrictOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->boolean('is_system')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['village_id', 'parent_id', 'name'], 'archive_folder_sibling_unique');
            $table->index(['village_id', 'parent_id', 'sort_order']);
        });

        Schema::table('digital_archives', function (Blueprint $table) {
            $table->foreignId('archive_folder_id')->nullable()->after('village_id')
                ->constrained('archive_folders')->nullOnDelete();
            $table->longText('base_search_text')->nullable()->after('search_text');
        });

        DB::table('digital_archives')->update(['base_search_text' => DB::raw('search_text')]);

        Schema::create('digital_archive_links', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('digital_archive_id')->constrained()->cascadeOnDelete();
            $table->string('source_type', 191);
            $table->unsignedBigInteger('source_id');
            $table->string('file_role', 48)->default('MAIN_DOCUMENT');
            $table->string('label')->nullable();
            $table->timestamps();

            $table->unique(
                ['digital_archive_id', 'source_type', 'source_id', 'file_role'],
                'digital_archive_source_role_unique',
            );
            $table->index(['source_type', 'source_id'], 'digital_archive_source_index');
        });

        $now = now();
        DB::table('digital_archives')
            ->whereNotNull('source_type')
            ->whereNotNull('source_id')
            ->orderBy('id')
            ->each(function (object $archive) use ($now): void {
                DB::table('digital_archive_links')->insertOrIgnore([
                    'uid' => (string) Str::ulid(),
                    'digital_archive_id' => $archive->id,
                    'source_type' => $archive->source_type,
                    'source_id' => $archive->source_id,
                    'file_role' => 'MAIN_DOCUMENT',
                    'label' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('digital_archive_links');
        Schema::table('digital_archives', function (Blueprint $table) {
            $table->dropConstrainedForeignId('archive_folder_id');
            $table->dropColumn('base_search_text');
        });
        Schema::dropIfExists('archive_folders');
    }
};
