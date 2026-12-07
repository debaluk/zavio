<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Akun global: satu pengguna dapat menjadi anggota banyak tenant.
        Schema::create('users', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->boolean('is_platform_admin')->default(false);
            $table->boolean('is_active')->default(true);
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('tenants', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('status', 20)->default('active')->index();
            $table->string('logo_path')->nullable();
            $table->timestamps();
        });

        // Membership adalah sumber otorisasi user terhadap tenant.
        Schema::create('tenant_user', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['tenant_id', 'user_id']);
            $table->unique(['tenant_id', 'id']);
            $table->index(['user_id', 'is_active']);
        });

        Schema::create('business_types', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('code', 30)->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('entities', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('code', 30);
            $table->string('name');
            $table->string('legal_name')->nullable();
            $table->string('tax_number', 40)->nullable();
            $table->text('address')->nullable();
            $table->string('logo_path')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['tenant_id', 'code']);
            $table->unique(['tenant_id', 'id']);
        });

        Schema::create('business_units', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('entity_id');
            $table->foreignUuid('business_type_id')->constrained()->restrictOnDelete();
            $table->string('code', 30);
            $table->string('name');
            $table->text('address')->nullable();
            $table->string('logo_path')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            // Memastikan Entity yang dipilih berasal dari tenant yang sama.
            $table->foreign(['tenant_id', 'entity_id'])
                ->references(['tenant_id', 'id'])->on('entities')->cascadeOnDelete();
            $table->unique(['entity_id', 'code']);
            $table->unique(['tenant_id', 'id']);
            $table->index(['tenant_id', 'is_active']);
        });

        Schema::create('roles', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('key', 60);
            $table->text('description')->nullable();
            $table->boolean('is_system')->default(false);
            $table->timestamps();
            $table->unique(['tenant_id', 'key']);
            $table->unique(['tenant_id', 'id']);
        });

        Schema::create('permissions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('key', 100)->unique();
            $table->string('name');
            $table->string('module', 60);
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('role_permissions', function (Blueprint $table) {
            $table->foreignUuid('role_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('permission_id')->constrained()->cascadeOnDelete();
            $table->primary(['role_id', 'permission_id']);
        });

        Schema::create('tenant_user_roles', function (Blueprint $table) {
            $table->foreignUuid('tenant_id');
            $table->foreignUuid('tenant_user_id');
            $table->foreignUuid('role_id');
            // Constraint gabungan mencegah membership tenant A memakai role tenant B.
            $table->foreign(['tenant_id', 'tenant_user_id'])
                ->references(['tenant_id', 'id'])->on('tenant_user')->cascadeOnDelete();
            $table->foreign(['tenant_id', 'role_id'])
                ->references(['tenant_id', 'id'])->on('roles')->cascadeOnDelete();
            $table->primary(['tenant_user_id', 'role_id']);
        });

        // Scope organisasi opsional untuk membatasi user pada Entity atau Business Unit tertentu.
        Schema::create('tenant_user_entities', function (Blueprint $table) {
            $table->foreignUuid('tenant_id');
            $table->foreignUuid('tenant_user_id');
            $table->foreignUuid('entity_id');
            $table->foreign(['tenant_id', 'tenant_user_id'])
                ->references(['tenant_id', 'id'])->on('tenant_user')->cascadeOnDelete();
            $table->foreign(['tenant_id', 'entity_id'])
                ->references(['tenant_id', 'id'])->on('entities')->cascadeOnDelete();
            $table->primary(['tenant_user_id', 'entity_id']);
        });

        Schema::create('tenant_user_business_units', function (Blueprint $table) {
            $table->foreignUuid('tenant_id');
            $table->foreignUuid('tenant_user_id');
            $table->foreignUuid('business_unit_id');
            $table->foreign(['tenant_id', 'tenant_user_id'])
                ->references(['tenant_id', 'id'])->on('tenant_user')->cascadeOnDelete();
            $table->foreign(['tenant_id', 'business_unit_id'])
                ->references(['tenant_id', 'id'])->on('business_units')->cascadeOnDelete();
            $table->primary(['tenant_user_id', 'business_unit_id']);
        });

        // Driver database agar instalasi awal tidak membutuhkan service eksternal.
        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignUuid('user_id')->nullable()->index()->constrained()->nullOnDelete();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });

        Schema::create('cache', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->mediumText('value');
            $table->integer('expiration');
        });

        Schema::create('cache_locks', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->string('owner');
            $table->integer('expiration');
        });

        Schema::create('jobs', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('queue')->index();
            $table->longText('payload');
            $table->unsignedTinyInteger('attempts');
            $table->unsignedInteger('reserved_at')->nullable();
            $table->unsignedInteger('available_at');
            $table->unsignedInteger('created_at');
        });

        Schema::create('job_batches', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('name');
            $table->integer('total_jobs');
            $table->integer('pending_jobs');
            $table->integer('failed_jobs');
            $table->longText('failed_job_ids');
            $table->mediumText('options')->nullable();
            $table->integer('cancelled_at')->nullable();
            $table->integer('created_at');
            $table->integer('finished_at')->nullable();
        });

        Schema::create('failed_jobs', function (Blueprint $table) {
            $table->id();
            $table->string('uuid')->unique();
            $table->text('connection');
            $table->text('queue');
            $table->longText('payload');
            $table->longText('exception');
            $table->timestamp('failed_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('failed_jobs');
        Schema::dropIfExists('job_batches');
        Schema::dropIfExists('jobs');
        Schema::dropIfExists('cache_locks');
        Schema::dropIfExists('cache');
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('tenant_user_business_units');
        Schema::dropIfExists('tenant_user_entities');
        Schema::dropIfExists('tenant_user_roles');
        Schema::dropIfExists('role_permissions');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('business_units');
        Schema::dropIfExists('entities');
        Schema::dropIfExists('business_types');
        Schema::dropIfExists('tenant_user');
        Schema::dropIfExists('tenants');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');
    }
};
