<?php

namespace Tests\Feature\Security;

use App\Models\Admin;
use App\Models\Agent;
use App\Models\GameCategory;
use App\Models\Player;
use App\Models\Setting;
use App\Services\SoftApiService;
use App\Support\SafeError;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Regression tests for the second remediation batch of the 2026-12-03 audit.
 */
class AuditRemediationPhase2Test extends TestCase
{
    use RefreshDatabase;

    private function makePlayer(string $username, float $balance = 100.00, ?string $phone = null): Player
    {
        return Player::create([
            'name' => 'P ' . $username,
            'username' => $username,
            'phone' => $phone ?? '018' . str_pad((string) random_int(0, 99999999), 8, '0', STR_PAD_LEFT),
            'email' => $username . '@example.test',
            'password' => Hash::make('secret123'),
            'status' => 'active',
            'is_active' => true,
            'balance' => $balance,
        ]);
    }

    /* SEC-03: provider credentials come from config, not source constants */
    public function test_provider_credentials_fall_back_to_config(): void
    {
        $this->assertFalse(defined(SoftApiService::class . '::DEFAULT_SECRET'));
        $this->assertFalse(defined(SoftApiService::class . '::DEFAULT_TOKEN'));

        Setting::set('game_provider_api_token', '');
        Setting::set('game_provider_api_secret', '');
        config(['services.softapi.token' => 'cfgtoken', 'services.softapi.secret' => 'cfgsecret0000000000000000000000x']);

        $cfg = SoftApiService::getConfig();
        $this->assertSame('cfgtoken', $cfg['api_token']);
        $this->assertSame('cfgsecret0000000000000000000000x', $cfg['api_secret']);
    }

    /* SEC-07: agent direct cashout disabled by default */
    public function test_agent_direct_cashout_is_disabled_by_default(): void
    {
        $agent = Agent::create([
            'name' => 'Agent', 'username' => 'agent_sec', 'phone' => '01755667700', 'email' => 'a@example.test',
            'password' => Hash::make('secret123'), 'code' => 'AGTSEC1', 'balance' => 1000, 'status' => 'active', 'is_active' => true,
        ]);
        $player = $this->makePlayer('victim_player', 500);

        $this->actingAs($agent, 'agent')->postJson('/agent/transaction', [
            'type' => 'withdraw', 'amount' => 300, 'target_user' => $player->username,
        ])->assertStatus(403);

        $this->assertEquals(500.00, (float) $player->fresh()->balance);
    }

    /* SEC-08: numeric member_account resolves by ID before phone/username */
    public function test_numeric_member_account_resolves_by_id_first(): void
    {
        $target = $this->makePlayer('target_player', 100);
        // Another account whose phone equals the target's numeric ID
        $other = $this->makePlayer('other_player', 100, (string) $target->id);

        $this->postJson('/api/game/callback?token=' . SoftApiService::getCallbackToken(), [
            'member_account' => (string) $target->id,
            'action' => 'win',
            'win_amount' => 10,
            'serial_number' => 'ID-FIRST-' . uniqid(),
        ])->assertStatus(200);

        $this->assertEquals(110.00, (float) $target->fresh()->balance);
        $this->assertEquals(100.00, (float) $other->fresh()->balance);
    }

    /* SEC-12: internal errors are not shown to users */
    public function test_safe_error_hides_database_errors_but_keeps_business_messages(): void
    {
        $qe = new QueryException('sqlite', 'select * from secret_table', [], new \Exception('SQLSTATE[HY000]: boom'));
        $this->assertSame(SafeError::GENERIC, SafeError::message($qe));
        $this->assertSame(SafeError::GENERIC, SafeError::message(new \TypeError('Argument #1 must be of type int')));
        $this->assertSame('Insufficient balance', SafeError::message(new \Exception('Insufficient balance')));
    }

