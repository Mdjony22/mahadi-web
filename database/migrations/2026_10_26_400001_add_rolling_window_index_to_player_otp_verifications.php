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
        if (Schema::hasTable('player_otp_verifications')) {
            Schema::table('player_otp_verifications', function (Blueprint $table) {
                // Add compound indexes for high-speed rolling 60-minute window queries
                $table->index(['phone', 'created_at'], 'idx_pov_phone_created_at');
                $table->index(['player_id', 'created_at'], 'idx_pov_player_created_at');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('player_otp_verifications')) {
            Schema::table('player_otp_verifications', function (Blueprint $table) {
                $table->dropIndex('idx_pov_phone_created_at');
                $table->dropIndex('idx_pov_player_created_at');
            });
        }
    }
};
