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
        if (!Schema::hasTable('referral_commissions')) {
            Schema::create('referral_commissions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('referrer_id')->constrained('users')->onDelete('cascade');
                $table->foreignId('referred_user_id')->constrained('users')->onDelete('cascade');
                $table->unsignedBigInteger('deposit_request_id')->nullable();
                $table->decimal('deposit_amount', 15, 2)->default(0.00);
                $table->decimal('commission_rate', 5, 2)->default(0.00);
                $table->decimal('commission_amount', 15, 2)->default(0.00);
                $table->string('status', 50)->default('completed');
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('referral_commissions');
    }
};
