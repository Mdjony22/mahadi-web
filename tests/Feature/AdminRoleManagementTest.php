<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Admin;
use App\Models\Role;
use App\Models\Permission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;

class AdminRoleManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function createAdmin(): Admin
    {
        $admin = Admin::firstOrCreate(
            ['username' => 'admin_role_tester'],
            [
                'name' => 'Admin Role Tester',
                'phone' => '01700000055',
                'email' => 'adminrole@lak44.com',
                'password' => Hash::make('password123'),
                'status' => 'active',
                'is_active' => true,
            ]
        );

        $superAdminRole = Role::where('slug', 'super-admin')->first();
        if ($superAdminRole) {
            $admin->roles()->syncWithoutDetaching([$superAdminRole->id]);
        }

        return $admin;
    }

    #[Test]
    public function test_admin_can_view_roles_page()
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin, 'admin')->get(route('admin.roles.index'));
        $response->assertStatus(200);
        $response->assertSee('Role-Based Access Control');
        $response->assertSee('Active System Roles');
    }

    #[Test]
    public function test_admin_can_create_update_and_delete_role()
    {
        $admin = $this->createAdmin();
        $perm = Permission::first();

        // 1. Create
        $resStore = $this->actingAs($admin, 'admin')->post(route('admin.roles.store'), [
            'name' => 'Audit Manager',
            'description' => 'Handles audit logs and system monitoring',
            'permissions' => [$perm->id],
        ]);
        $resStore->assertSessionHas('success');

        $role = Role::where('name', 'Audit Manager')->first();
        $this->assertNotNull($role);
        $this->assertTrue($role->permissions->contains($perm->id));

        // 2. Update
        $resUpd = $this->actingAs($admin, 'admin')->post(route('admin.roles.update', $role->id), [
            'name' => 'Senior Audit Manager',
            'description' => 'Updated audit description',
            'permissions' => [$perm->id],
        ]);
        $resUpd->assertSessionHas('success');
        $this->assertEquals('Senior Audit Manager', $role->fresh()->name);

        // 3. Destroy
        $resDel = $this->actingAs($admin, 'admin')->delete(route('admin.roles.destroy', $role->id));
        $resDel->assertSessionHas('success');
        $this->assertNull(Role::find($role->id));
    }
}
