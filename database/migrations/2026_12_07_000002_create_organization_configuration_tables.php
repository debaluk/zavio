<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Composite target key guarantees a BU belongs to the same Entity
        // when a dependent record stores both organization identifiers.
        Schema::table('business_units', function (Blueprint $table) {
            $table->unique(
                ['tenant_id', 'entity_id', 'id'],
                'business_units_tenant_entity_id_unique'
            );
        });

        Schema::create('warehouses', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id');
            $table->foreignUuid('business_unit_id');
            $table->string('code', 30);
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->foreign(['tenant_id', 'business_unit_id'])
                ->references(['tenant_id', 'id'])->on('business_units')
                ->cascadeOnDelete();

            $table->unique(['business_unit_id', 'code']);
            $table->index(['tenant_id', 'business_unit_id', 'is_active']);
        });

        Schema::create('entity_settings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id');
            $table->foreignUuid('entity_id');
            $table->string('setting_key', 100);
            $table->jsonb('setting_value');
            $table->timestamps();

            $table->foreign(['tenant_id', 'entity_id'])
                ->references(['tenant_id', 'id'])->on('entities')
                ->cascadeOnDelete();

            $table->unique(['entity_id', 'setting_key']);
            $table->index(['tenant_id', 'entity_id']);
        });

        Schema::create('business_unit_settings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id');
            $table->foreignUuid('business_unit_id');
            $table->string('setting_key', 100);
            $table->jsonb('setting_value');
            $table->timestamps();

            $table->foreign(['tenant_id', 'business_unit_id'])
                ->references(['tenant_id', 'id'])->on('business_units')
                ->cascadeOnDelete();

            $table->unique(['business_unit_id', 'setting_key']);
            $table->index(['tenant_id', 'business_unit_id']);
        });

        Schema::create('fiscal_years', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id');
            $table->foreignUuid('entity_id');
            $table->string('code', 20);
            $table->string('name', 100);
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('status', 20)->default('draft');
            $table->timestamps();

            $table->foreign(['tenant_id', 'entity_id'])
                ->references(['tenant_id', 'id'])->on('entities')
                ->restrictOnDelete();

            $table->unique(['entity_id', 'code']);
            $table->unique(['tenant_id', 'entity_id', 'id']);
            $table->index(['tenant_id', 'entity_id', 'status']);
        });

        Schema::create('accounting_periods', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id');
            $table->foreignUuid('entity_id');
            $table->foreignUuid('fiscal_year_id');
            $table->unsignedSmallInteger('period_no');
            $table->string('code', 20);
            $table->string('name', 100);
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('status', 20)->default('open');
            $table->timestamp('closed_at')->nullable();
            $table->foreignUuid('closed_by')->nullable();
            $table->timestamps();

            $table->foreign(['tenant_id', 'entity_id'])
                ->references(['tenant_id', 'id'])->on('entities')
                ->restrictOnDelete();
            $table->foreign(['tenant_id', 'entity_id', 'fiscal_year_id'])
                ->references(['tenant_id', 'entity_id', 'id'])->on('fiscal_years')
                ->restrictOnDelete();
            $table->foreign('closed_by')->references('id')->on('users')->nullOnDelete();

            $table->unique(['fiscal_year_id', 'period_no']);
            $table->unique(['entity_id', 'code']);
            $table->index(['tenant_id', 'entity_id', 'status', 'starts_on']);
        });

        Schema::create('numbering_profiles', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id');
            $table->foreignUuid('entity_id');
            $table->string('document_type', 50);
            $table->string('name', 100);
            $table->string('reset_policy', 20);
            $table->string('numbering_scope', 20)->default('entity');
            $table->boolean('include_business_unit')->default(false);
            $table->string('format_pattern', 150);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->foreign(['tenant_id', 'entity_id'])
                ->references(['tenant_id', 'id'])->on('entities')
                ->cascadeOnDelete();

            $table->unique(['entity_id', 'document_type']);
            $table->unique(['tenant_id', 'entity_id', 'id']);
            $table->index(['tenant_id', 'entity_id', 'is_active']);
        });

        Schema::create('document_sequences', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id');
            $table->foreignUuid('entity_id');
            $table->foreignUuid('numbering_profile_id');
            $table->foreignUuid('business_unit_id')->nullable();
            $table->string('scope_key', 40);
            $table->string('period_key', 20);
            $table->unsignedBigInteger('last_number')->default(0);
            $table->timestamps();

            $table->foreign(['tenant_id', 'entity_id'])
                ->references(['tenant_id', 'id'])->on('entities')
                ->cascadeOnDelete();
            $table->foreign(['tenant_id', 'entity_id', 'numbering_profile_id'])
                ->references(['tenant_id', 'entity_id', 'id'])->on('numbering_profiles')
                ->cascadeOnDelete();
            $table->foreign(['tenant_id', 'entity_id', 'business_unit_id'])
                ->references(['tenant_id', 'entity_id', 'id'])->on('business_units')
                ->cascadeOnDelete();

            $table->unique(['numbering_profile_id', 'scope_key', 'period_key']);
            $table->index(['tenant_id', 'entity_id', 'period_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_sequences');
        Schema::dropIfExists('numbering_profiles');
        Schema::dropIfExists('accounting_periods');
        Schema::dropIfExists('fiscal_years');
        Schema::dropIfExists('business_unit_settings');
        Schema::dropIfExists('entity_settings');
        Schema::dropIfExists('warehouses');

        Schema::table('business_units', function (Blueprint $table) {
            $table->dropUnique('business_units_tenant_entity_id_unique');
        });
    }
};
