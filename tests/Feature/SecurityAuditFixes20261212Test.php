<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Permission;
use App\Models\Player;
use App\Models\Role;
use App\Models\UserReward;
use App\Support\TrustedProxies;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpFoundation\IpUtils;
use Tests\TestCase;

/** Regression tests for the security fixes of the 2026-12-12 audit. */
class SecurityAuditFixes20261212Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function roleManager(): array
    {
        $manageRoles = Permission::where('slug', 'manage_roles')->firstOrFail();
        $role = Role::create(['name' => 'Role Manager', 'slug' => 'role-manager']);
        $role->permissions()->sync([$manageRoles->id]);
        $admin = Admin::create([
            'name' => 'Role Manager', 'username' => 'rolemgr', 'phone' => '01700000991', 'email' => 'rolemgr@lak44.test',
            'password' => Hash::make('password123'), 'status' => 'active', 'is_active' => true, 'role' => 'subadmin',
        ]);
        $admin->roles()->sync([$role->id]);
        return [$admin, $role];
    }

    public function test_role_manager_cannot_rename_own_role_to_super_admin(): void
    {
        [$admin, $role] = $this->roleManager();
        $this->actingAs($admin, 'admin')->post(route('admin.roles.update', $role->id), [
            'name' => 'super admin!', // different name, same slug 'super-admin'
            'permissions' => Permission::pluck('id')->all(),
        ])->assertSessionHas('error');

        $this->assertSame('role-manager', $role->fresh()->slug);
        $this->assertFalse($admin->fresh()->isSuperAdmin());
    }

    public function test_role_manager_cannot_edit_super_admin_role_or_grant_permissions_they_lack(): void
    {
        [$admin] = $this->roleManager();
        $super = Role::where('slug', 'super-admin')->firstOrFail();
        $this->actingAs($admin, 'admin')->post(route('admin.roles.update', $super->id), [
            'name' => $super->name, 'permissions' => [],
        ])->assertSessionHas('error');

        $deposits = Permission::where('slug', 'manage_deposits')->firstOrFail();
        $this->actingAs($admin, 'admin')->post(route('admin.roles.store'), [
            'name' => 'Sneaky Cashier', 'permissions' => [$deposits->id],
        ])->assertSessionHas('error');
        $this->assertNull(Role::where('name', 'Sneaky Cashier')->first());

        $this->actingAs($admin, 'admin')->post(route('admin.roles.store'), [
            'name' => 'admin', 'permissions' => [],
        ])->assertSessionHas('error');
    }

    public function test_daily_reward_cannot_be_claimed_twice(): void
    {
        $p = Player::create(['name' => 'R', 'username' => 'reward_once', 'phone' => '01799990001', 'password' => Hash::make('secret123'), 'status' => 'active']);
        $this->actingAs($p, 'player')->postJson(route('profile.reward.claim'))->assertOk();
        $this->actingAs($p, 'player')->postJson(route('profile.reward.claim'))->assertStatus(422);
        $this->assertSame(1, UserReward::where('player_id', $p->id)->where('reward_type', 'daily_checkin')->count());
    }

    public function test_pin_change_requires_current_password(): void
    {
        $p = Player::create(['name' => 'P', 'username' => 'pin_guard', 'phone' => '01799990002', 'password' => Hash::make('secret123'), 'status' => 'active']);
        $this->actingAs($p, 'player')->postJson(route('profile.pin'), ['security_pin' => '1234'])->assertStatus(422);
        $this->actingAs($p, 'player')->postJson(route('profile.pin'), ['security_pin' => '1234', 'current_password' => 'secret123'])->assertOk();
        $this->assertTrue(Hash::check('1234', (string) $p->fresh()->security_pin));
    }

    public function test_client_ip_resolves_through_cloudflare_and_cannot_be_spoofed_directly(): void
    {
        $proxies = TrustedProxies::all();

        // Browser -> Cloudflare edge -> local web server -> PHP
        $viaCf = Request::create('/', 'GET', [], [], [], ['REMOTE_ADDR' => '127.0.0.1', 'HTTP_X_FORWARDED_FOR' => '203.0.113.7, 172.69.159.158']);
        Request::setTrustedProxies($proxies, Request::HEADER_X_FORWARDED_FOR);
        $this->assertSame('203.0.113.7', $viaCf->getClientIp());

        // Attacker hits the origin directly and forges X-Forwarded-For
        $direct = Request::create('/', 'GET', [], [], [], ['REMOTE_ADDR' => '198.51.100.9', 'HTTP_X_FORWARDED_FOR' => '1.2.3.4']);
        $this->assertSame('198.51.100.9', $direct->getClientIp());

        $this->assertTrue(IpUtils::checkIp('172.69.159.158', TrustedProxies::CLOUDFLARE));
        Request::setTrustedProxies([], -1);
    }
}
