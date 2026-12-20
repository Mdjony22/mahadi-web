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
        // Reset commission to 0.00 for non-player system transactions
        DB::table('agent_transactions')
            ->where(function($q) {
                $q->where('target_user_identifier', 'like', 'Daily Commission Conversion%')
                  ->orWhere('target_user_identifier', 'like', 'Admin Balance Adjustment%')
                  ->orWhere('target_user_identifier', 'like', 'Agent Deposit%');
            })
            ->update(['commission' => 0.00]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No reversal action required
    }
};
