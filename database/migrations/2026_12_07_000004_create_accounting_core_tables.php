<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Accounting Period needs a composite candidate key for journal references.
        Schema::table('accounting_periods', function (Blueprint $table) {
            $table->unique(
                ['tenant_id', 'entity_id', 'id'],
                'accounting_periods_tenant_entity_id_unique'
            );
        });

        Schema::create('accounts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id');
            $table->foreignUuid('entity_id');
            $table->foreignUuid('parent_id')->nullable();
            $table->string('code', 40);
            $table->string('name', 180);
            $table->string('account_type', 30);
            $table->string('normal_balance', 10);
            $table->boolean('is_postable')->default(true);
            $table->boolean('is_active')->default(true);
            $table->text('description')->nullable();
            $table->timestamps();

            $table->foreign(['tenant_id', 'entity_id'])
                ->references(['tenant_id', 'id'])->on('entities')
                ->restrictOnDelete();

            // Create the composite candidate key before self-referencing FKs
            // and before other tables reference this tenant/entity-scoped ID.
            $table->unique(['tenant_id', 'entity_id', 'id']);
            $table->unique(['entity_id', 'code']);

            $table->foreign(['tenant_id', 'entity_id', 'parent_id'])
                ->references(['tenant_id', 'entity_id', 'id'])->on('accounts')
                ->restrictOnDelete();
            $table->index(['tenant_id', 'entity_id', 'account_type', 'is_active']);
        });

        Schema::create('account_mappings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id');
            $table->foreignUuid('entity_id');
            $table->string('source_module', 40);
            $table->string('source_key', 80);
            $table->foreignUuid('account_id');
            $table->timestamps();

            $table->foreign(['tenant_id', 'entity_id'])
                ->references(['tenant_id', 'id'])->on('entities')
                ->restrictOnDelete();
            $table->foreign(['tenant_id', 'entity_id', 'account_id'])
                ->references(['tenant_id', 'entity_id', 'id'])->on('accounts')
                ->restrictOnDelete();

            $table->unique(['entity_id', 'source_module', 'source_key']);
            $table->index(['tenant_id', 'entity_id', 'account_id']);
        });

        Schema::create('journal_entries', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id');
            $table->foreignUuid('entity_id');
            $table->foreignUuid('business_unit_id')->nullable();
            $table->foreignUuid('period_id');
            $table->string('document_no', 60);
            $table->date('journal_date');
            $table->text('description')->nullable();
            $table->string('source_type', 80)->nullable();
            $table->uuid('source_id')->nullable();
            $table->string('status', 20)->default('draft');
            $table->timestamp('posted_at')->nullable();
            $table->foreignUuid('posted_by')->nullable();
            $table->foreignUuid('created_by')->nullable();
            $table->timestamps();

            $table->foreign(['tenant_id', 'entity_id'])
                ->references(['tenant_id', 'id'])->on('entities')
                ->restrictOnDelete();
            $table->foreign(['tenant_id', 'entity_id', 'period_id'])
                ->references(['tenant_id', 'entity_id', 'id'])->on('accounting_periods')
                ->restrictOnDelete();
            $table->foreign(['tenant_id', 'entity_id', 'business_unit_id'])
                ->references(['tenant_id', 'entity_id', 'id'])->on('business_units')
                ->restrictOnDelete();
            $table->foreign('posted_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();

            $table->unique(['entity_id', 'document_no']);
            $table->unique(['tenant_id', 'entity_id', 'id']);
            $table->index(['tenant_id', 'entity_id', 'journal_date', 'status']);
            $table->index(['tenant_id', 'entity_id', 'period_id']);
            $table->index(['tenant_id', 'entity_id', 'source_type', 'source_id']);
        });

        Schema::create('journal_lines', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id');
            $table->foreignUuid('entity_id');
            $table->foreignUuid('journal_entry_id');
            $table->foreignUuid('account_id');
            $table->foreignUuid('business_unit_id')->nullable();
            $table->unsignedSmallInteger('line_no');
            $table->string('description', 255)->nullable();
            $table->decimal('debit', 20, 2)->default(0);
            $table->decimal('credit', 20, 2)->default(0);
            $table->timestamps();

            $table->foreign(['tenant_id', 'entity_id', 'journal_entry_id'])
                ->references(['tenant_id', 'entity_id', 'id'])->on('journal_entries')
                ->restrictOnDelete();
            $table->foreign(['tenant_id', 'entity_id', 'account_id'])
                ->references(['tenant_id', 'entity_id', 'id'])->on('accounts')
                ->restrictOnDelete();
            $table->foreign(['tenant_id', 'entity_id', 'business_unit_id'])
                ->references(['tenant_id', 'entity_id', 'id'])->on('business_units')
                ->restrictOnDelete();

            $table->unique(['journal_entry_id', 'line_no']);
            $table->index(['tenant_id', 'entity_id', 'account_id']);
            $table->index(['tenant_id', 'entity_id', 'business_unit_id']);
        });

        Schema::create('journal_reversals', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id');
            $table->foreignUuid('entity_id');
            $table->foreignUuid('original_journal_id');
            $table->foreignUuid('reversal_journal_id');
            $table->text('reason');
            $table->foreignUuid('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->foreign(['tenant_id', 'entity_id', 'original_journal_id'])
                ->references(['tenant_id', 'entity_id', 'id'])->on('journal_entries')
                ->restrictOnDelete();
            $table->foreign(['tenant_id', 'entity_id', 'reversal_journal_id'])
                ->references(['tenant_id', 'entity_id', 'id'])->on('journal_entries')
                ->restrictOnDelete();

            $table->unique('original_journal_id');
            $table->unique('reversal_journal_id');
            $table->index(['tenant_id', 'entity_id']);
        });

        Schema::create('account_period_balances', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id');
            $table->foreignUuid('entity_id');
            $table->foreignUuid('period_id');
            $table->foreignUuid('account_id');
            $table->decimal('opening_debit', 20, 2)->default(0);
            $table->decimal('opening_credit', 20, 2)->default(0);
            $table->decimal('movement_debit', 20, 2)->default(0);
            $table->decimal('movement_credit', 20, 2)->default(0);
            $table->decimal('closing_debit', 20, 2)->default(0);
            $table->decimal('closing_credit', 20, 2)->default(0);
            $table->timestamp('calculated_at')->nullable();
            $table->timestamps();

            $table->foreign(['tenant_id', 'entity_id', 'period_id'])
                ->references(['tenant_id', 'entity_id', 'id'])->on('accounting_periods')
                ->restrictOnDelete();
            $table->foreign(['tenant_id', 'entity_id', 'account_id'])
                ->references(['tenant_id', 'entity_id', 'id'])->on('accounts')
                ->restrictOnDelete();

            $table->unique(['period_id', 'account_id']);
            $table->index(['tenant_id', 'entity_id', 'account_id', 'period_id']);
        });

        Schema::create('group_accounts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('parent_id')->nullable();
            $table->string('code', 40);
            $table->string('name', 180);
            $table->string('account_type', 30);
            $table->string('normal_balance', 10);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            // The composite referenced key must exist before the self FK.
            $table->unique(['tenant_id', 'id']);
            $table->unique(['tenant_id', 'code']);

            $table->foreign(['tenant_id', 'parent_id'])
                ->references(['tenant_id', 'id'])->on('group_accounts')
                ->restrictOnDelete();
        });

        Schema::create('group_account_mappings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id');
            $table->foreignUuid('entity_id');
            $table->foreignUuid('account_id');
            $table->foreignUuid('group_account_id');
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->timestamps();

            $table->foreign(['tenant_id', 'entity_id', 'account_id'])
                ->references(['tenant_id', 'entity_id', 'id'])->on('accounts')
                ->restrictOnDelete();
            $table->foreign(['tenant_id', 'group_account_id'])
                ->references(['tenant_id', 'id'])->on('group_accounts')
                ->restrictOnDelete();

            $table->unique(['entity_id', 'account_id', 'effective_from']);
            $table->index(['tenant_id', 'entity_id', 'effective_from', 'effective_to']);
            $table->index(['tenant_id', 'group_account_id']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE accounts ADD CONSTRAINT accounts_parent_check CHECK (parent_id IS NULL OR parent_id <> id)");
            DB::statement("ALTER TABLE accounts ADD CONSTRAINT accounts_type_check CHECK (account_type IN ('asset', 'liability', 'equity', 'revenue', 'expense'))");
            DB::statement("ALTER TABLE accounts ADD CONSTRAINT accounts_normal_balance_check CHECK (normal_balance IN ('debit', 'credit'))");
            DB::statement("ALTER TABLE journal_entries ADD CONSTRAINT journal_entries_status_check CHECK (status IN ('draft', 'posted', 'reversed'))");
            DB::statement("ALTER TABLE journal_lines ADD CONSTRAINT journal_lines_amount_check CHECK (debit >= 0 AND credit >= 0 AND ((debit > 0 AND credit = 0) OR (credit > 0 AND debit = 0)))");
            DB::statement("ALTER TABLE journal_reversals ADD CONSTRAINT journal_reversals_distinct_check CHECK (original_journal_id <> reversal_journal_id)");
            DB::statement("ALTER TABLE group_accounts ADD CONSTRAINT group_accounts_parent_check CHECK (parent_id IS NULL OR parent_id <> id)");
            DB::statement("ALTER TABLE group_accounts ADD CONSTRAINT group_accounts_type_check CHECK (account_type IN ('asset', 'liability', 'equity', 'revenue', 'expense'))");
            DB::statement("ALTER TABLE group_accounts ADD CONSTRAINT group_accounts_normal_balance_check CHECK (normal_balance IN ('debit', 'credit'))");
            DB::statement("ALTER TABLE group_account_mappings ADD CONSTRAINT group_account_mappings_dates_check CHECK (effective_to IS NULL OR effective_to >= effective_from)");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('group_account_mappings');
        Schema::dropIfExists('group_accounts');
        Schema::dropIfExists('account_period_balances');
        Schema::dropIfExists('journal_reversals');
        Schema::dropIfExists('journal_lines');
        Schema::dropIfExists('journal_entries');
        Schema::dropIfExists('account_mappings');
        Schema::dropIfExists('accounts');

        Schema::table('accounting_periods', function (Blueprint $table) {
            $table->dropUnique('accounting_periods_tenant_entity_id_unique');
        });
    }
};
