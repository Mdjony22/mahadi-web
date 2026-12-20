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
        if (Schema::hasTable('players') && !Schema::hasColumn('players', 'kyc_status')) {
            Schema::table('players', function (Blueprint $table) {
                $table->string('kyc_status', 30)->default('unverified')->after('status')->index();
            });

            // If player already has phone_verified_at set, mark kyc_status as verified
            DB::table('players')
                ->whereNotNull('phone_verified_at')
                ->update(['kyc_status' => 'verified']);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('players') && Schema::hasColumn('players', 'kyc_status')) {
            Schema::table('players', function (Blueprint $table) {
                $table->dropColumn('kyc_status');
            });
        }
    }
};

