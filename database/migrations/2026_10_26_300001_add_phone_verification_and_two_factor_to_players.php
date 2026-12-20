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
        Schema::table('players', function (Blueprint $table) {
            if (!Schema::hasColumn('players', 'phone_verified_at')) {
                $table->timestamp('phone_verified_at')->nullable()->after('phone');
            }
            if (!Schema::hasColumn('players', 'phone_verified_number')) {
                $table->string('phone_verified_number', 30)->nullable()->after('phone_verified_at');
            }
            if (!Schema::hasColumn('players', 'two_factor_secret')) {
                $table->text('two_factor_secret')->nullable()->after('security_pin');
            }
            if (!Schema::hasColumn('players', 'two_factor_enabled')) {
                $table->boolean('two_factor_enabled')->default(false)->after('two_factor_secret');
            }
            if (!Schema::hasColumn('players', 'two_factor_confirmed_at')) {
                $table->timestamp('two_factor_confirmed_at')->nullable()->after('two_factor_enabled');
            }
            if (!Schema::hasColumn('players', 'two_factor_recovery_codes')) {
                $table->text('two_factor_recovery_codes')->nullable()->after('two_factor_confirmed_at');
            }
        });

        if (!Schema::hasTable('player_otp_verifications')) {
            Schema::create('player_otp_verifications', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('player_id')->nullable()->index();
                $table->string('phone', 30)->index();
                $table->string('otp_hash', 255);
                $table->string('purpose', 50)->index(); // phone_verification, withdrawal_verification, password_reset, registration
                $table->string('token', 100)->nullable()->index();
                $table->unsignedSmallInteger('attempts')->default(0);
                $table->timestamp('resend_available_at')->nullable();
                $table->timestamp('expires_at')->nullable()->index();
                $table->timestamp('verified_at')->nullable();
                $table->timestamp('consumed_at')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->timestamps();

                $table->index(['phone', 'purpose', 'expires_at']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('player_otp_verifications');

        Schema::table('players', function (Blueprint $table) {
            $cols = [
                'phone_verified_at',
                'phone_verified_number',
                'two_factor_secret',
                'two_factor_enabled',
                'two_factor_confirmed_at',
                'two_factor_recovery_codes',
            ];
            foreach ($cols as $col) {
                if (Schema::hasColumn('players', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
