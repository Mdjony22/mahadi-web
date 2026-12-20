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
        $isMySql = DB::getDriverName() === 'mysql';

        Schema::disableForeignKeyConstraints();
        if ($isMySql) {
            DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        }

        // ---------------------------------------------------------------------
        // 1. SAFELY ARCHIVE ACTIVE USERS TABLE BEFORE ANY MODIFICATIONS
        // ---------------------------------------------------------------------
        if ($isMySql && !Schema::hasTable('archive_users') && Schema::hasTable('users')) {
            DB::statement('CREATE TABLE archive_users LIKE users');
            DB::statement('INSERT INTO archive_users SELECT * FROM users');
        }

        // ---------------------------------------------------------------------
        // 2. DISCONNECT FOREIGN KEYS TO USERS TABLE ACROSS ALL MODULES
        // ---------------------------------------------------------------------

        // A. admin_audit_logs
        if (Schema::hasTable('admin_audit_logs')) {
            $this->dropFkIfExists('admin_audit_logs', 'admin_audit_logs_admin_id_foreign');
        }

        // B. agent_profiles: connect properly to agents table
        if (Schema::hasTable('agent_profiles')) {
            if (!Schema::hasColumn('agent_profiles', 'agent_id')) {
                Schema::table('agent_profiles', function (Blueprint $table) {
                    $table->unsignedBigInteger('agent_id')->nullable()->after('id')->index();
                });
            }

            // Backfill agent_id by matching agent_code or user username with agents table
            if ($isMySql) {
                DB::statement("
                    UPDATE agent_profiles ap
                    JOIN agents a ON ap.agent_code = a.code
                    SET ap.agent_id = a.id
                    WHERE ap.agent_id IS NULL
                ");

                if (Schema::hasTable('users')) {
                    DB::statement("
                        UPDATE agent_profiles ap
                        JOIN users u ON ap.user_id = u.id
                        JOIN agents a ON u.username = a.username
                        SET ap.agent_id = a.id
                        WHERE ap.agent_id IS NULL
                    ");
                }
            }

            $this->dropFkIfExists('agent_profiles', 'agent_profiles_user_id_foreign');
        }

        // C. deposit_requests
        if (Schema::hasTable('deposit_requests')) {
            $this->dropFkIfExists('deposit_requests', 'deposit_requests_user_id_foreign');

            // Backfill any missing player_id on deposit_requests from players matching users
            if ($isMySql && Schema::hasTable('users') && Schema::hasTable('players')) {
                DB::statement("
                    UPDATE deposit_requests dr
                    JOIN users u ON dr.user_id = u.id
                    JOIN players p ON u.username = p.username
                    SET dr.player_id = p.id
                    WHERE dr.player_id IS NULL
                ");
            }
        }

        // D. withdrawal_requests
        if (Schema::hasTable('withdrawal_requests')) {
            $this->dropFkIfExists('withdrawal_requests', 'withdrawal_requests_user_id_foreign');

            // Backfill any missing player_id on withdrawal_requests from players matching users
            if ($isMySql && Schema::hasTable('users') && Schema::hasTable('players')) {
                DB::statement("
                    UPDATE withdrawal_requests wr
                    JOIN users u ON wr.user_id = u.id
                    JOIN players p ON u.username = p.username
                    SET wr.player_id = p.id
                    WHERE wr.player_id IS NULL
                ");
            }
        }

        // E. transactions
        if (Schema::hasTable('transactions')) {
            $this->dropFkIfExists('transactions', 'transactions_user_id_foreign');

            // Backfill any missing player_id on transactions
            if ($isMySql && Schema::hasTable('users') && Schema::hasTable('players')) {
                DB::statement("
                    UPDATE transactions t
                    JOIN users u ON t.user_id = u.id
                    JOIN players p ON u.username = p.username
                    SET t.player_id = p.id
                    WHERE t.player_id IS NULL
                ");
            }
        }

        // F. notifications
        if (Schema::hasTable('notifications')) {
            if (!Schema::hasColumn('notifications', 'player_id')) {
                Schema::table('notifications', function (Blueprint $table) {
                    $table->unsignedBigInteger('player_id')->nullable()->after('user_id')->index();
                });
            }

            $this->dropFkIfExists('notifications', 'notifications_user_id_foreign');

            if ($isMySql && Schema::hasTable('users') && Schema::hasTable('players')) {
                DB::statement("
                    UPDATE notifications n
                    JOIN users u ON n.user_id = u.id
                    JOIN players p ON u.username = p.username
                    SET n.player_id = p.id
                    WHERE n.player_id IS NULL
                ");
            }
        }

        // G. media_files
        if (Schema::hasTable('media_files')) {
            $this->dropFkIfExists('media_files', 'media_files_uploaded_by_foreign');
        }

        // H. user_bonuses
        if (Schema::hasTable('user_bonuses')) {
            if (!Schema::hasColumn('user_bonuses', 'player_id')) {
                Schema::table('user_bonuses', function (Blueprint $table) {
                    $table->unsignedBigInteger('player_id')->nullable()->after('user_id')->index();
                });
            }

            $this->dropFkIfExists('user_bonuses', 'user_bonuses_user_id_foreign');

            if ($isMySql && Schema::hasTable('users') && Schema::hasTable('players')) {
                DB::statement("
                    UPDATE user_bonuses ub
                    JOIN users u ON ub.user_id = u.id
                    JOIN players p ON u.username = p.username
                    SET ub.player_id = p.id
                    WHERE ub.player_id IS NULL
                ");
            }
        }

        // I. user_login_logs
        if (Schema::hasTable('user_login_logs')) {
            if (!Schema::hasColumn('user_login_logs', 'player_id')) {
                Schema::table('user_login_logs', function (Blueprint $table) {
                    $table->unsignedBigInteger('player_id')->nullable()->after('user_id')->index();
                });
            }

            $this->dropFkIfExists('user_login_logs', 'user_login_logs_user_id_foreign');

            if ($isMySql && Schema::hasTable('users') && Schema::hasTable('players')) {
                DB::statement("
                    UPDATE user_login_logs ull
                    JOIN users u ON ull.user_id = u.id
                    JOIN players p ON u.username = p.username
                    SET ull.player_id = p.id
                    WHERE ull.player_id IS NULL
                ");
            }
        }

        // J. role_user (legacy pivot replaced by admin_role)
        if (Schema::hasTable('role_user')) {
            $this->dropFkIfExists('role_user', 'role_user_user_id_foreign');
            Schema::dropIfExists('role_user');
        }

        // K. wallets (decoupled and replaced by direct balance fields on players and agents)
        if (Schema::hasTable('wallets')) {
            $this->dropFkIfExists('wallets', 'wallets_user_id_foreign');
            Schema::dropIfExists('wallets');
        }

        // ---------------------------------------------------------------------
        // 3. REMOVE THE ENTIRE AFFILIATE SYSTEM AND RELATED REFERRAL TABLES
        // ---------------------------------------------------------------------
        $affiliateTables = [
            'referral_commissions',
            'referral_levels',
            'affiliate_commission_conversions',
            'affiliate_commissions',
            'affiliate_withdrawals',
            'affiliate_profiles',
            'affiliates',
        ];

        foreach ($affiliateTables as $tableName) {
            Schema::dropIfExists($tableName);
        }

        // Remove affiliate_id column from players if it exists
        if (Schema::hasTable('players') && Schema::hasColumn('players', 'affiliate_id')) {
            Schema::table('players', function (Blueprint $table) {
                try {
                    $table->dropIndex(['affiliate_id']);
                } catch (\Throwable $e) {
                    // Ignore if index does not exist
                }
                $table->dropColumn('affiliate_id');
            });
        }

        // ---------------------------------------------------------------------
        // 4. REMOVE THE CLEARS TABLE
        // ---------------------------------------------------------------------
        Schema::dropIfExists('clears');

        // ---------------------------------------------------------------------
        // 5. ELIMINATE THE SHARED USERS TABLE AS AN ACTIVE ACCOUNT SYSTEM
        // ---------------------------------------------------------------------
        if (Schema::hasTable('users')) {
            $this->dropFkIfExists('users', 'users_referred_by_foreign');
            Schema::dropIfExists('users');
        }

        if ($isMySql) {
            DB::statement('SET FOREIGN_KEY_CHECKS=1;');
        }
        Schema::enableForeignKeyConstraints();
    }

    /**
     * Helper to safely drop foreign keys if they exist in MySQL.
     */
    private function dropFkIfExists(string $tableName, string $constraintName): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        $fkExists = DB::select("
            SELECT CONSTRAINT_NAME 
            FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE 
            WHERE TABLE_SCHEMA = DATABASE() 
              AND TABLE_NAME = ? 
              AND CONSTRAINT_NAME = ?
        ", [$tableName, $constraintName]);

        if (!empty($fkExists)) {
            DB::statement("ALTER TABLE `{$tableName}` DROP FOREIGN KEY `{$constraintName}`");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'mysql' && Schema::hasTable('archive_users') && !Schema::hasTable('users')) {
            DB::statement('CREATE TABLE users LIKE archive_users');
            DB::statement('INSERT INTO users SELECT * FROM archive_users');
        }
    }
};
