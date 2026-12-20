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
        if (Schema::hasTable('players')) {
            Schema::table('players', function (Blueprint $table) {
                if (!Schema::hasColumn('players', 'bet_win_balance')) {
                    $table->decimal('bet_win_balance', 14, 2)->default(0.00)->after('balance');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('players')) {
            Schema::table('players', function (Blueprint $table) {
                if (Schema::hasColumn('players', 'bet_win_balance')) {
                    $table->dropColumn('bet_win_balance');
                }
            });
        }
    }
};

