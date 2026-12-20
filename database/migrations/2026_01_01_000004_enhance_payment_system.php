<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Enhance deposit_methods table
        Schema::table('deposit_methods', function (Blueprint $table) {
            if (!Schema::hasColumn('deposit_methods', 'account_name')) {
                $table->string('account_name')->nullable()->after('account_number');
            }
            if (!Schema::hasColumn('deposit_methods', 'deposit_charge')) {
                $table->decimal('deposit_charge', 5, 2)->default(0.00)->after('max_amount');
            }
            if (!Schema::hasColumn('deposit_methods', 'badge')) {
                $table->string('badge')->nullable()->after('processing_time'); // Recommended, Popular, Instant
            }
            if (!Schema::hasColumn('deposit_methods', 'color_theme')) {
                $table->string('color_theme')->default('amber')->after('badge');
            }
            if (!Schema::hasColumn('deposit_methods', 'notes')) {
                $table->text('notes')->nullable()->after('instructions_en');
            }
            if (!Schema::hasColumn('deposit_methods', 'display_order')) {
                $table->integer('display_order')->default(0)->after('is_active');
            }
        });

        // 2. Enhance deposit_requests table
        Schema::table('deposit_requests', function (Blueprint $table) {
            if (!Schema::hasColumn('deposit_requests', 'reference_number')) {
                $table->string('reference_number')->nullable()->after('transaction_id');
            }
            if (!Schema::hasColumn('deposit_requests', 'charge_amount')) {
                $table->decimal('charge_amount', 10, 2)->default(0.00)->after('amount');
            }
            if (!Schema::hasColumn('deposit_requests', 'payable_amount')) {
                $table->decimal('payable_amount', 10, 2)->default(0.00)->after('charge_amount');
            }
            if (!Schema::hasColumn('deposit_requests', 'expires_at')) {
                $table->timestamp('expires_at')->nullable()->after('payment_screenshot');
            }
        });
    }

    public function down(): void
    {
        // Non-destructive down method
    }
};
