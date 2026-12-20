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
        // 1. Ensure `live_bets` table exists
        if (!Schema::hasTable('live_bets')) {
            Schema::create('live_bets', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('player_id')->index();
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->unsignedBigInteger('game_id')->nullable()->index();
                $table->string('game_name', 255);
                $table->string('game_code', 100)->nullable();
                $table->string('provider', 100)->index();
                $table->string('table_id', 100)->nullable();
                $table->string('round_id', 100)->nullable()->index();
                $table->string('bet_id', 150)->unique();
                $table->string('serial_number', 150)->nullable()->index();
                $table->longText('bet_details')->nullable();
                $table->decimal('amount', 15, 2)->default(0.00);
                $table->decimal('win_amount', 15, 2)->default(0.00);
                $table->enum('status', ['pending', 'won', 'lost', 'settled', 'refunded', 'cancelled'])->default('pending')->index();
                $table->timestamp('placed_at')->useCurrent();
                $table->timestamp('settled_at')->nullable();
                $table->timestamps();

                $table->index(['player_id', 'status']);
            });
        }

        // 2. Add player_id to `transactions` table if missing
        if (Schema::hasTable('transactions') && !Schema::hasColumn('transactions', 'player_id')) {
            Schema::table('transactions', function (Blueprint $table) {
                $table->unsignedBigInteger('player_id')->nullable()->after('user_id')->index();
            });
        }

        // 3. Add player_id to `deposit_requests` table if missing
        if (Schema::hasTable('deposit_requests') && !Schema::hasColumn('deposit_requests', 'player_id')) {
            Schema::table('deposit_requests', function (Blueprint $table) {
                $table->unsignedBigInteger('player_id')->nullable()->after('user_id')->index();
            });
        }

        // 4. Add player_id to `withdrawal_requests` table if missing
        if (Schema::hasTable('withdrawal_requests') && !Schema::hasColumn('withdrawal_requests', 'player_id')) {
            Schema::table('withdrawal_requests', function (Blueprint $table) {
                $table->unsignedBigInteger('player_id')->nullable()->after('user_id')->index();
            });
        }

        // 5. Backfill player_id across transactions, deposit_requests, and withdrawal_requests (MySQL production)
        if (DB::getDriverName() === 'mysql') {
            DB::statement("
                UPDATE transactions t
                INNER JOIN users u ON u.id = t.user_id
                INNER JOIN players p ON (p.username = u.username OR (p.phone IS NOT NULL AND p.phone != '' AND p.phone = u.phone))
                SET t.player_id = p.id
                WHERE t.player_id IS NULL
            ");

            DB::statement("
                UPDATE deposit_requests dr
                INNER JOIN users u ON u.id = dr.user_id
                INNER JOIN players p ON (p.username = u.username OR (p.phone IS NOT NULL AND p.phone != '' AND p.phone = u.phone))
                SET dr.player_id = p.id
                WHERE dr.player_id IS NULL
            ");

            DB::statement("
                UPDATE withdrawal_requests wr
                INNER JOIN users u ON u.id = wr.user_id
                INNER JOIN players p ON (p.username = u.username OR (p.phone IS NOT NULL AND p.phone != '' AND p.phone = u.phone))
                SET wr.player_id = p.id
                WHERE wr.player_id IS NULL
            ");

            // 6. Archive bet/win records out of transactions table into archive_bet_transactions
            if (!Schema::hasTable('archive_bet_transactions')) {
                DB::statement("CREATE TABLE archive_bet_transactions LIKE transactions");
            }

            // Copy bet & win rows to archive
            DB::statement("
                INSERT IGNORE INTO archive_bet_transactions
                SELECT * FROM transactions
                WHERE type IN ('bet', 'win')
            ");

            // Purge bet & win rows from transactions table
            DB::statement("
                DELETE FROM transactions
                WHERE type IN ('bet', 'win')
            ");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Restore archived bet transactions back into transactions if rolled back
        if (Schema::hasTable('archive_bet_transactions')) {
            DB::statement("
                INSERT IGNORE INTO transactions
                SELECT * FROM archive_bet_transactions
            ");
            Schema::dropIfExists('archive_bet_transactions');
        }

        if (Schema::hasColumn('transactions', 'player_id')) {
            Schema::table('transactions', function (Blueprint $table) {
                $table->dropColumn('player_id');
            });
        }

        if (Schema::hasColumn('deposit_requests', 'player_id')) {
            Schema::table('deposit_requests', function (Blueprint $table) {
                $table->dropColumn('player_id');
            });
        }

        if (Schema::hasColumn('withdrawal_requests', 'player_id')) {
            Schema::table('withdrawal_requests', function (Blueprint $table) {
                $table->dropColumn('player_id');
            });
        }
    }
};
