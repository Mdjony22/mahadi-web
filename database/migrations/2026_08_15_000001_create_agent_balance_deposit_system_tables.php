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
        // 1. Add commission_balance to agents table
        Schema::table('agents', function (Blueprint $table) {
            if (!Schema::hasColumn('agents', 'commission_balance')) {
                $table->decimal('commission_balance', 15, 2)->default(0.00)->after('balance');
            }
        });

        // 2. Add commission_balance to agent_profiles table
        if (Schema::hasTable('agent_profiles')) {
            Schema::table('agent_profiles', function (Blueprint $table) {
                if (!Schema::hasColumn('agent_profiles', 'commission_balance')) {
                    $table->decimal('commission_balance', 15, 2)->default(0.00)->after('commission_rate');
                }
            });
        }

        // 3. Add agent_commission_balance to wallets table
        if (Schema::hasTable('wallets')) {
            Schema::table('wallets', function (Blueprint $table) {
                if (!Schema::hasColumn('wallets', 'agent_commission_balance')) {
                    $table->decimal('agent_commission_balance', 15, 2)->default(0.00)->after('agent_balance');
                }
            });
        }

        // 4. Create agent_payment_methods table (Separate from player withdrawal payment methods)
        if (!Schema::hasTable('agent_payment_methods')) {
            Schema::create('agent_payment_methods', function (Blueprint $table) {
                $table->id();
                $table->string('name'); // e.g. bKash Agent, Nagad Personal, Bank Transfer
                $table->string('type')->default('Mobile Banking'); // Mobile Banking, Bank Transfer, Crypto, etc.
                $table->string('account_number');
                $table->string('account_name')->nullable();
                $table->string('logo')->nullable();
                $table->text('instructions_bn')->nullable();
                $table->text('instructions_en')->nullable();
                $table->decimal('min_amount', 15, 2)->default(100.00);
                $table->decimal('max_amount', 15, 2)->default(500000.00);
                $table->decimal('deposit_charge', 5, 2)->default(0.00); // in percentage
                $table->string('badge')->nullable(); // Instant, Recommended, 24/7
                $table->string('color_theme')->default('blue'); // blue, amber, emerald, indigo
                $table->boolean('is_active')->default(true);
                $table->integer('sort_order')->default(0);
                $table->timestamps();
            });
        }

        // 5. Create agent_deposits table
        if (!Schema::hasTable('agent_deposits')) {
            Schema::create('agent_deposits', function (Blueprint $table) {
                $table->id();
                $table->string('deposit_number')->unique(); // e.g. AGDEP-20260815-ABCD
                $table->unsignedBigInteger('agent_id');
                $table->unsignedBigInteger('agent_payment_method_id')->nullable();
                $table->decimal('amount', 15, 2);
                $table->string('payment_method_name');
                $table->string('sender_number')->nullable();
                $table->string('transaction_id');
                $table->string('payment_screenshot')->nullable();
                $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
                $table->text('admin_note')->nullable();
                $table->timestamp('processed_at')->nullable();
                $table->unsignedBigInteger('processed_by_admin_id')->nullable();
                $table->timestamps();

                $table->foreign('agent_id')->references('id')->on('agents')->onDelete('cascade');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('agent_deposits');
        Schema::dropIfExists('agent_payment_methods');

        if (Schema::hasTable('wallets') && Schema::hasColumn('wallets', 'agent_commission_balance')) {
            Schema::table('wallets', function (Blueprint $table) {
                $table->dropColumn('agent_commission_balance');
            });
        }

        if (Schema::hasTable('agent_profiles') && Schema::hasColumn('agent_profiles', 'commission_balance')) {
            Schema::table('agent_profiles', function (Blueprint $table) {
                $table->dropColumn('commission_balance');
            });
        }

        if (Schema::hasTable('agents') && Schema::hasColumn('agents', 'commission_balance')) {
            Schema::table('agents', function (Blueprint $table) {
                $table->dropColumn('commission_balance');
            });
        }
    }
};
