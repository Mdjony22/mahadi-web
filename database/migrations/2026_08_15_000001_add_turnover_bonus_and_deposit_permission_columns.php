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
        // 1. Users Table
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'allow_play_without_deposit')) {
                $table->boolean('allow_play_without_deposit')->default(false)->after('status');
            }
            if (!Schema::hasColumn('users', 'required_turnover')) {
                $table->decimal('required_turnover', 16, 2)->default(0.00)->after('allow_play_without_deposit');
            }
            if (!Schema::hasColumn('users', 'current_turnover')) {
                $table->decimal('current_turnover', 16, 2)->default(0.00)->after('required_turnover');
            }
        });

        // 2. Players Table
        Schema::table('players', function (Blueprint $table) {
            if (!Schema::hasColumn('players', 'allow_play_without_deposit')) {
                $table->boolean('allow_play_without_deposit')->default(false)->after('status');
            }
            if (!Schema::hasColumn('players', 'required_turnover')) {
                $table->decimal('required_turnover', 16, 2)->default(0.00)->after('allow_play_without_deposit');
            }
            if (!Schema::hasColumn('players', 'current_turnover')) {
                $table->decimal('current_turnover', 16, 2)->default(0.00)->after('required_turnover');
            }
        });

        // 3. Wallets Table
        Schema::table('wallets', function (Blueprint $table) {
            if (!Schema::hasColumn('wallets', 'required_turnover')) {
                $table->decimal('required_turnover', 16, 2)->default(0.00)->after('total_withdrawn');
            }
            if (!Schema::hasColumn('wallets', 'current_turnover')) {
                $table->decimal('current_turnover', 16, 2)->default(0.00)->after('required_turnover');
            }
        });

        // 4. Deposit Requests Table
        Schema::table('deposit_requests', function (Blueprint $table) {
            if (!Schema::hasColumn('deposit_requests', 'bonus_percentage')) {
                $table->decimal('bonus_percentage', 5, 2)->default(0.00)->after('payable_amount');
            }
            if (!Schema::hasColumn('deposit_requests', 'bonus_amount')) {
                $table->decimal('bonus_amount', 16, 2)->default(0.00)->after('bonus_percentage');
            }
            if (!Schema::hasColumn('deposit_requests', 'turnover_required')) {
                $table->decimal('turnover_required', 16, 2)->default(0.00)->after('bonus_amount');
            }
            if (!Schema::hasColumn('deposit_requests', 'bonus_applied')) {
                $table->boolean('bonus_applied')->default(false)->after('turnover_required');
            }
        });

        // 5. Agent Transactions Table
        Schema::table('agent_transactions', function (Blueprint $table) {
            if (!Schema::hasColumn('agent_transactions', 'bonus_percentage')) {
                $table->decimal('bonus_percentage', 5, 2)->default(0.00)->after('commission');
            }
            if (!Schema::hasColumn('agent_transactions', 'bonus_amount')) {
                $table->decimal('bonus_amount', 16, 2)->default(0.00)->after('bonus_percentage');
            }
            if (!Schema::hasColumn('agent_transactions', 'turnover_required')) {
                $table->decimal('turnover_required', 16, 2)->default(0.00)->after('bonus_amount');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['allow_play_without_deposit', 'required_turnover', 'current_turnover']);
        });

        Schema::table('players', function (Blueprint $table) {
            $table->dropColumn(['allow_play_without_deposit', 'required_turnover', 'current_turnover']);
        });

        Schema::table('wallets', function (Blueprint $table) {
            $table->dropColumn(['required_turnover', 'current_turnover']);
        });

        Schema::table('deposit_requests', function (Blueprint $table) {
            $table->dropColumn(['bonus_percentage', 'bonus_amount', 'turnover_required', 'bonus_applied']);
        });

        Schema::table('agent_transactions', function (Blueprint $table) {
            $table->dropColumn(['bonus_percentage', 'bonus_amount', 'turnover_required']);
        });
    }
};
