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
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'skip_turnover')) {
                $table->boolean('skip_turnover')->default(false)->after('current_turnover');
            }
        });

        Schema::table('players', function (Blueprint $table) {
            if (!Schema::hasColumn('players', 'skip_turnover')) {
                $table->boolean('skip_turnover')->default(false)->after('current_turnover');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'skip_turnover')) {
                $table->dropColumn('skip_turnover');
            }
        });

        Schema::table('players', function (Blueprint $table) {
            if (Schema::hasColumn('players', 'skip_turnover')) {
                $table->dropColumn('skip_turnover');
            }
        });
    }
};
