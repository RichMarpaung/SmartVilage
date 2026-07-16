<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('provinces', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->nullable()->unique();
            $table->string('code', 16)->unique();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('regencies', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->nullable()->unique();
            $table->foreignId('province_id')->constrained()->cascadeOnDelete();
            $table->string('code', 16)->unique();
            $table->string('name');
            $table->string('type', 32)->default('kabupaten');
            $table->timestamps();
        });

        Schema::create('districts', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->nullable()->unique();
            $table->foreignId('regency_id')->constrained()->cascadeOnDelete();
            $table->string('code', 16)->unique();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('villages', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->nullable()->unique();
            $table->foreignId('district_id')->constrained()->cascadeOnDelete();
            $table->string('code', 16)->unique();
            $table->string('name');
            $table->string('type', 32)->default('desa');
            $table->timestamps();
        });

        Schema::create('hamlets', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->nullable()->unique();
            $table->foreignId('village_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->timestamps();

            $table->unique(['village_id', 'name']);
        });

        Schema::create('neighborhood_units', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->nullable()->unique();
            $table->foreignId('hamlet_id')->constrained()->cascadeOnDelete();
            $table->string('rt', 8);
            $table->string('rw', 8);
            $table->timestamps();

            $table->unique(['hamlet_id', 'rt', 'rw']);
        });

        Schema::create('positions', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->nullable()->unique();
            $table->string('code')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('institutions', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->nullable()->unique();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('type')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('system_references', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->nullable()->unique();
            $table->string('key')->unique();
            $table->string('value');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->nullable()->unique();
            $table->string('code')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->boolean('is_system')->default(true);
            $table->timestamps();
        });

        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->nullable()->unique();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('module');
            $table->string('action');
            $table->timestamps();

            $table->unique(['module', 'action']);
        });

        Schema::create('permission_role', function (Blueprint $table) {
            $table->foreignId('permission_id')->constrained()->cascadeOnDelete();
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();

            $table->primary(['permission_id', 'role_id']);
        });

        Schema::create('masyarakat', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->nullable()->unique();
            $table->string('nik', 32)->unique();
            $table->string('no_kk', 32);
            $table->string('nama_lengkap');
            $table->string('foto_path')->nullable();
            $table->string('jenis_kelamin', 16);
            $table->string('tempat_lahir');
            $table->date('tanggal_lahir');
            $table->string('agama');
            $table->string('status_perkawinan');
            $table->string('pekerjaan')->nullable();
            $table->string('pendidikan')->nullable();
            $table->text('alamat');
            $table->foreignId('village_id')->constrained()->restrictOnDelete();
            $table->foreignId('hamlet_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('neighborhood_unit_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status_penduduk')->default('tetap');
            $table->string('nama_ayah')->nullable();
            $table->string('nama_ibu')->nullable();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('masyarakat_id')->nullable()->after('id')->constrained('masyarakat')->nullOnDelete();
            $table->string('phone')->nullable()->unique()->after('email');
            $table->string('username')->nullable()->unique()->after('phone');
            $table->string('scope_type')->nullable()->after('password');
            $table->unsignedBigInteger('scope_id')->nullable()->after('scope_type');
            $table->string('avatar_path')->nullable()->after('scope_id');
            $table->boolean('is_active')->default(true)->after('avatar_path');
            $table->timestamp('last_login_at')->nullable()->after('is_active');
            $table->timestamp('phone_verified_at')->nullable()->after('email_verified_at');

            $table->index(['scope_type', 'scope_id']);
        });

        Schema::create('role_user', function (Blueprint $table) {
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            $table->primary(['role_id', 'user_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('role_user');

        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['masyarakat_id']);
            $table->dropIndex(['scope_type', 'scope_id']);
            $table->dropColumn([
                'masyarakat_id',
                'phone',
                'username',
                'scope_type',
                'scope_id',
                'avatar_path',
                'is_active',
                'last_login_at',
                'phone_verified_at',
            ]);
        });

        Schema::dropIfExists('masyarakat');
        Schema::dropIfExists('permission_role');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('system_references');
        Schema::dropIfExists('institutions');
        Schema::dropIfExists('positions');
        Schema::dropIfExists('neighborhood_units');
        Schema::dropIfExists('hamlets');
        Schema::dropIfExists('villages');
        Schema::dropIfExists('districts');
        Schema::dropIfExists('regencies');
        Schema::dropIfExists('provinces');
    }
};
