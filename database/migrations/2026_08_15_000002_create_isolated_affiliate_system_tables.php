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
        // 1. Affiliates Table (Isolated Authentication & Balances)
        if (!Schema::hasTable('affiliates')) {
            Schema::create('affiliates', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('username')->unique();
                $table->string('phone')->unique();
                $table->string('email')->nullable()->unique();
                $table->string('password');
                $table->string('referral_code')->unique();
                $table->decimal('main_balance', 15, 2)->default(0.00);
                $table->decimal('commission_balance', 15, 2)->default(0.00);
                $table->decimal('custom_commission_rate', 5, 2)->nullable();
                $table->string('status')->default('pending'); // pending, active, rejected, inactive
                $table->boolean('is_active')->default(false);
                $table->timestamp('approved_at')->nullable();
                $table->unsignedBigInteger('approved_by')->nullable();
                $table->text('rejection_reason')->nullable();
                $table->timestamp('last_login_at')->nullable();
                $table->string('last_login_ip')->nullable();
                $table->rememberToken();
                $table->timestamps();
            });
        }

        // 2. Affiliate Commissions Table (Auditable Game Result Commissions)
        if (!Schema::hasTable('affiliate_commissions')) {
            Schema::create('affiliate_commissions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('affiliate_id')->index();
                $table->unsignedBigInteger('player_id')->nullable()->index();
                $table->string('player_username')->nullable();
                $table->string('bet_record_id')->nullable()->unique(); // prevents duplicate commission
                $table->string('game_name')->nullable();
                $table->string('result_type'); // 'loss' (player lost -> affiliate +) or 'profit' (player won -> affiliate -)
                $table->decimal('player_amount', 15, 2)->default(0.00); // Loss amount or Win/Profit amount
                $table->decimal('commission_rate', 5, 2)->default(0.00); // % applied
                $table->decimal('commission_amount', 15, 2)->default(0.00); // Positive for loss, negative for profit
                $table->decimal('balance_before', 15, 2)->default(0.00);
                $table->decimal('balance_after', 15, 2)->default(0.00);
                $table->string('status')->default('accrued'); // accrued, converted, voided
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->foreign('affiliate_id')->references('id')->on('affiliates')->onDelete('cascade');
            });
        }

        // 3. Affiliate Commission Conversions Table (Commission Balance -> Main Balance)
        if (!Schema::hasTable('affiliate_commission_conversions')) {
            Schema::create('affiliate_commission_conversions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('affiliate_id')->index();
                $table->string('conversion_reference')->unique();
                $table->decimal('amount_converted', 15, 2);
                $table->decimal('commission_balance_before', 15, 2)->default(0.00);
                $table->decimal('commission_balance_after', 15, 2)->default(0.00);
                $table->decimal('main_balance_before', 15, 2)->default(0.00);
                $table->decimal('main_balance_after', 15, 2)->default(0.00);
                $table->string('conversion_type')->default('scheduled'); // scheduled, manual_admin, instant
                $table->timestamps();

                $table->foreign('affiliate_id')->references('id')->on('affiliates')->onDelete('cascade');
            });
        }

        // 4. Affiliate Withdrawals Table (Isolated Affiliate Payout Requests)
        if (!Schema::hasTable('affiliate_withdrawals')) {
            Schema::create('affiliate_withdrawals', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('affiliate_id')->nullable()->index();
                $table->unsignedBigInteger('withdraw_method_id')->nullable();
                $table->string('payment_method_name')->nullable();
                $table->string('account_number')->nullable();
                $table->decimal('amount', 15, 2);
                $table->decimal('charge_amount', 15, 2)->default(0.00);
                $table->decimal('final_amount', 15, 2)->default(0.00);
                $table->string('status')->default('pending'); // pending, approved, rejected
                $table->text('admin_notes')->nullable();
                $table->unsignedBigInteger('processed_by')->nullable();
                $table->timestamp('processed_at')->nullable();
                $table->timestamps();
            });
        } else {
            if (!Schema::hasColumn('affiliate_withdrawals', 'affiliate_id')) {
                Schema::table('affiliate_withdrawals', function (Blueprint $table) {
                    $table->unsignedBigInteger('affiliate_id')->nullable()->index();
                });
            }
            if (!Schema::hasColumn('affiliate_withdrawals', 'withdraw_method_id')) {
                Schema::table('affiliate_withdrawals', function (Blueprint $table) {
                    $table->unsignedBigInteger('withdraw_method_id')->nullable();
                });
            }
            if (!Schema::hasColumn('affiliate_withdrawals', 'payment_method_name')) {
                Schema::table('affiliate_withdrawals', function (Blueprint $table) {
                    $table->string('payment_method_name')->nullable();
                });
            }
            if (!Schema::hasColumn('affiliate_withdrawals', 'account_number')) {
                Schema::table('affiliate_withdrawals', function (Blueprint $table) {
                    $table->string('account_number')->nullable();
                });
            }
            if (!Schema::hasColumn('affiliate_withdrawals', 'charge_amount')) {
                Schema::table('affiliate_withdrawals', function (Blueprint $table) {
                    $table->decimal('charge_amount', 15, 2)->default(0.00);
                });
            }
            if (!Schema::hasColumn('affiliate_withdrawals', 'final_amount')) {
                Schema::table('affiliate_withdrawals', function (Blueprint $table) {
                    $table->decimal('final_amount', 15, 2)->default(0.00);
                });
            }
            if (!Schema::hasColumn('affiliate_withdrawals', 'admin_notes')) {
                Schema::table('affiliate_withdrawals', function (Blueprint $table) {
                    $table->text('admin_notes')->nullable();
                });
            }
            if (!Schema::hasColumn('affiliate_withdrawals', 'processed_by')) {
                Schema::table('affiliate_withdrawals', function (Blueprint $table) {
                    $table->unsignedBigInteger('processed_by')->nullable();
                });
            }
            if (!Schema::hasColumn('affiliate_withdrawals', 'processed_at')) {
                Schema::table('affiliate_withdrawals', function (Blueprint $table) {
                    $table->timestamp('processed_at')->nullable();
                });
            }
        }

        // 5. Add affiliate_id to users and players table if not exists
        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'affiliate_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->unsignedBigInteger('affiliate_id')->nullable()->index()->after('referred_by');
            });
        }

        if (Schema::hasTable('players') && !Schema::hasColumn('players', 'affiliate_id')) {
            Schema::table('players', function (Blueprint $table) {
                $table->unsignedBigInteger('affiliate_id')->nullable()->index()->after('referred_by');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'affiliate_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('affiliate_id');
            });
        }

        if (Schema::hasTable('players') && Schema::hasColumn('players', 'affiliate_id')) {
            Schema::table('players', function (Blueprint $table) {
                $table->dropColumn('affiliate_id');
            });
        }

        Schema::dropIfExists('affiliate_withdrawals');
        Schema::dropIfExists('affiliate_commission_conversions');
        Schema::dropIfExists('affiliate_commissions');
        Schema::dropIfExists('affiliates');
    }
};
