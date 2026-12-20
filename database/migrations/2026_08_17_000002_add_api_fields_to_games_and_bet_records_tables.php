<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('games', function (Blueprint $table) {
            if (!Schema::hasColumn('games', 'brand_id')) {
                $table->unsignedBigInteger('brand_id')->nullable()->after('provider');
            }
            if (!Schema::hasColumn('games', 'game_uid')) {
                $table->string('game_uid')->nullable()->index()->after('game_code');
            }
        });

        Schema::table('bet_records', function (Blueprint $table) {
            if (!Schema::hasColumn('bet_records', 'serial_number')) {
                $table->string('serial_number')->nullable()->index()->after('bet_id');
            }
            if (!Schema::hasColumn('bet_records', 'game_round')) {
                $table->string('game_round')->nullable()->after('serial_number');
            }
            if (!Schema::hasColumn('bet_records', 'game_uid')) {
                $table->string('game_uid')->nullable()->after('game_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('games', function (Blueprint $table) {
            if (Schema::hasColumn('games', 'brand_id')) {
                $table->dropColumn('brand_id');
            }
            if (Schema::hasColumn('games', 'game_uid')) {
                $table->dropColumn('game_uid');
            }
        });

        Schema::table('bet_records', function (Blueprint $table) {
            if (Schema::hasColumn('bet_records', 'serial_number')) {
                $table->dropColumn('serial_number');
            }
            if (Schema::hasColumn('bet_records', 'game_round')) {
                $table->dropColumn('game_round');
            }
            if (Schema::hasColumn('bet_records', 'game_uid')) {
                $table->dropColumn('game_uid');
            }
        });
    }
};
