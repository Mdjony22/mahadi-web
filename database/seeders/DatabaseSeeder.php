<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use App\Models\Admin;
use App\Models\Role;
use App\Models\Permission;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Roles & Permissions Architecture
        $superAdminRole = Role::firstOrCreate(['slug' => 'super-admin'], ['name' => 'Super Admin', 'description' => 'Full System Access']);
        $adminRole = Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Admin', 'description' => 'Administrative Access']);
        $managerRole = Role::firstOrCreate(['slug' => 'manager'], ['name' => 'Manager', 'description' => 'Operations & Finance Manager']);
        $operatorRole = Role::firstOrCreate(['slug' => 'operator'], ['name' => 'Operator', 'description' => 'Game & Content Operator']);
        $moderatorRole = Role::firstOrCreate(['slug' => 'moderator'], ['name' => 'Moderator', 'description' => 'User Support & Moderation']);
        $supportRole = Role::firstOrCreate(['slug' => 'support'], ['name' => 'Support', 'description' => 'Customer Support Helpdesk']);

        $modules = ['users', 'games', 'categories', 'providers', 'deposits', 'withdrawals', 'roles', 'staff', 'settings', 'logs', 'media', 'agents', 'vouchers', 'promotions', 'reports', 'security'];
        $permMap = [];

        foreach ($modules as $module) {
            $perm = Permission::firstOrCreate(['slug' => "manage_{$module}"], ['name' => "Manage " . ucfirst($module), 'module' => $module]);
            $permMap[$module] = $perm->id;
            $superAdminRole->permissions()->syncWithoutDetaching([$perm->id]);
            $adminRole->permissions()->syncWithoutDetaching([$perm->id]);
        }

        $managerPerms = array_intersect_key($permMap, array_flip(['users', 'deposits', 'withdrawals', 'agents', 'vouchers', 'promotions', 'reports']));
        $managerRole->permissions()->syncWithoutDetaching(array_values($managerPerms));

        $operatorPerms = array_intersect_key($permMap, array_flip(['games', 'categories', 'providers', 'promotions', 'media', 'vouchers']));
        $operatorRole->permissions()->syncWithoutDetaching(array_values($operatorPerms));

        $moderatorPerms = array_intersect_key($permMap, array_flip(['users', 'logs', 'vouchers', 'promotions']));
        $moderatorRole->permissions()->syncWithoutDetaching(array_values($moderatorPerms));

        $supportPerms = array_intersect_key($permMap, array_flip(['users', 'deposits', 'withdrawals', 'vouchers']));
        $supportRole->permissions()->syncWithoutDetaching(array_values($supportPerms));

        // 2. Super Admin Account Only (Credentials strictly from .env)
        $username = env('SUPER_ADMIN_USERNAME', 'admin');
        $password = env('SUPER_ADMIN_PASSWORD');

        $superAdmin = Admin::firstOrCreate(
            ['username' => $username],
            [
                'name' => env('SUPER_ADMIN_NAME', 'Super Admin'),
                'email' => env('SUPER_ADMIN_EMAIL', 'admin@example.com'),
                'phone' => env('SUPER_ADMIN_PHONE', '01700000000'),
                'password' => Hash::make(!empty($password) ? $password : Str::random(24)),
                'role' => 'superadmin',
                'is_active' => true,
                'status' => 'active',
            ]
        );
        $superAdmin->roles()->syncWithoutDetaching([$superAdminRole->id]);
    }
}
