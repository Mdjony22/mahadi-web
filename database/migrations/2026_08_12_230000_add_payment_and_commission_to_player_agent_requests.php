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
        Schema::table('player_agent_requests', function (Blueprint $table) {
            if (!Schema::hasColumn('player_agent_requests', 'payment_method')) {
                $table->string('payment_method')->nullable()->after('amount');
            }
            if (!Schema::hasColumn('player_agent_requests', 'account_number')) {
                $table->string('account_number')->nullable()->after('payment_method');
            }
            if (!Schema::hasColumn('player_agent_requests', 'commission_amount')) {
                $table->decimal('commission_amount', 10, 2)->default(0.00)->after('amount');
            }
            if (!Schema::hasColumn('player_agent_requests', 'commission_rate')) {
                $table->decimal('commission_rate', 5, 2)->default(0.00)->after('commission_amount');
            }
        });

        Schema::table('agents', function (Blueprint $table) {
            if (!Schema::hasColumn('agents', 'withdraw_commission_rate')) {
                $table->decimal('withdraw_commission_rate', 5, 2)->nullable()->after('commission_rate');
            }
        });

        Schema::table('agent_profiles', function (Blueprint $table) {
            if (!Schema::hasColumn('agent_profiles', 'withdraw_commission_rate')) {
                $table->decimal('withdraw_commission_rate', 5, 2)->nullable()->after('commission_rate');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('player_agent_requests', function (Blueprint $table) {
            if (Schema::hasColumn('player_agent_requests', 'payment_method')) {
                $table->dropColumn('payment_method');
            }
            if (Schema::hasColumn('player_agent_requests', 'account_number')) {
                $table->dropColumn('account_number');
            }
            if (Schema::hasColumn('player_agent_requests', 'commission_amount')) {
                $table->dropColumn('commission_amount');
            }
            if (Schema::hasColumn('player_agent_requests', 'commission_rate')) {
                $table->dropColumn('commission_rate');
            }
        });

        Schema::table('agents', function (Blueprint $table) {
            if (Schema::hasColumn('agents', 'withdraw_commission_rate')) {
                $table->dropColumn('withdraw_commission_rate');
            }
        });

        Schema::table('agent_profiles', function (Blueprint $table) {
            if (Schema::hasColumn('agent_profiles', 'withdraw_commission_rate')) {
                $table->dropColumn('withdraw_commission_rate');
            }
        });
    }
};