    /* SEC-14: impersonation is POST-only */
    public function test_login_as_rejects_get(): void
    {
        $admin = Admin::firstOrCreate(
            ['username' => 'admin'],
            ['name' => 'Super Admin', 'email' => 'admin@example.com', 'phone' => '01700000000', 'password' => \Illuminate\Support\Facades\Hash::make('password'), 'role' => 'superadmin', 'status' => 'active', 'is_active' => true]
        );
        $player = $this->makePlayer('imp_target');

        // GET no longer matches the impersonation route (it falls through to the SPA page)
        $this->actingAs($admin, 'admin')->get("/admin/users/{$player->id}/login-as");
        $this->assertGuest('player');
        $this->assertFalse(\Illuminate\Support\Facades\Route::getRoutes()->match(\Illuminate\Http\Request::create("/admin/users/{$player->id}/login-as", 'GET'))->getName() === 'admin.users.login-as');
    }

    /* SEC-16: security headers */
    public function test_security_headers(): void
    {
        $this->get('http://localhost/')->assertHeader('X-XSS-Protection', '0')->assertHeaderMissing('Strict-Transport-Security');
        $this->get('https://localhost/')->assertHeader('Strict-Transport-Security', 'max-age=31536000');
    }

    /* SEC-17: 2FA challenge destroyed after 5 wrong codes */
    public function test_two_factor_challenge_is_destroyed_after_five_failures(): void
    {
        $player = $this->makePlayer('tfa_player');
        $player->forceFill([
            'two_factor_enabled' => true,
            'two_factor_secret' => 'JBSWY3DPEHPK3PXP',
            'two_factor_confirmed_at' => now(),
        ])->save();

        Cache::put('2fa_challenge_tok123', ['player_id' => $player->id], now()->addMinutes(5));

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/player/login/2fa', ['challenge_token' => 'tok123', 'code' => '00000' . $i])->assertStatus(422);
        }

        $this->assertNull(Cache::get('2fa_challenge_tok123'));
    }

    /* SEC-18: admin idle timeout */
    public function test_admin_is_logged_out_after_idle_timeout(): void
    {
        $admin = Admin::firstOrCreate(
            ['username' => 'admin'],
            ['name' => 'Super Admin', 'email' => 'admin@example.com', 'phone' => '01700000000', 'password' => \Illuminate\Support\Facades\Hash::make('password'), 'role' => 'superadmin', 'status' => 'active', 'is_active' => true]
        );

        $this->actingAs($admin, 'admin')
            ->withSession(['admin_last_activity_at' => time() - 61 * 60])
            ->get('/admin/dashboard')
            ->assertRedirect(route('admin.login'));

        $this->assertGuest('admin');
    }

    /* SEC-19: category icon markup is sanitized */
    public function test_category_icon_is_sanitized(): void
    {
        $cat = GameCategory::create([
            'key' => 'xss', 'name_bn' => 'X', 'name_en' => 'X', 'seo_slug' => 'xss-cat', 'sort_order' => 99, 'is_active' => true,
            'icon' => '<i class="fa-solid fa-fire" onmouseover="alert(1)"></i><img src=x onerror=alert(2)><script>alert(3)</script>',
        ]);

        $icon = $cat->fresh()->icon;
        $this->assertStringContainsString('fa-fire', $icon);
        $this->assertStringNotContainsString('onmouseover', $icon);
        $this->assertStringNotContainsString('onerror', $icon);
        $this->assertStringNotContainsString('<script', $icon);

        \Illuminate\Support\Facades\Cache::forget('lak44_public_catalog_bootstrap_v2');
        $init = $this->getJson('/api/player/init');
        $init->assertOk();
    }

    /* CQ-08: withdraw requires an active method */
    public function test_withdraw_with_unknown_method_is_rejected(): void
    {
        $player = $this->makePlayer('wd_player', 5000);
        $player->forceFill(['phone_verified_at' => now(), 'phone_verified_number' => $player->phone])->save();

        $this->actingAs($player, 'player')->postJson('/api/player/withdraw/submit', [
            'amount' => 500, 'payment_method' => 'NoSuchMethod', 'account_number' => '01712345678',
        ])->assertStatus(422);

        $this->assertEquals(5000.00, (float) $player->fresh()->balance);
    }
}
