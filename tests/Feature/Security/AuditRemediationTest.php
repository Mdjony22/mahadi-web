<?php

namespace Tests\Feature\Security;

use App\Models\ActivityLog;
use App\Models\Admin;
use App\Models\AdminAuditLog;
use App\Models\BetRecord;
use App\Models\DepositMethod;
use App\Models\Permission;
use App\Models\Player;
use App\Models\Role;
use App\Services\SoftApiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Regression tests for the findings fixed after the 2026-12-03 audit (see /audit).
 */
class AuditRemediationTest extends TestCase
{
    use RefreshDatabase;

    private function makePlayer(string $username = 'sec_player', float $balance = 100.00): Player
    {
        return Player::create([
            'name' => 'Security Player',
            'username' => $username,
            'phone' => '017' . str_pad((string) random_int(0, 99999999), 8, '0', STR_PAD_LEFT),
            'email' => $username . '@example.test',
            'password' => Hash::make('secret123'),
            'status' => 'active',
            'is_active' => true,
            'balance' => $balance,
        ]);
    }

    /* ---------- SEC-01: game callback authentication ---------- */

    public function test_unsigned_plain_win_callback_is_rejected_and_balance_unchanged(): void
    {
        $player = $this->makePlayer();

        $this->postJson('/api/game/callback', [
            'member_account' => $player->username,
            'action' => 'win',
            'win_amount' => 5000,
            'serial_number' => 'FORGED-1',
        ])->assertStatus(401);

        $this->assertEquals(100.00, (float) $player->fresh()->balance);
    }

    public function test_unsigned_refund_on_notify_alias_is_rejected(): void
    {
        $player = $this->makePlayer();

        $this->postJson('/notify', [
            'member_account' => $player->username,
            'action' => 'refund',
            'refund_amount' => 777,
            'serial_number' => 'NEVER-PLACED-1',
        ])->assertStatus(401);

        $this->assertEquals(100.00, (float) $player->fresh()->balance);
    }

    public function test_wrong_token_is_rejected(): void
    {
        $player = $this->makePlayer();

        $this->postJson('/api/game/callback?token=not-the-real-token', [
            'member_account' => $player->username,
            'action' => 'win',
            'win_amount' => 50,
            'serial_number' => 'WRONG-TOKEN-1',
        ])->assertStatus(401);

        $this->assertEquals(100.00, (float) $player->fresh()->balance);
    }

    public function test_callback_with_valid_token_is_still_processed(): void
    {
        $player = $this->makePlayer();
        $token = SoftApiService::getCallbackToken();

        $this->postJson('/api/game/callback?token=' . $token, [
            'member_account' => $player->username,
            'action' => 'win',
            'win_amount' => 25,
            'serial_number' => 'LEGIT-' . uniqid(),
        ])->assertStatus(200);

        $this->assertEquals(125.00, (float) $player->fresh()->balance);
    }

    public function test_encrypted_callback_is_still_processed(): void
    {
        $player = $this->makePlayer();
        $config = SoftApiService::getConfig();
        $payload = SoftApiService::encrypt([
            'member_account' => $player->username,
            'action' => 'win',
            'win_amount' => 10,
            'serial_number' => 'ENC-' . uniqid(),
        ], $config['api_secret']);

        $this->postJson('/api/game/callback', ['payload' => $payload])->assertStatus(200);

        $this->assertEquals(110.00, (float) $player->fresh()->balance);
    }

    /* ---------- SEC-04: flash message XSS / username rules ---------- */

