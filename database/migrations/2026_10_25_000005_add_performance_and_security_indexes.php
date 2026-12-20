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
        // 1. Optimization for `transactions`
        Schema::table('transactions', function (Blueprint $table) {
            $table->index(['player_id', 'created_at'], 'idx_tx_player_created');
            $table->index(['type', 'status'], 'idx_tx_type_status');
        });

        // 2. Optimization for `bet_records`
        Schema::table('bet_records', function (Blueprint $table) {
            $table->index(['player_id', 'status', 'created_at'], 'idx_bet_records_player_status');
            $table->index('created_at', 'idx_bet_records_created');
        });

        // 3. Optimization for `deposit_requests`
        Schema::table('deposit_requests', function (Blueprint $table) {
            $table->index(['player_id', 'status'], 'idx_deposit_player_status');
            $table->index(['status', 'created_at'], 'idx_deposit_status_created');
            if (Schema::hasColumn('deposit_requests', 'transaction_id')) {
                $table->index('transaction_id', 'idx_deposit_trx_id');
            }
        });

        // 4. Optimization for `withdrawal_requests`
        Schema::table('withdrawal_requests', function (Blueprint $table) {
            $table->index(['player_id', 'status'], 'idx_withdraw_player_status');
            $table->index(['status', 'created_at'], 'idx_withdraw_status_created');
        });

        // 5. Optimization for `players`
        Schema::table('players', function (Blueprint $table) {
            $table->index('status', 'idx_players_status');
            $table->index('is_active', 'idx_players_active');
            $table->index('created_at', 'idx_players_created');
        });

        // 6. Optimization for `live_bets`
        if (Schema::hasTable('live_bets')) {
            Schema::table('live_bets', function (Blueprint $table) {
                $table->index(['player_id', 'placed_at'], 'idx_live_bets_player_placed');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropIndex('idx_tx_player_created');
            $table->dropIndex('idx_tx_type_status');
        });

        Schema::table('bet_records', function (Blueprint $table) {
            $table->dropIndex('idx_bet_records_player_status');
            $table->dropIndex('idx_bet_records_created');
        });

        Schema::table('deposit_requests', function (Blueprint $table) {
            $table->dropIndex('idx_deposit_player_status');
            $table->dropIndex('idx_deposit_status_created');
            if (Schema::hasColumn('deposit_requests', 'transaction_id')) {
                $table->dropIndex('idx_deposit_trx_id');
            }
        });

        Schema::table('withdrawal_requests', function (Blueprint $table) {
            $table->dropIndex('idx_withdraw_player_status');
            $table->dropIndex('idx_withdraw_status_created');
        });

        Schema::table('players', function (Blueprint $table) {
            $table->dropIndex('idx_players_status');
            $table->dropIndex('idx_players_active');
            $table->dropIndex('idx_players_created');
        });

        if (Schema::hasTable('live_bets')) {
            Schema::table('live_bets', function (Blueprint $table) {
                $table->dropIndex('idx_live_bets_player_placed');
            });
        }
    }
};
