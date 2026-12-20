<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Models\Setting;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Create VIP Cashback Claims Table
        if (!Schema::hasTable('vip_cashback_claims')) {
            Schema::create('vip_cashback_claims', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('player_id')->index();
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->string('claim_reference', 100)->unique();
                $table->decimal('claim_amount', 12, 2)->default(0.00);
                $table->decimal('cashback_rate', 5, 2)->default(1.00);
                $table->decimal('total_bet_amount', 14, 2)->default(0.00);
                $table->unsignedInteger('bets_count')->default(0);
                $table->unsignedBigInteger('transaction_id')->nullable()->index();
                $table->string('status', 30)->default('completed')->index(); // 'completed', 'failed', 'reversed'
                $table->string('ip_address', 45)->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->index(['player_id', 'status', 'created_at'], 'idx_vip_cb_claims_player');
            });
        }

        // 2. Create VIP Cashback Bet Records Table (Idempotency and Bet Attribution Ledger)
        if (!Schema::hasTable('vip_cashback_bet_records')) {
            Schema::create('vip_cashback_bet_records', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('claim_id')->index();
                $table->unsignedBigInteger('player_id')->index();
                $table->unsignedBigInteger('bet_record_id')->unique(); // Guarantee at DB level: NO bet record can ever be claimed twice!
                $table->string('bet_id', 150)->nullable()->index();
                $table->decimal('bet_amount', 12, 2)->default(0.00);
                $table->decimal('cashback_amount', 12, 2)->default(0.00);
                $table->timestamps();

                $table->foreign('claim_id')->references('id')->on('vip_cashback_claims')->onDelete('cascade');
                $table->index(['player_id', 'bet_record_id'], 'idx_vip_cb_bets_player');
            });
        }

        // 3. Seed Default VIP Cashback System Settings
        if (Schema::hasTable('settings')) {
            if (Setting::get('vip_cashback_enabled') === null) {
                Setting::set('vip_cashback_enabled', '1');
            }
            if (Setting::get('vip_cashback_percentage') === null) {
                Setting::set('vip_cashback_percentage', '1.00');
            }
            if (Setting::get('vip_cashback_min_claim') === null) {
                Setting::set('vip_cashback_min_claim', '1.00');
            }
            if (Setting::get('vip_cashback_turnover_multiplier') === null) {
                Setting::set('vip_cashback_turnover_multiplier', '1.0');
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vip_cashback_bet_records');
        Schema::dropIfExists('vip_cashback_claims');
    }
};
