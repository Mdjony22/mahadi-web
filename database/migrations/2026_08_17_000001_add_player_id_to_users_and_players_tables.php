<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users')) {
            if (!Schema::hasColumn('users', 'player_id')) {
                Schema::table('users', function (Blueprint $table) {
                    $table->string('player_id')->nullable()->after('referral_code');
                });
            }

            // Populate existing users with permanent unique player_id
            $users = DB::table('users')->whereNull('player_id')->orWhere('player_id', '')->get();
            foreach ($users as $user) {
                $generatedId = 'LAK-' . str_pad($user->id, 6, '0', STR_PAD_LEFT);
                DB::table('users')->where('id', $user->id)->update(['player_id' => $generatedId]);
            }
        }

        if (Schema::hasTable('players')) {
            if (!Schema::hasColumn('players', 'player_id')) {
                Schema::table('players', function (Blueprint $table) {
                    $table->string('player_id')->nullable()->after('referral_code');
                });
            }

            // Populate existing players with permanent unique player_id
            $players = DB::table('players')->whereNull('player_id')->orWhere('player_id', '')->get();
            foreach ($players as $player) {
                $generatedId = 'LAK-' . str_pad($player->id, 6, '0', STR_PAD_LEFT);
                DB::table('players')->where('id', $player->id)->update(['player_id' => $generatedId]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'player_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('player_id');
            });
        }

        if (Schema::hasTable('players') && Schema::hasColumn('players', 'player_id')) {
            Schema::table('players', function (Blueprint $table) {
                $table->dropColumn('player_id');
            });
        }
    }
};
