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
        // 1. Create Free Spin Rewards Table
        if (!Schema::hasTable('free_spin_rewards')) {
            Schema::create('free_spin_rewards', function (Blueprint $table) {
                $table->id();
                $table->string('name', 100);
                $table->string('label', 100);
                $table->string('reward_type', 30)->default('balance'); // 'balance', 'coupon', 'empty'
                $table->decimal('amount', 12, 2)->default(0.00);
                $table->unsignedInteger('probability_weight')->default(10);
                $table->boolean('is_active')->default(true)->index();
                $table->string('bg_color', 30)->nullable()->default('#f59e0b');
                $table->string('text_color', 30)->nullable()->default('#ffffff');
                $table->string('icon', 100)->nullable();
                $table->text('description')->nullable();
                $table->integer('sort_order')->default(0);
                $table->timestamps();
            });
        }

        // 2. Create Player Free Spins Table (Strict 1 spin per player per day)
        if (!Schema::hasTable('player_free_spins')) {
            Schema::create('player_free_spins', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('player_id')->index();
                $table->date('spin_date')->index();
                $table->unsignedBigInteger('reward_id')->nullable()->index();
                $table->string('reward_type', 30)->default('balance');
                $table->decimal('reward_amount', 12, 2)->default(0.00);
                $table->unsignedBigInteger('voucher_id')->nullable()->index();
                $table->unsignedBigInteger('transaction_id')->nullable()->index();
                $table->string('status', 30)->default('completed'); // 'completed', 'failed'
                $table->string('reference_id', 100)->nullable()->unique();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->timestamps();

                // Enforce strict uniqueness: One free spin per player per calendar day
                $table->unique(['player_id', 'spin_date'], 'unique_player_daily_free_spin');
            });
        }

        // 3. Add assigned_player_id and is_redeemed to vouchers table for targeted coupon bonus
        if (Schema::hasTable('vouchers')) {
            Schema::table('vouchers', function (Blueprint $table) {
                if (!Schema::hasColumn('vouchers', 'assigned_player_id')) {
                    $table->unsignedBigInteger('assigned_player_id')->nullable()->after('amount')->index();
                }
                if (!Schema::hasColumn('vouchers', 'is_redeemed')) {
                    $table->boolean('is_redeemed')->default(false)->after('is_active')->index();
                }
            });
        }

        // 4. Seed initial default rewards if empty
        if (DB::table('free_spin_rewards')->count() === 0) {
            DB::table('free_spin_rewards')->insert([
                [
                    'name' => 'Balance ৳10',
                    'label' => '৳ 10 Cash',
                    'reward_type' => 'balance',
                    'amount' => 10.00,
                    'probability_weight' => 30,
                    'is_active' => true,
                    'bg_color' => '#d97706',
                    'text_color' => '#ffffff',
                    'icon' => 'coins',
                    'description' => 'Instant ৳10 balance bonus credited to wallet',
                    'sort_order' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'name' => 'Coupon ৳25',
                    'label' => '৳ 25 Coupon',
                    'reward_type' => 'coupon',
                    'amount' => 25.00,
                    'probability_weight' => 25,
                    'is_active' => true,
                    'bg_color' => '#7c3aed',
                    'text_color' => '#ffffff',
                    'icon' => 'ticket',
                    'description' => 'Exclusive ৳25 voucher for next gameplay',
                    'sort_order' => 2,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'name' => 'Balance ৳50',
                    'label' => '৳ 50 Cash',
                    'reward_type' => 'balance',
                    'amount' => 50.00,
                    'probability_weight' => 15,
                    'is_active' => true,
                    'bg_color' => '#059669',
                    'text_color' => '#ffffff',
                    'icon' => 'money-bill-wave',
                    'description' => 'Instant ৳50 balance bonus credited to wallet',
                    'sort_order' => 3,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'name' => 'Coupon ৳75',
                    'label' => '৳ 75 Coupon',
                    'reward_type' => 'coupon',
                    'amount' => 75.00,
                    'probability_weight' => 10,
                    'is_active' => true,
                    'bg_color' => '#0891b2',
                    'text_color' => '#ffffff',
                    'icon' => 'gift',
                    'description' => 'Exclusive ৳75 voucher reward',
                    'sort_order' => 4,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'name' => 'Balance ৳100',
                    'label' => '৳ 100 Cash',
                    'reward_type' => 'balance',
                    'amount' => 100.00,
                    'probability_weight' => 8,
                    'is_active' => true,
                    'bg_color' => '#4f46e5',
                    'text_color' => '#ffffff',
                    'icon' => 'trophy',
                    'description' => 'Instant ৳100 balance bonus credited to wallet',
                    'sort_order' => 5,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'name' => 'Balance ৳5',
                    'label' => '৳ 5 Cash',
                    'reward_type' => 'balance',
                    'amount' => 5.00,
                    'probability_weight' => 35,
                    'is_active' => true,
                    'bg_color' => '#2563eb',
                    'text_color' => '#ffffff',
                    'icon' => 'coins',
                    'description' => 'Instant ৳5 balance bonus',
                    'sort_order' => 6,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'name' => 'Jackpot ৳500',
                    'label' => '৳ 500 Mega',
                    'reward_type' => 'balance',
                    'amount' => 500.00,
                    'probability_weight' => 2,
                    'is_active' => true,
                    'bg_color' => '#db2777',
                    'text_color' => '#ffffff',
                    'icon' => 'crown',
                    'description' => 'Mega Daily Jackpot Prize ৳500',
                    'sort_order' => 7,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'name' => 'Try Again',
                    'label' => 'Better Luck',
                    'reward_type' => 'empty',
                    'amount' => 0.00,
                    'probability_weight' => 10,
                    'is_active' => true,
                    'bg_color' => '#475569',
                    'text_color' => '#ffffff',
                    'icon' => 'rotate',
                    'description' => 'Try again tomorrow!',
                    'sort_order' => 8,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('player_free_spins');
        Schema::dropIfExists('free_spin_rewards');

        if (Schema::hasTable('vouchers')) {
            Schema::table('vouchers', function (Blueprint $table) {
                if (Schema::hasColumn('vouchers', 'assigned_player_id')) {
                    $table->dropColumn('assigned_player_id');
                }
                if (Schema::hasColumn('vouchers', 'is_redeemed')) {
                    $table->dropColumn('is_redeemed');
                }
            });
        }
    }
};
