<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasColumn('deposit_requests', 'source')) {
            Schema::table('deposit_requests', function (Blueprint $table) {
                $table->string('source', 50)->default('admin')->after('deposit_method_id')->index();
            });
        }

        // Backfill existing records:
        // Set 'agent' for deposits whose method is Agent, otherwise 'admin'
        try {
            DB::statement("
                UPDATE deposit_requests dr
                LEFT JOIN deposit_methods dm ON dr.deposit_method_id = dm.id
                SET dr.source = CASE 
                    WHEN LOWER(dm.type) = 'agent' THEN 'agent'
                    ELSE 'admin'
                END
                WHERE dr.source IS NULL OR dr.source = 'admin'
            ");
        } catch (\Exception $e) {
            // Ignore if DB driver doesn't support multi-table update (e.g. SQLite in tests)
            try {
                $agentMethodIds = DB::table('deposit_methods')
                    ->whereRaw("LOWER(type) = 'agent'")
                    ->pluck('id')
                    ->toArray();

                if (!empty($agentMethodIds)) {
                    DB::table('deposit_requests')
                        ->whereIn('deposit_method_id', $agentMethodIds)
                        ->update(['source' => 'agent']);
                }
            } catch (\Exception $ex) {}
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('deposit_requests', 'source')) {
            Schema::table('deposit_requests', function (Blueprint $table) {
                $table->dropColumn('source');
            });
        }
    }
};
