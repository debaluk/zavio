<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('units_of_measure', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('code', 20)->unique();
            $table->string('name', 80);
            $table->string('symbol', 20)->nullable();
            $table->unsignedSmallInteger('decimal_places')->default(2);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('item_categories', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('parent_id')->nullable();
            $table->string('code', 30);
            $table->string('name', 120);
            $table->string('item_type', 20);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            // PostgreSQL requires the referenced composite key to be unique
            // before creating the self-referencing foreign key.
            $table->unique(['tenant_id', 'id']);
            $table->unique(['tenant_id', 'code']);

            $table->foreign(['tenant_id', 'parent_id'])
                ->references(['tenant_id', 'id'])->on('item_categories')
                ->cascadeOnDelete();
            $table->index(['tenant_id', 'parent_id', 'is_active']);
        });

        Schema::create('items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('category_id')->nullable();
            $table->foreignUuid('base_uom_id')->constrained('units_of_measure')->restrictOnDelete();
            $table->string('code', 50);
            $table->string('name', 180);
            $table->string('item_type', 20);
            $table->string('barcode', 80)->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->foreign(['tenant_id', 'category_id'])
                ->references(['tenant_id', 'id'])->on('item_categories')
                ->restrictOnDelete();

            $table->unique(['tenant_id', 'code']);
            $table->unique(['tenant_id', 'barcode']);
            $table->unique(['tenant_id', 'id']);
            $table->index(['tenant_id', 'item_type', 'is_active']);
            $table->index(['tenant_id', 'name']);
        });

        Schema::create('item_uom_conversions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id');
            $table->foreignUuid('item_id');
            $table->foreignUuid('uom_id')->constrained('units_of_measure')->restrictOnDelete();
            $table->decimal('conversion_factor', 20, 8);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->foreign(['tenant_id', 'item_id'])
                ->references(['tenant_id', 'id'])->on('items')
                ->cascadeOnDelete();

            $table->unique(['item_id', 'uom_id']);
            $table->index(['tenant_id', 'item_id', 'is_active']);
        });

        Schema::create('customers', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('code', 40);
            $table->string('name', 180);
            $table->string('tax_number', 40)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('contact_person', 120)->nullable();
            $table->text('address')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['tenant_id', 'code']);
            $table->index(['tenant_id', 'name']);
            $table->index(['tenant_id', 'tax_number']);
        });

        Schema::create('suppliers', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('code', 40);
            $table->string('name', 180);
            $table->string('tax_number', 40)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('contact_person', 120)->nullable();
            $table->text('address')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['tenant_id', 'code']);
            $table->index(['tenant_id', 'name']);
            $table->index(['tenant_id', 'tax_number']);
        });

        Schema::create('payment_methods', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('code', 30);
            $table->string('name', 100);
            $table->string('method_type', 20);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['tenant_id', 'code']);
            $table->index(['tenant_id', 'method_type', 'is_active']);
        });

        Schema::create('tax_codes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('code', 30);
            $table->string('name', 120);
            $table->string('tax_type', 30);
            $table->decimal('rate', 9, 4);
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['tenant_id', 'code']);
            $table->index(['tenant_id', 'tax_type', 'is_active', 'effective_from']);
        });

        // PostgreSQL is the production target. Keep equivalent DB checks there;
        // SQLite feature tests still validate these rules at the application layer.
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE units_of_measure ADD CONSTRAINT units_of_measure_decimal_places_check CHECK (decimal_places BETWEEN 0 AND 6)");
            DB::statement("ALTER TABLE item_categories ADD CONSTRAINT item_categories_type_check CHECK (item_type IN ('inventory', 'service', 'non_stock'))");
            DB::statement("ALTER TABLE items ADD CONSTRAINT items_type_check CHECK (item_type IN ('inventory', 'service', 'non_stock'))");
            DB::statement("ALTER TABLE payment_methods ADD CONSTRAINT payment_methods_type_check CHECK (method_type IN ('cash', 'bank', 'transfer', 'card', 'other'))");
            DB::statement("ALTER TABLE tax_codes ADD CONSTRAINT tax_codes_type_check CHECK (tax_type IN ('VAT', 'withholding', 'other'))");
            DB::statement('ALTER TABLE item_uom_conversions ADD CONSTRAINT item_uom_conversions_factor_check CHECK (conversion_factor > 0)');
            DB::statement('ALTER TABLE tax_codes ADD CONSTRAINT tax_codes_rate_check CHECK (rate >= 0 AND rate <= 100)');
            DB::statement('ALTER TABLE tax_codes ADD CONSTRAINT tax_codes_effective_dates_check CHECK (effective_to IS NULL OR effective_to >= effective_from)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tax_codes');
        Schema::dropIfExists('payment_methods');
        Schema::dropIfExists('suppliers');
        Schema::dropIfExists('customers');
        Schema::dropIfExists('item_uom_conversions');
        Schema::dropIfExists('items');
        Schema::dropIfExists('item_categories');
        Schema::dropIfExists('units_of_measure');
    }
};
