<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Bet Records Table
        if (!Schema::hasTable('bet_records')) {
            Schema::create('bet_records', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->unsignedBigInteger('player_id')->nullable()->index();
                $table->unsignedBigInteger('game_id')->nullable()->index();
                $table->string('game_name')->default('Live Game');
                $table->string('bet_id')->unique();
                $table->decimal('amount', 15, 2)->default(0.00);
                $table->decimal('win_amount', 15, 2)->default(0.00);
                $table->decimal('turnover_amount', 15, 2)->default(0.00);
                $table->string('status', 30)->default('pending');
                $table->string('ip_address')->nullable();
                $table->string('device_fingerprint')->nullable();
                $table->timestamps();
            });
        }

        // 2. Vouchers Table
        if (!Schema::hasTable('vouchers')) {
            Schema::create('vouchers', function (Blueprint $table) {
                $table->id();
                $table->string('code')->unique();
                $table->string('title');
                $table->decimal('amount', 15, 2);
                $table->decimal('min_turnover', 15, 2)->default(0.00);
                $table->integer('max_claims')->default(100);
                $table->integer('claims_count')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamp('expires_at')->nullable();
                $table->timestamps();
            });
        }

        // 3. Voucher Claims Table
        if (!Schema::hasTable('voucher_claims')) {
            Schema::create('voucher_claims', function (Blueprint $table) {
                $table->id();
                $table->foreignId('voucher_id')->constrained('vouchers')->cascadeOnDelete();
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->unsignedBigInteger('player_id')->nullable()->index();
                $table->decimal('amount', 15, 2);
                $table->string('ip_address')->nullable();
                $table->timestamps();
            });
        }

        // 4. User Rewards Table
        if (!Schema::hasTable('user_rewards')) {
            Schema::create('user_rewards', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->unsignedBigInteger('player_id')->nullable()->index();
                $table->string('reward_type')->default('daily_checkin'); // daily_checkin, vip_tier, turnover_milestone
                $table->string('title');
                $table->decimal('amount', 15, 2)->default(0.00);
                $table->integer('points')->default(0);
                $table->enum('status', ['claimed', 'pending', 'expired'])->default('claimed');
                $table->timestamp('claimed_at')->nullable();
                $table->timestamps();
            });
        }

        // 5. Agent Security Signals / Risk Flags Table
        if (!Schema::hasTable('agent_security_signals')) {
            Schema::create('agent_security_signals', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('agent_id')->nullable()->index();
                $table->unsignedBigInteger('player_id')->nullable()->index();
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->string('signal_type'); // ip_overlap, device_collision, rapid_turnover, multi_account, circular_transfer, suspicious_bet
                $table->integer('risk_score')->default(10); // 0 to 100
                $table->string('severity')->default('medium'); // low, medium, high, critical
                $table->text('details')->nullable();
                $table->string('ip_address')->nullable();
                $table->string('device_fingerprint')->nullable();
                $table->enum('status', ['flagged', 'investigating', 'resolved', 'whitelisted'])->default('flagged');
                $table->text('admin_notes')->nullable();
                $table->timestamps();
            });
        }

        // 6. Add security columns to agents, players, users if not present
        if (Schema::hasTable('agents')) {
            Schema::table('agents', function (Blueprint $table) {
                if (!Schema::hasColumn('agents', 'risk_score')) {
                    $table->integer('risk_score')->default(0);
                }
                if (!Schema::hasColumn('agents', 'is_flagged')) {
                    $table->boolean('is_flagged')->default(false);
                }
                if (!Schema::hasColumn('agents', 'device_fingerprint')) {
                    $table->string('device_fingerprint')->nullable();
                }
            });
        }

        if (Schema::hasTable('players')) {
            Schema::table('players', function (Blueprint $table) {
                if (!Schema::hasColumn('players', 'risk_score')) {
                    $table->integer('risk_score')->default(0);
                }
                if (!Schema::hasColumn('players', 'is_flagged')) {
                    $table->boolean('is_flagged')->default(false);
                }
                if (!Schema::hasColumn('players', 'device_fingerprint')) {
                    $table->string('device_fingerprint')->nullable();
                }
            });
        }

        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (!Schema::hasColumn('users', 'risk_score')) {
                    $table->integer('risk_score')->default(0);
                }
                if (!Schema::hasColumn('users', 'is_flagged')) {
                    $table->boolean('is_flagged')->default(false);
                }
                if (!Schema::hasColumn('users', 'device_fingerprint')) {
                    $table->string('device_fingerprint')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('agent_security_signals');
        Schema::dropIfExists('user_rewards');
        Schema::dropIfExists('voucher_claims');
        Schema::dropIfExists('vouchers');
        Schema::dropIfExists('bet_records');
    }
};
