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
        // 1. Create Migration Mapping Matrix Table
        if (!Schema::hasTable('sys_user_player_migration_map')) {
            Schema::create('sys_user_player_migration_map', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('legacy_user_id')->unique();
                $table->unsignedBigInteger('canonical_player_id')->unique();
                $table->string('username')->index();
                $table->string('lak_id', 50)->unique();
                $table->timestamps();
            });
        }

        // 2. Create Sequence Table for Concurrency & Collision-Free ID Generation
        if (!Schema::hasTable('player_id_sequences')) {
            Schema::create('player_id_sequences', function (Blueprint $table) {
                $table->string('sequence_name', 50)->primary();
                $table->unsignedBigInteger('current_val')->default(0);
                $table->timestamps();
            });
        }

        // 3. Perform Player Synchronization & Lak ID Generation inside Atomic Transaction
        DB::transaction(function () {
            // Retrieve all 171 player accounts from users in exact chronological order
            $users = DB::table('users')
                ->where('user_type', 'player')
                ->orderBy('created_at', 'asc')
                ->orderBy('id', 'asc')
                ->get();

            $existingPlayers = DB::table('players')->get()->keyBy('username');

            $seq = 0;
            $mappingRecords = [];
            $now = now();

            foreach ($users as $user) {
                $seq++;
                $lakId = 'Lak' . str_pad($seq, 4, '0', STR_PAD_LEFT);

                // Authoritative financial state from wallet
                $wallet = DB::table('wallets')->where('user_id', $user->id)->first();
                $walletBalance = $wallet ? (float)$wallet->balance : 0.00;
                $walletBonus = $wallet ? (float)$wallet->bonus_balance : 0.00;
                $requiredTurnover = $wallet ? (float)$wallet->required_turnover : (float)($user->required_turnover ?? 0.00);
                $currentTurnover = $wallet ? (float)$wallet->current_turnover : (float)($user->current_turnover ?? 0.00);

                $playerRecord = $existingPlayers->get($user->username);

                if (!$playerRecord) {
                    // Insert the missing player record
                    $playerId = DB::table('players')->insertGetId([
                        'name' => $user->name,
                        'username' => $user->username,
                        'phone' => $user->phone ?? ('018' . str_pad($user->id, 8, '0', STR_PAD_LEFT)),
                        'email' => $user->email,
                        'password' => $user->password,
                        'security_pin' => $user->security_pin,
                        'referral_code' => $user->referral_code,
                        'player_id' => $lakId,
                        'referred_by' => $user->referred_by,
                        'affiliate_id' => $user->affiliate_id,
                        'balance' => $walletBalance,
                        'bonus_balance' => $walletBonus,
                        'is_active' => $user->is_active ?? 1,
                        'status' => $user->status ?? 'active',
                        'allow_play_without_deposit' => $user->allow_play_without_deposit ?? 0,
                        'required_turnover' => $requiredTurnover,
                        'current_turnover' => $currentTurnover,
                        'skip_turnover' => $user->skip_turnover ?? 0,
                        'risk_score' => $user->risk_score ?? 0,
                        'is_flagged' => $user->is_flagged ?? 0,
                        'device_fingerprint' => $user->device_fingerprint,
                        'created_at' => $user->created_at ?? $now,
                        'updated_at' => $now,
                    ]);
                } else {
                    $playerId = $playerRecord->id;
                    // Update existing player record with lak_id and sync balance to match wallet ground truth
                    DB::table('players')->where('id', $playerId)->update([
                        'player_id' => $lakId,
                        'balance' => $walletBalance,
                        'bonus_balance' => $walletBonus,
                        'required_turnover' => $requiredTurnover,
                        'current_turnover' => $currentTurnover,
                        'updated_at' => $now,
                    ]);
                }

                // Update legacy users table for backward compatibility during transition
                DB::table('users')->where('id', $user->id)->update([
                    'player_id' => $lakId,
                    'updated_at' => $now,
                ]);

                // Record into mapping matrix
                $mappingRecords[] = [
                    'legacy_user_id' => $user->id,
                    'canonical_player_id' => $playerId,
                    'username' => $user->username,
                    'lak_id' => $lakId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            // Insert mapping table in bulk
            DB::table('sys_user_player_migration_map')->insert($mappingRecords);

            // Initialize atomic sequence counter for future player registrations
            DB::table('player_id_sequences')->updateOrInsert(
                ['sequence_name' => 'player_lak_id'],
                ['current_val' => $seq, 'updated_at' => $now]
            );
        });

        // 4. Add Unique Indexes for Guaranteed Collision Prevention
        Schema::table('players', function (Blueprint $table) {
            $table->unique('player_id', 'players_player_id_unique');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->index('player_id', 'users_player_id_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('players', function (Blueprint $table) {
            $table->dropUnique('players_player_id_unique');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('users_player_id_index');
        });

        Schema::dropIfExists('sys_user_player_migration_map');
        Schema::dropIfExists('player_id_sequences');
    }
};