    public function test_script_username_is_rejected_at_registration(): void
    {
        $this->postJson('/api/player/register', [
            'name' => 'X',
            'username' => 'zz</script><script>alert(1)</script>',
            'phone' => '01711111119',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertStatus(422)->assertJsonValidationErrors('username');
    }

    public function test_numeric_username_is_rejected_at_registration(): void
    {
        $this->postJson('/api/player/register', [
            'name' => 'X',
            'username' => '57',
            'phone' => '01711111118',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertStatus(422)->assertJsonValidationErrors('username');
    }

    public function test_legacy_script_username_is_escaped_in_admin_flash_message(): void
    {
        $player = $this->makePlayer('legacy_user');
        // Simulate an account created before the username rule existed
        Player::whereKey($player->id)->update(['username' => 'zz</script><script>alert(1)</script>']);

        $admin = Admin::firstOrCreate(
            ['username' => 'admin'],
            ['name' => 'Super Admin', 'email' => 'admin@example.com', 'phone' => '01700000000', 'password' => Hash::make('password'), 'role' => 'superadmin', 'status' => 'active', 'is_active' => true]
        );

        $html = $this->actingAs($admin, 'admin')
            ->from('/admin/dashboard')
            ->followingRedirects()
            ->post("/admin/users/{$player->id}/balance", [
                'type' => 'add', 'amount' => 1, 'wallet_type' => 'main', 'reason' => 'audit',
            ])
            ->getContent();

        $this->assertStringNotContainsString('</script><script>alert(1)</script>', $html);
    }

    /* ---------- SEC-05: upload extension ---------- */

    public function test_deposit_screenshot_named_html_is_not_stored_as_html(): void
    {
        $tmpPublic = storage_path('framework/testing/audit_public_' . uniqid());
        File::ensureDirectoryExists($tmpPublic);
        $this->app->usePublicPath($tmpPublic);

        try {
            $player = $this->makePlayer('upload_user', 0);
            $method = DepositMethod::create([
                'name' => 'bKash', 'account_number' => '01700000000', 'is_active' => true,
                'charge_percentage' => 0, 'charge_fixed' => 0, 'min_amount' => 1, 'max_amount' => 100000,
            ]);

            $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
            $tmp = tempnam(sys_get_temp_dir(), 'sec');
            file_put_contents($tmp, $png . '<script>alert(document.domain)</script>');
            $file = new UploadedFile($tmp, 'proof.html', 'image/png', null, true);

            $res = $this->actingAs($player, 'player')->post('/api/player/deposit/submit', [
                'deposit_method_id' => $method->id, 'amount' => 100, 'transaction_id' => 'SECTRX1',
                'payment_screenshot' => $file,
            ], ['Accept' => 'application/json']);

            $res->assertStatus(200);
            $path = (string) $res->json('deposit.payment_screenshot');
            $this->assertStringEndsWith('.png', $path);
            $this->assertStringNotContainsString('.html', $path);
        } finally {
            File::deleteDirectory($tmpPublic);
        }
    }

    /* ---------- SEC-06: staff privilege boundaries ---------- */

    private function makeStaffManager(): Admin
    {
        $perm = Permission::firstOrCreate(['slug' => 'manage_staff'], ['name' => 'Manage Staff', 'module' => 'staff']);
        $role = Role::firstOrCreate(['slug' => 'staff-manager'], ['name' => 'Staff Manager', 'description' => 'test']);
        $role->permissions()->syncWithoutDetaching([$perm->id]);

        $staff = Admin::create([
            'name' => 'Staff Manager', 'username' => 'staff_mgr', 'email' => 'mgr@example.test',
            'password' => Hash::make('secret123'), 'is_active' => true, 'status' => 'active', 'role' => 'subadmin',
        ]);
        $staff->roles()->sync([$role->id]);

        return $staff;
    }

    public function test_non_super_staff_cannot_impersonate_super_admin(): void
    {
        $staff = $this->makeStaffManager();
        $superAdmin = Admin::firstOrCreate(
            ['username' => 'admin'],
            ['name' => 'Super Admin', 'email' => 'admin@example.com', 'phone' => '01700000000', 'password' => Hash::make('password'), 'role' => 'superadmin', 'status' => 'active', 'is_active' => true]
        );

        $this->actingAs($staff, 'admin')
            ->post("/admin/staff/{$superAdmin->id}/login-as");

        $this->assertEquals($staff->id, auth('admin')->id());
    }

    public function test_non_super_staff_cannot_create_super_admin(): void
    {
        $staff = $this->makeStaffManager();
        $superRole = Role::firstOrCreate(['slug' => 'super-admin'], ['name' => 'Super Admin', 'description' => 'Full']);

        $this->actingAs($staff, 'admin')->post('/admin/staff/store', [
            'name' => 'Evil', 'username' => 'evil_root', 'password' => 'secret123',
            'role_id' => $superRole->id, 'status' => 'active',
        ]);

        $this->assertDatabaseMissing('admins', ['username' => 'evil_root']);
    }

    /* ---------- SEC-09: login throttling ---------- */

    public function test_admin_login_is_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/login', ['username' => 'admin', 'password' => 'wrong-' . $i]);
        }

        $this->post('/admin/login', ['username' => 'admin', 'password' => 'wrong-final'])
            ->assertStatus(429);
    }

    /* ---------- DB-01: retention ---------- */

    public function test_cleanup_keeps_bet_records_and_admin_audit_logs(): void
    {
        $player = $this->makePlayer('retention_user');

        $bet = BetRecord::create([
            'user_id' => $player->id, 'player_id' => $player->id, 'game_uid' => '1', 'game_name' => 'G',
            'bet_id' => 'BET-RET-1', 'serial_number' => 'RET-1', 'amount' => 10, 'win_amount' => 0,
            'turnover_amount' => 10, 'status' => 'loss',
        ]);
        BetRecord::whereKey($bet->id)->update(['created_at' => now()->subDays(10)]);

        $audit = AdminAuditLog::create(['admin_id' => 1, 'action' => 'TEST', 'ip_address' => '127.0.0.1', 'details' => '{}']);
        AdminAuditLog::whereKey($audit->id)->update(['created_at' => now()->subDays(10)]);

        $this->assertEquals(0, Artisan::call('logs:cleanup'));

        $this->assertDatabaseHas('bet_records', ['id' => $bet->id]);
        $this->assertDatabaseHas('admin_audit_logs', ['id' => $audit->id]);
    }
}
