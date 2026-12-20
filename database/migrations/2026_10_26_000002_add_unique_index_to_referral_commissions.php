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
        if (Schema::hasTable('referral_commissions')) {
            Schema::table('referral_commissions', function (Blueprint $table) {
                // Drop non-unique index if exists and add unique index on bet_id
                // In MySQL, dropIndex requires the index name
                try {
                    $table->dropIndex('referral_commissions_bet_id_index');
                } catch (\Throwable $e) {}

                $table->unique('bet_id', 'referral_commissions_bet_id_unique');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('referral_commissions')) {
            Schema::table('referral_commissions', function (Blueprint $table) {
                try {
                    $table->dropUnique('referral_commissions_bet_id_unique');
                    $table->index('bet_id', 'referral_commissions_bet_id_index');
                } catch (\Throwable $e) {}
            });
        }
    }
};
