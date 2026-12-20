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
        // 1. Add non_withdrawable_balance to players table
        if (Schema::hasTable('players')) {
            Schema::table('players', function (Blueprint $table) {
                if (!Schema::hasColumn('players', 'non_withdrawable_balance')) {
                    $table->decimal('non_withdrawable_balance', 16, 2)
                        ->default(0.00)
                        ->after('balance')
                        ->comment('Funds not yet eligible for withdrawal until qualifying turnover is wagered');
                }
            });
        }

        // 2. Add non_withdrawable_balance to users table for mirror compatibility
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (!Schema::hasColumn('users', 'non_withdrawable_balance')) {
                    $table->decimal('non_withdrawable_balance', 16, 2)
                        ->default(0.00)
                        ->after('required_turnover')
                        ->comment('Funds not yet eligible for withdrawal until qualifying turnover is wagered');
                }
            });
        }

        // 3. Add non_withdrawable_balance to wallets table if present
        if (Schema::hasTable('wallets')) {
            Schema::table('wallets', function (Blueprint $table) {
                if (!Schema::hasColumn('wallets', 'non_withdrawable_balance')) {
                    $table->decimal('non_withdrawable_balance', 16, 2)
                        ->default(0.00)
                        ->after('required_turnover')
                        ->comment('Funds not yet eligible for withdrawal until qualifying turnover is wagered');
                }
            });
        }

        // 4. Safely initialize existing accounts
        try {
            if (Schema::hasTable('players')) {
                // Initialize non_withdrawable_balance:
                // For accounts where required_turnover > current_turnover, remaining required turnover is non-withdrawable
                // but capped at current balance (cannot owe more than actual balance)
                $driver = DB::getDriverName();
                if ($driver === 'sqlite') {
                    DB::statement("
                        UPDATE players
                        SET non_withdrawable_balance = CASE
                            WHEN skip_turnover = 1 THEN 0.00
                            WHEN balance <= 0 THEN 0.00
                            WHEN required_turnover > current_turnover THEN MIN(balance, MAX(0.00, required_turnover - current_turnover))
                            ELSE 0.00
                        END
                    ");
                } else {
                    DB::statement("
                        UPDATE players
                        SET non_withdrawable_balance = CASE
                            WHEN skip_turnover = 1 THEN 0.00
                            WHEN balance <= 0 THEN 0.00
                            WHEN required_turnover > current_turnover THEN LEAST(balance, GREATEST(0.00, required_turnover - current_turnover))
                            ELSE 0.00
                        END
                    ");
                }
            }
        } catch (\Throwable $e) {
            // Log or continue safely in testing / fresh environments
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('players') && Schema::hasColumn('players', 'non_withdrawable_balance')) {
            Schema::table('players', function (Blueprint $table) {
                $table->dropColumn('non_withdrawable_balance');
            });
        }

        if (Schema::hasTable('users') && Schema::hasColumn('users', 'non_withdrawable_balance')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('non_withdrawable_balance');
            });
        }

        if (Schema::hasTable('wallets') && Schema::hasColumn('wallets', 'non_withdrawable_balance')) {
            Schema::table('wallets', function (Blueprint $table) {
                $table->dropColumn('non_withdrawable_balance');
            });
        }
    }
};
