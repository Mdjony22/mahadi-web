<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tracks automatic (MHPay) deposit sessions and payouts. Additive only: the existing manual
 * deposit_requests / withdrawal_requests tables are not altered. A successful gateway deposit is
 * mirrored into deposit_requests (status approved) and a payout is linked to its withdrawal_requests row.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('gateway_transactions')) {
            return;
        }

        Schema::create('gateway_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('gateway', 30)->default('mhpay');
            $table->string('type', 20); // deposit | withdraw
            $table->unsignedBigInteger('player_id')->index();

            // Our own reference: externalOrderId (deposit) / referenceId + idempotencyKey (withdraw)
            $table->string('reference', 64)->unique();
            $table->string('idempotency_key', 100)->nullable();

            // Gateway references
            $table->string('tracking_uuid', 100)->nullable()->unique();   // deposit
            $table->string('request_ref', 100)->nullable()->unique();     // withdraw
            $table->string('gateway_transaction_id', 100)->nullable();
            $table->string('customer_trx_id', 100)->nullable();

            $table->string('method_code', 50)->nullable();
            $table->string('method_name', 100)->nullable();
            $table->decimal('amount', 15, 2);
            $table->decimal('paid_amount', 15, 2)->nullable();
            $table->decimal('total_deduction', 15, 2)->nullable();
            $table->string('currency', 10)->default('BDT');

            // Local lifecycle: initiating, pending, submitting, submit_unknown, success, failed, cancelled, expired, needs_review
            $table->string('status', 30)->default('pending')->index();
            $table->string('gateway_status', 30)->nullable();

            $table->text('checkout_url')->nullable();
            $table->json('account_details')->nullable();
            $table->unsignedBigInteger('deposit_request_id')->nullable()->index();
            $table->unsignedBigInteger('withdrawal_request_id')->nullable()->index();

            $table->unsignedInteger('attempts')->default(0);
            $table->timestamp('last_checked_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->text('last_error')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['type', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gateway_transactions');
    }
};
