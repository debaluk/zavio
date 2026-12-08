<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenant_user', function (Blueprint $table) {
            $table->foreignUuid('business_unit_id')->nullable()->after('user_id');
            $table->foreign(['tenant_id', 'business_unit_id'], 'tenant_user_single_business_unit_fk')
                ->references(['tenant_id', 'id'])->on('business_units')->restrictOnDelete();
            $table->index(['tenant_id', 'business_unit_id']);
        });

        // Pindahkan hanya membership yang memang sudah memiliki tepat satu Unit.
        // Assignment multi-Unit tidak dipilih secara otomatis.
        DB::statement(<<<'SQL'
            UPDATE tenant_user AS tu
            SET business_unit_id = scoped.business_unit_id
            FROM (
                SELECT tenant_user_id, MIN(business_unit_id::text)::uuid AS business_unit_id
                FROM tenant_user_business_units
                GROUP BY tenant_user_id
                HAVING COUNT(*) = 1
            ) AS scoped
            WHERE tu.id = scoped.tenant_user_id
        SQL);
    }

    public function down(): void
    {
        Schema::table('tenant_user', function (Blueprint $table) {
            $table->dropForeign('tenant_user_single_business_unit_fk');
            $table->dropIndex(['tenant_id', 'business_unit_id']);
            $table->dropColumn('business_unit_id');
        });
    }
};
