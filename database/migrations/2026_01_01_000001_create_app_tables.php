<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Wallets
        Schema::create('wallets', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->index();
            $table->decimal('balance', 15, 2)->default(0.00);
            $table->decimal('bonus_balance', 15, 2)->default(0.00);
            $table->string('currency', 3)->default('BDT');
            $table->timestamps();
        });

        // 2. Transactions
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('type'); // deposit, withdrawal, bet, win, bonus, commission, fine
            $table->decimal('amount', 15, 2);
            $table->decimal('balance_after', 15, 2)->default(0.00);
            $table->string('description')->nullable();
            $table->string('reference_id')->nullable();
            $table->string('status')->default('completed'); // pending, completed, rejected
            $table->timestamps();
        });

        // 3. Game Categories
        Schema::create('game_categories', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique(); // hot, cricket, casino, slot, crash
            $table->string('name_bn');
            $table->string('name_en');
            $table->string('icon')->default('🎮');
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 4. Games
        Schema::create('games', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_category_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('thumbnail');
            $table->string('provider')->default('Internal');
            $table->string('game_code')->nullable();
            $table->boolean('is_hot')->default(false);
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        // 5. Sliders (Hero Carousel)
        Schema::create('sliders', function (Blueprint $table) {
            $table->id();
            $table->string('brand')->default('Default');
            $table->string('title_bn');
            $table->string('title_en')->nullable();
            $table->string('sub_bn')->nullable();
            $table->string('sub_en')->nullable();
            $table->string('gradient_class')->default('banner-1');
            $table->string('image_url')->nullable();
            $table->string('link_url')->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 6. Announcements (Ticker)
        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->text('text_bn');
            $table->text('text_en');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 7. Promotions
        Schema::create('promotions', function (Blueprint $table) {
            $table->id();
            $table->string('banner_url');
            $table->string('title_bn');
            $table->string('title_en');
            $table->text('desc_bn');
            $table->text('desc_en');
            $table->string('button_text_bn')->default('বিস্তারিত দেখুন');
            $table->string('button_text_en')->default('View Details');
            $table->string('link_url')->default('#');
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 8. Affiliate Profiles
        Schema::create('affiliate_profiles', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->index();
            $table->string('affiliate_code')->unique();
            $table->decimal('commission_rate', 5, 2)->default(10.00);
            $table->decimal('total_earnings', 15, 2)->default(0.00);
            $table->decimal('withdrawn_amount', 15, 2)->default(0.00);
            $table->timestamps();
        });

        // 9. Affiliate Withdrawals
        Schema::create('affiliate_withdrawals', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('affiliate_id')->nullable()->index();
            $table->foreignId('affiliate_profile_id')->nullable()->constrained('affiliate_profiles')->cascadeOnDelete();
            $table->unsignedBigInteger('withdraw_method_id')->nullable();
            $table->string('payment_method_name')->nullable();
            $table->string('payment_method')->nullable();
            $table->string('account_number')->nullable();
            $table->string('account_details')->nullable();
            $table->decimal('amount', 15, 2);
            $table->decimal('charge_amount', 15, 2)->default(0.00);
            $table->decimal('final_amount', 15, 2)->default(0.00);
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->text('admin_notes')->nullable();
            $table->text('admin_note')->nullable();
            $table->unsignedBigInteger('processed_by')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });

        // 10. Agent Profiles
        Schema::create('agent_profiles', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('agent_code')->unique();
            $table->decimal('credit_limit', 15, 2)->default(100000.00);
            $table->decimal('used_limit', 15, 2)->default(0.00);
            $table->decimal('commission_rate', 5, 2)->default(5.00);
            $table->timestamps();
        });

        // 11. Agent Transactions
        Schema::create('agent_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agent_id')->constrained('agent_profiles')->cascadeOnDelete();
            $table->enum('type', ['deposit', 'withdraw']);
            $table->decimal('amount', 15, 2);
            $table->decimal('fine', 15, 2)->default(0.00);
            $table->decimal('commission', 15, 2)->default(0.00);
            $table->string('target_user_identifier');
            $table->timestamps();
        });

        // 12. Deposit Methods
        Schema::create('deposit_methods', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('logo')->nullable();
            $table->string('account_number');
            $table->string('type')->default('Personal');
            $table->text('instructions_bn')->nullable();
            $table->text('instructions_en')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 13. Deposit Requests
        Schema::create('deposit_requests', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->foreignId('deposit_method_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 15, 2);
            $table->string('sender_number')->nullable();
            $table->string('transaction_id');
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->text('admin_note')->nullable();
            $table->timestamps();
        });

        // 14. Withdrawal Requests
        Schema::create('withdrawal_requests', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('payment_method');
            $table->string('account_number');
            $table->decimal('amount', 15, 2);
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->text('admin_note')->nullable();
            $table->timestamps();
        });

        // 15. Banners
        Schema::create('banners', function (Blueprint $table) {
            $table->id();
            $table->string('type')->default('sidebar');
            $table->string('title')->nullable();
            $table->string('image_url');
            $table->string('target_url')->default('#');
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 16. Settings
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        // 17. Translations
        Schema::create('translations', function (Blueprint $table) {
            $table->id();
            $table->string('group')->default('messages');
            $table->string('key');
            $table->text('text_bn');
            $table->text('text_en');
            $table->timestamps();
            $table->unique(['group', 'key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('translations');
        Schema::dropIfExists('settings');
        Schema::dropIfExists('banners');
        Schema::dropIfExists('withdrawal_requests');
        Schema::dropIfExists('deposit_requests');
        Schema::dropIfExists('deposit_methods');
        Schema::dropIfExists('agent_transactions');
        Schema::dropIfExists('agent_profiles');
        Schema::dropIfExists('affiliate_withdrawals');
        Schema::dropIfExists('affiliate_profiles');
        Schema::dropIfExists('promotions');
        Schema::dropIfExists('announcements');
        Schema::dropIfExists('sliders');
        Schema::dropIfExists('games');
        Schema::dropIfExists('game_categories');
        Schema::dropIfExists('transactions');
        Schema::dropIfExists('wallets');
    }
};
