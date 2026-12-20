<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. User table enhancements
        Schema::table('users', function (Blueprint $table) {
            $table->string('security_pin')->nullable()->after('password');
            $table->string('two_factor_secret')->nullable()->after('security_pin');
            $table->boolean('two_factor_enabled')->default(false)->after('two_factor_secret');
            $table->timestamp('phone_verified_at')->nullable()->after('email_verified_at');
            $table->string('status')->default('active')->after('is_active'); // active, suspended, blocked
            $table->timestamp('last_login_at')->nullable();
            $table->string('last_login_ip')->nullable();
        });

        // 2. Wallet enhancements
        Schema::table('wallets', function (Blueprint $table) {
            $table->decimal('referral_balance', 15, 2)->default(0.00)->after('bonus_balance');
            $table->decimal('affiliate_balance', 15, 2)->default(0.00)->after('referral_balance');
            $table->decimal('agent_balance', 15, 2)->default(0.00)->after('affiliate_balance');
            $table->decimal('total_deposited', 15, 2)->default(0.00)->after('agent_balance');
            $table->decimal('total_withdrawn', 15, 2)->default(0.00)->after('total_deposited');
        });

        // 3. Deposit Methods Enhancements
        Schema::table('deposit_methods', function (Blueprint $table) {
            $table->decimal('min_amount', 15, 2)->default(100.00)->after('type');
            $table->decimal('max_amount', 15, 2)->default(50000.00)->after('min_amount');
            $table->string('processing_time')->default('Instant')->after('max_amount');
            $table->string('qr_code')->nullable()->after('processing_time');
        });

        // 4. Withdraw Methods
        Schema::create('withdraw_methods', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('logo')->nullable();
            $table->decimal('min_amount', 15, 2)->default(100.00);
            $table->decimal('max_amount', 15, 2)->default(50000.00);
            $table->decimal('charge_percentage', 5, 2)->default(0.00);
            $table->decimal('charge_fixed', 15, 2)->default(0.00);
            $table->string('processing_time')->default('15-30 Minutes');
            $table->text('instructions_bn')->nullable();
            $table->text('instructions_en')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 5. Referral Levels
        Schema::create('referral_levels', function (Blueprint $table) {
            $table->id();
            $table->integer('level_number');
            $table->decimal('commission_percentage', 5, 2);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 6. User Login Logs
        Schema::create('user_login_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->index();
            $table->string('ip_address')->nullable();
            $table->text('user_agent')->nullable();
            $table->string('device')->nullable();
            $table->timestamp('logged_in_at');
            $table->timestamps();
        });

        // 7. Notifications
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->index();
            $table->string('title');
            $table->text('message');
            $table->string('type')->default('info'); // info, deposit, withdraw, bonus, security
            $table->boolean('is_read')->default(false);
            $table->timestamps();
        });

        // 8. Bonuses
        Schema::create('bonuses', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('type'); // signup, deposit, referral, promo, cashback, manual
            $table->decimal('amount', 15, 2);
            $table->string('code')->nullable();
            $table->decimal('min_deposit', 15, 2)->default(0.00);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 9. User Bonuses
        Schema::create('user_bonuses', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->index();
            $table->foreignId('bonus_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('amount', 15, 2);
            $table->string('status')->default('claimed'); // claimed, used, expired
            $table->timestamps();
        });

        // 10. Admin Audit Logs
        Schema::create('admin_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('admin_id')->index();
            $table->string('action');
            $table->string('target_type')->nullable();
            $table->unsignedBigInteger('target_id')->nullable();
            $table->string('ip_address')->nullable();
            $table->text('details')->nullable();
            $table->timestamps();
        });

        // 11. Enhance Deposit Requests & Withdrawal Requests for payment proof images and dynamic method link
        Schema::table('deposit_requests', function (Blueprint $table) {
            $table->string('payment_screenshot')->nullable()->after('transaction_id');
        });

        Schema::table('withdrawal_requests', function (Blueprint $table) {
            $table->decimal('charge', 15, 2)->default(0.00)->after('amount');
            $table->decimal('net_amount', 15, 2)->default(0.00)->after('charge');
        });
    }

    public function down(): void
    {
        Schema::table('withdrawal_requests', function (Blueprint $table) {
            $table->dropColumn(['charge', 'net_amount']);
        });

        Schema::table('deposit_requests', function (Blueprint $table) {
            $table->dropColumn('payment_screenshot');
        });

        Schema::dropIfExists('admin_audit_logs');
        Schema::dropIfExists('user_bonuses');
        Schema::dropIfExists('bonuses');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('user_login_logs');
        Schema::dropIfExists('referral_levels');
        Schema::dropIfExists('withdraw_methods');

        Schema::table('deposit_methods', function (Blueprint $table) {
            $table->dropColumn(['min_amount', 'max_amount', 'processing_time', 'qr_code']);
        });

        Schema::table('wallets', function (Blueprint $table) {
            $table->dropColumn([
                'referral_balance',
                'affiliate_balance',
                'agent_balance',
                'total_deposited',
                'total_withdrawn',
            ]);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'security_pin',
                'two_factor_secret',
                'two_factor_enabled',
                'phone_verified_at',
                'status',
                'last_login_at',
                'last_login_ip',
            ]);
        });
    }
};
