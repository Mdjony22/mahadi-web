<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Player;
use App\Models\ActivityLog;
use App\Models\AdminAuditLog;
use App\Models\UserLoginLog;
use App\Models\BetRecord;
use App\Models\Transaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use PHPUnit\Framework\Attributes\Test;

class LogCleanupCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    #[Test]
    public function test_log_cleanup_command_purges_only_old_logs_and_preserves_recent_logs_and_player_data()
    {
        $player = Player::create([
            'username' => 'log_test_player',
            'name' => 'Log Test Player',
            'phone' => '01799887766',
            'password' => bcrypt('password'),
            'balance' => 5000.00,
            'status' => 'active',
            'is_active' => true,
        ]);

        $transaction = Transaction::create([
            'player_id' => $player->id,
            'type' => 'deposit',
            'amount' => 5000.00,
            'balance_after' => 5000.00,
            'status' => 'completed',
        ]);

        // Cutoffs:
        // ActivityLog: >24h
        // AdminAuditLog: >3 days
        // BetRecord: >24h

        // Create Old Records (beyond cutoff)
        $oldActivity = ActivityLog::create([
            'action' => 'Old Action',
            'description' => 'Old activity log entry',
            'user_type' => 'player',
            'user_id' => $player->id,
        ]);
        ActivityLog::where('id', $oldActivity->id)->update(['created_at' => now()->subHours(26)]);

        $oldAudit = AdminAuditLog::create([
            'admin_id' => $player->id,
            'action' => 'OLD_AUDIT',
            'ip_address' => '127.0.0.1',
            'details' => json_encode(['info' => 'old audit log']),
        ]);
        AdminAuditLog::where('id', $oldAudit->id)->update(['created_at' => now()->subDays(4)]);

        $oldBet = BetRecord::create([
            'player_id' => $player->id,
            'bet_id' => 'BET-OLD-001',
            'game_name' => 'Crash Test',
            'provider' => 'Internal',
            'amount' => 100.00,
            'win_amount' => 0.00,
            'status' => 'settled',
        ]);
        BetRecord::where('id', $oldBet->id)->update(['created_at' => now()->subHours(26)]);

        // Create Recent Records (within cutoff)
        $recentActivity = ActivityLog::create([
            'action' => 'Recent Action',
            'description' => 'Recent activity log entry',
            'user_type' => 'player',
            'user_id' => $player->id,
        ]);
        ActivityLog::where('id', $recentActivity->id)->update(['created_at' => now()->subHours(2)]);

        $recentAudit = AdminAuditLog::create([
            'admin_id' => $player->id,
            'action' => 'RECENT_AUDIT',
            'ip_address' => '127.0.0.1',
            'details' => json_encode(['info' => 'recent audit log']),
        ]);
        AdminAuditLog::where('id', $recentAudit->id)->update(['created_at' => now()->subDays(1)]);

        $recentBet = BetRecord::create([
            'player_id' => $player->id,
            'bet_id' => 'BET-RECENT-001',
            'game_name' => 'Crash Test',
            'provider' => 'Internal',
            'amount' => 50.00,
            'win_amount' => 100.00,
            'status' => 'settled',
        ]);
        BetRecord::where('id', $recentBet->id)->update(['created_at' => now()->subHours(2)]);

        // Execute Command
        $exitCode = Artisan::call('logs:cleanup');
        $this->assertEquals(0, $exitCode);

        // Assert Old Records Are Purged per Retention Policy
        $this->assertDatabaseMissing('activity_logs', ['id' => $oldActivity->id]);
        // Financial audit trail and bet history are retained (needed for callback idempotency)
        $this->assertDatabaseHas('admin_audit_logs', ['id' => $oldAudit->id]);
        $this->assertDatabaseHas('bet_records', ['id' => $oldBet->id]);

        // Assert Recent Records Are Preserved
        $this->assertDatabaseHas('activity_logs', ['id' => $recentActivity->id]);
        $this->assertDatabaseHas('admin_audit_logs', ['id' => $recentAudit->id]);
        $this->assertDatabaseHas('bet_records', ['id' => $recentBet->id]);

        // Assert Crucial Player and Financial Data Remains 100% Intact
        $this->assertDatabaseHas('players', ['id' => $player->id, 'balance' => 5000.00]);
        $this->assertDatabaseHas('transactions', ['id' => $transaction->id, 'amount' => 5000.00]);
    }
}
