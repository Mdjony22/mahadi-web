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
        if (Schema::hasTable('game_providers') && Schema::hasColumn('game_providers', 'game_category_id')) {
            try {
                DB::statement("DROP INDEX IF EXISTS game_providers_game_category_id_index");
            } catch (\Throwable $e) {}

            Schema::table('game_providers', function (Blueprint $table) {
                $table->dropColumn('game_category_id');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('game_providers') && !Schema::hasColumn('game_providers', 'game_category_id')) {
            Schema::table('game_providers', function (Blueprint $table) {
                $table->unsignedBigInteger('game_category_id')->nullable()->after('currency_supported');
            });
        }
    }
};
