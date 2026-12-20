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
        // 1. Add wallet financial columns to `players` table
        Schema::table('players', function (Blueprint $table) {
            if (!Schema::hasColumn('players', 'referral_balance')) {
                $table->decimal('referral_balance', 15, 2)->default(0.00)->after('bonus_balance');
            }
            if (!Schema::hasColumn('players', 'total_deposited')) {
                $table->decimal('total_deposited', 15, 2)->default(0.00)->after('referral_balance');
            }
            if (!Schema::hasColumn('players', 'total_withdrawn')) {
                $table->decimal('total_withdrawn', 15, 2)->default(0.00)->after('total_deposited');
            }
            if (!Schema::hasColumn('players', 'currency')) {
                $table->string('currency', 3)->default('BDT')->after('total_withdrawn');
            }
        });

        // 2. Sync authoritative financial data from `wallets` into `players` (MySQL production)
        if (DB::getDriverName() === 'mysql') {
            DB::statement("
                UPDATE players p
                INNER JOIN users u ON (u.username = p.username OR (p.phone IS NOT NULL AND p.phone != '' AND p.phone = u.phone))
                INNER JOIN wallets w ON w.user_id = u.id
                SET 
                    p.balance = w.balance,
                    p.bonus_balance = w.bonus_balance,
                    p.referral_balance = COALESCE(w.referral_balance, 0.00),
                    p.total_deposited = COALESCE(w.total_deposited, 0.00),
                    p.total_withdrawn = COALESCE(w.total_withdrawn, 0.00),
                    p.required_turnover = COALESCE(w.required_turnover, 0.00),
                    p.current_turnover = COALESCE(w.current_turnover, 0.00),
                    p.currency = COALESCE(w.currency, 'BDT')
            ");

            // 3. Archive `wallets` table to `archive_wallets` for historical safety
            if (!Schema::hasTable('archive_wallets') && Schema::hasTable('wallets')) {
                DB::statement("CREATE TABLE archive_wallets LIKE wallets");
                DB::statement("INSERT IGNORE INTO archive_wallets SELECT * FROM wallets");
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('players', function (Blueprint $table) {
            $cols = ['referral_balance', 'total_deposited', 'total_withdrawn', 'currency'];
            foreach ($cols as $col) {
                if (Schema::hasColumn('players', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::dropIfExists('archive_wallets');
    }
};
