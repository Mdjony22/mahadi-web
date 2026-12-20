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
        // 1. Create referral_accounts table
        if (!Schema::hasTable('referral_accounts')) {
            Schema::create('referral_accounts', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('player_id')->nullable()->unique()->comment('Linked player account');
                $table->string('username', 100)->unique();
                $table->string('password', 255);
                $table->string('referral_code', 50)->unique();
                $table->string('phone', 50)->nullable();
                $table->string('email', 255)->nullable();
                $table->decimal('balance', 15, 2)->default(0.00);
                $table->decimal('total_earned', 15, 2)->default(0.00);
                $table->decimal('total_transferred', 15, 2)->default(0.00);
                $table->string('status', 30)->default('active'); // 'active', 'suspended'
                $table->rememberToken();
                $table->timestamp('last_login_at')->nullable();
                $table->string('last_login_ip', 45)->nullable();
                $table->timestamps();

                $table->index('referral_code');
                $table->index('status');
                $table->index('phone');

                $table->foreign('player_id')
                    ->references('id')
                    ->on('players')
                    ->onDelete('set null');
            });
        }

        // 2. Add referral_account_id to players table if not present
        if (Schema::hasTable('players') && !Schema::hasColumn('players', 'referral_account_id')) {
            Schema::table('players', function (Blueprint $table) {
                $table->unsignedBigInteger('referral_account_id')->nullable()->after('referral_code');
                $table->index('referral_account_id');
                $table->foreign('referral_account_id')
                    ->references('id')
                    ->on('referral_accounts')
                    ->onDelete('set null');
            });
        }

        // 3. Create referral_commissions (ledger) table
        if (!Schema::hasTable('referral_commissions')) {
            Schema::create('referral_commissions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('referral_account_id');
                $table->unsignedBigInteger('player_id')->comment('Referred player who placed the bet');
                $table->unsignedBigInteger('bet_record_id')->nullable();
                $table->string('bet_id', 255);
                $table->string('game_name', 255)->nullable();
                $table->decimal('bet_amount', 15, 2);
                $table->decimal('commission_rate', 5, 2)->default(2.00);
                $table->decimal('commission_amount', 15, 2);
                $table->string('status', 30)->default('credited'); // 'credited', 'reversed'
                $table->timestamp('reversed_at')->nullable();
                $table->string('reversal_reason', 255)->nullable();
                $table->timestamps();

                $table->index(['referral_account_id', 'status']);
                $table->index(['player_id', 'status']);
                $table->index('bet_id');
                $table->index('created_at');

                $table->foreign('referral_account_id')
                    ->references('id')
                    ->on('referral_accounts')
                    ->onDelete('cascade');

                $table->foreign('player_id')
                    ->references('id')
                    ->on('players')
                    ->onDelete('cascade');
            });
        }

        // 4. Create referral_transfers (money transfer audit log) table
        if (!Schema::hasTable('referral_transfers')) {
            Schema::create('referral_transfers', function (Blueprint $table) {
                $table->id();
                $table->string('transfer_reference', 64)->unique();
                $table->unsignedBigInteger('referral_account_id');
                $table->unsignedBigInteger('player_id')->comment('Destination player account');
                $table->decimal('amount', 15, 2);
                $table->decimal('balance_before', 15, 2);
                $table->decimal('balance_after', 15, 2);
                $table->decimal('player_balance_before', 15, 2);
                $table->decimal('player_balance_after', 15, 2);
                $table->string('status', 30)->default('completed');
                $table->string('ip_address', 45)->nullable();
                $table->timestamps();

                $table->index('referral_account_id');
                $table->index('player_id');
                $table->index('created_at');

                $table->foreign('referral_account_id')
                    ->references('id')
                    ->on('referral_accounts')
                    ->onDelete('cascade');

                $table->foreign('player_id')
                    ->references('id')
                    ->on('players')
                    ->onDelete('cascade');
            });
        }

        // 5. Seed default settings for referral system if missing
        $defaults = [
            'referral_commission_rate' => '2.00',
            'referral_min_transfer' => '50.00',
            'referral_max_transfer' => '50000.00',
            'referral_registration_enabled' => '1',
        ];

        foreach ($defaults as $key => $val) {
            $existing = DB::table('settings')->where('key', $key)->first();
            if (!$existing) {
                DB::table('settings')->insert([
                    'key' => $key,
                    'value' => $val,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('referral_transfers');
        Schema::dropIfExists('referral_commissions');
        if (Schema::hasTable('players') && Schema::hasColumn('players', 'referral_account_id')) {
            Schema::table('players', function (Blueprint $table) {
                $table->dropForeign(['referral_account_id']);
                $table->dropColumn('referral_account_id');
            });
        }
        Schema::dropIfExists('referral_accounts');
        Schema::enableForeignKeyConstraints();
    }
};
