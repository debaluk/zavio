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

        // Hanya pindahkan membership yang tepat memiliki satu Unit.
        // Implementasi PHP ini kompatibel dengan SQLite (test) dan PostgreSQL (production).
        $assignments = DB::table('tenant_user_business_units')
            ->select(['tenant_user_id', 'business_unit_id'])
            ->get()
            ->groupBy('tenant_user_id');

        foreach ($assignments as $tenantUserId => $units) {
            if ($units->count() !== 1) {
                continue;
            }

            DB::table('tenant_user')
                ->where('id', $tenantUserId)
                ->update(['business_unit_id' => $units->first()->business_unit_id]);
        }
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
