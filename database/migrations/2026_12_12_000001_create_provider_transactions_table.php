<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Idempotency + audit ledger for game-provider wallet callbacks.
 * One row per applied provider event (player_id + txn_key is unique), with the balance before/after,
 * so a retried callback can never be applied twice and every game balance change is traceable.
 * New table only: no existing data is touched.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('provider_transactions')) {
            return;
        }

        Schema::create('provider_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 30)->default('softapi');
            $table->unsignedBigInteger('player_id');
            $table->string('txn_key', 191)->nullable();
            $table->string('action', 40)->nullable();
            $table->string('serial_number', 191)->nullable();
            $table->string('original_serial_number', 191)->nullable();
            $table->string('game_round', 191)->nullable();
            $table->string('game_uid', 100)->nullable();
            $table->decimal('bet_amount', 15, 2)->default(0);
            $table->decimal('win_amount', 15, 2)->default(0);
            $table->decimal('net_change', 15, 2)->default(0);
            $table->decimal('balance_before', 15, 2)->default(0);
            $table->decimal('balance_after', 15, 2)->default(0);
            $table->string('status', 20)->default('applied'); // applied | review
            $table->string('note', 255)->nullable();
            $table->unsignedBigInteger('bet_record_id')->nullable();
            $table->timestamps();

            $table->unique(['player_id', 'txn_key'], 'provider_tx_player_key_unique');
            $table->index(['player_id', 'created_at']);
            $table->index(['status', 'created_at']);
            $table->index('game_round');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('provider_transactions');
    }
};
