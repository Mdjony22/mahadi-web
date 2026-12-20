<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Additive schema upgrade for dynamic gateway selection, pending invoice reopening,
 * Manual Pending tracking, and full webhook event audit/idempotency history.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('gateway_transactions')) {
            Schema::table('gateway_transactions', function (Blueprint $table) {
                if (!Schema::hasColumn('gateway_transactions', 'gateway_id')) {
                    $table->string('gateway_id', 100)->nullable()->after('method_code');
                }
                if (!Schema::hasColumn('gateway_transactions', 'payment_type')) {
                    $table->string('payment_type', 40)->nullable()->after('method_name');
                }
                if (!Schema::hasColumn('gateway_transactions', 'payment_url')) {
                    $table->text('payment_url')->nullable()->after('checkout_url');
                }
                if (!Schema::hasColumn('gateway_transactions', 'webhook_events_count')) {
                    $table->unsignedInteger('webhook_events_count')->default(0)->after('attempts');
                }
                if (!Schema::hasColumn('gateway_transactions', 'last_webhook_event')) {
                    $table->string('last_webhook_event', 80)->nullable()->after('webhook_events_count');
                }
                if (!Schema::hasColumn('gateway_transactions', 'last_webhook_at')) {
                    $table->timestamp('last_webhook_at')->nullable()->after('last_webhook_event');
                }
                if (!Schema::hasColumn('gateway_transactions', 'manual_pending_at')) {
                    $table->timestamp('manual_pending_at')->nullable()->after('last_webhook_at');
                }
            });
        }

        if (!Schema::hasTable('gateway_webhook_events')) {
            Schema::create('gateway_webhook_events', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('gateway_transaction_id')->nullable()->index();
                $table->string('delivery_id', 128)->nullable()->index();
                $table->string('event', 80);
                $table->string('incoming_status', 50)->nullable();
                $table->string('previous_status', 30)->nullable();
                $table->string('resulting_status', 30)->nullable();
                $table->boolean('is_duplicate')->default(false);
                $table->json('payload')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->timestamp('processed_at')->nullable();
                $table->timestamps();

                $table->index(['gateway_transaction_id', 'delivery_id'], 'gwe_tx_delivery_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('gateway_webhook_events');

        if (Schema::hasTable('gateway_transactions')) {
            Schema::table('gateway_transactions', function (Blueprint $table) {
                $cols = array_filter([
                    'gateway_id',
                    'payment_type',
                    'payment_url',
                    'webhook_events_count',
                    'last_webhook_event',
                    'last_webhook_at',
                    'manual_pending_at',
                ], fn ($col) => Schema::hasColumn('gateway_transactions', $col));

                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
