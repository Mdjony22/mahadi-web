<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Player;
use App\Models\Admin;
use App\Models\Role;
use App\Models\Permission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

class AdminStaffManagementTest extends TestCase
{
    use RefreshDatabase;

    protected Admin $superAdmin;
    protected Role $superAdminRole;
    protected Role $managerRole;

    protected function setUp(): void
    {
        parent::setUp();

        $perm = Permission::firstOrCreate(['slug' => 'manage_staff'], ['name' => 'Manage Staff', 'module' => 'staff']);

        $this->superAdminRole = Role::firstOrCreate(['slug' => 'super-admin'], ['name' => 'Super Admin', 'description' => 'Full Access']);
        $this->superAdminRole->permissions()->syncWithoutDetaching([$perm->id]);

        $this->managerRole = Role::firstOrCreate(['slug' => 'manager'], ['name' => 'Manager', 'description' => 'Manager Access']);

        $this->superAdmin = Admin::firstOrCreate(
            ['username' => 'admin'],
            [
                'name' => 'Super Admin',
                'email' => 'admin@lak44.com',
                'phone' => '01700000000',
                'password' => Hash::make('password123'),
                'is_active' => true,
                'status' => 'active',
            ]
        );
        $this->superAdmin->roles()->syncWithoutDetaching([$this->superAdminRole->id]);
    }

    public function test_admin_can_view_staff_index_page(): void
    {
        $response = $this->actingAs($this->superAdmin, 'admin')
            ->get(route('admin.staff.index'));

        $response->assertStatus(200);
        $response->assertViewIs('admin.staff.index');
        $response->assertSee('Staff & Sub-Admin Management');
        $response->assertSee('@ admin');
    }

    public function test_admin_can_store_new_staff_account(): void
    {
        $response = $this->actingAs($this->superAdmin, 'admin')
            ->post(route('admin.staff.store'), [
                'name' => 'Support Agent One',
                'username' => 'support1',
                'phone' => '01711223344',
                'email' => 'support1@lak44.com',
                'password' => 'secret123',
                'role_id' => $this->managerRole->id,
                'status' => 'active',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('admins', [
            'username' => 'support1',
            'status' => 'active',
        ]);

        $createdAdmin = Admin::where('username', 'support1')->first();
        $this->assertTrue($createdAdmin->roles->contains($this->managerRole->id));
    }

    public function test_admin_can_update_staff_details(): void
    {
        $staffAdmin = Admin::create([
            'username' => 'staff_update',
            'name' => 'Old Name',
            'phone' => '01899887766',
            'email' => 'staff_update@lak44.com',
            'password' => Hash::make('secret123'),
            'is_active' => true,
            'status' => 'active',
        ]);
        $staffAdmin->roles()->sync([$this->managerRole->id]);

        $response = $this->actingAs($this->superAdmin, 'admin')
            ->post(route('admin.staff.update', $staffAdmin->id), [
                'name' => 'Updated Staff Name',
                'phone' => '01899887766',
                'email' => 'new_staff@lak44.com',
                'role_id' => $this->superAdminRole->id,
                'status' => 'suspended',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('admins', [
            'username' => 'staff_update',
            'name' => 'Updated Staff Name',
            'status' => 'suspended',
            'is_active' => false,
        ]);
    }

    public function test_admin_can_toggle_staff_status(): void
    {
        $staffAdmin = Admin::create([
            'username' => 'staff_toggle',
            'name' => 'Toggle Staff',
            'phone' => '01511223344',
            'password' => Hash::make('secret123'),
            'is_active' => true,
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->superAdmin, 'admin')
            ->post(route('admin.staff.toggle', $staffAdmin->id));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('admins', [
            'id' => $staffAdmin->id,
            'status' => 'suspended',
            'is_active' => false,
        ]);
    }

    public function test_admin_cannot_suspend_or_delete_self(): void
    {
        // Attempt self-suspend
        $response = $this->actingAs($this->superAdmin, 'admin')
            ->post(route('admin.staff.toggle', $this->superAdmin->id));

        $response->assertRedirect();
        $response->assertSessionHas('error');

        // Attempt self-delete
        $deleteResponse = $this->actingAs($this->superAdmin, 'admin')
            ->delete(route('admin.staff.destroy', $this->superAdmin->id));

        $deleteResponse->assertRedirect();
        $deleteResponse->assertSessionHas('error');
    }

    public function test_admin_can_destroy_staff(): void
    {
        $staffAdmin = Admin::create([
            'username' => 'staff_delete',
            'name' => 'To Delete',
            'phone' => '01411223344',
            'password' => Hash::make('secret123'),
            'is_active' => true,
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->superAdmin, 'admin')
            ->delete(route('admin.staff.destroy', $staffAdmin->id));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('admins', [
            'username' => 'staff_delete',
        ]);
    }

    public function test_admin_can_login_as_active_staff(): void
    {
        $staffAdmin = Admin::create([
            'name' => 'Impersonate Staff',
            'username' => 'staff_impersonate',
            'phone' => '01311223344',
            'password' => Hash::make('secret123'),
            'is_active' => true,
            'status' => 'active',
        ]);
        $staffAdmin->roles()->sync([$this->managerRole->id]);

        $response = $this->actingAs($this->superAdmin, 'admin')
            ->post(route('admin.staff.login-as', $staffAdmin->id));

        $response->assertRedirect(route('admin.dashboard'));
        $response->assertSessionHas('success');
    }

    public function test_non_admin_cannot_access_staff_management(): void
    {
        $player = Player::create([
            'name' => 'Regular Player',
            'username' => 'player_user',
            'phone' => '01911223344',
            'password' => Hash::make('secret123'),
            'is_active' => true,
            'status' => 'active',
        ]);

        $response = $this->actingAs($player, 'player')->get(route('admin.staff.index'));
        $response->assertRedirect(route('admin.login'));
    }
}
