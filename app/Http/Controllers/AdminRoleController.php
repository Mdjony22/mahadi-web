<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\Permission;
use App\Models\AdminAuditLog;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class AdminRoleController extends Controller
{
    public function index()
    {
        $roles = Role::with('permissions')->get();
        $permissions = Permission::all()->groupBy('module');

        $stats = [
            'total_roles' => $roles->count(),
            'total_permissions' => Permission::count(),
            'custom_roles' => $roles->where('slug', '!=', 'super-admin')->count(),
        ];

        return view('admin.roles.index', compact('roles', 'permissions', 'stats'));
    }

    /** Role slugs that grant (or are treated as) full administrative power. */
    private const PROTECTED_SLUGS = ['super-admin', 'superadmin', 'admin', 'administrator', 'owner', 'root'];

    private function actor(): ?\App\Models\Admin
    {
        $admin = Auth::guard('admin')->user();
        return $admin instanceof \App\Models\Admin ? $admin : null;
    }

    private function actorId(): ?int
    {
        return $this->actor()?->id;
    }

    private function actorName(): string
    {
        $a = $this->actor();
        return (string) ($a->name ?? $a->username ?? 'Admin');
    }

    /**
     * Privilege-escalation guard (audit 2026-12-12, D-High-1). Returns an error message or null.
     * - Protected roles (super-admin etc.) and protected slugs can only be created/changed by a super admin,
     *   and a protected role's slug is never re-derived from its name.
     * - A non-super admin cannot edit a role they hold themselves, and can only grant permissions they already have.
     */
    private function roleChangeError(?Role $role, string $newName, array $permissionIds): ?string
    {
        $actor = $this->actor();
        if (!$actor) {
            return 'Unauthorized.';
        }
        $isSuper = $actor->isSuperAdmin();
        $newSlug = Str::slug($newName);

        if (in_array($newSlug, self::PROTECTED_SLUGS, true) && (!$role || $role->slug !== $newSlug)) {
            return 'This role name is reserved.';
        }
        if ($role && in_array($role->slug, self::PROTECTED_SLUGS, true) && !$isSuper) {
            return 'Only a Super Admin can change this role.';
        }
        if ($isSuper) {
            return null;
        }
        if ($role && $actor->roles()->whereKey($role->id)->exists()) {
            return 'You cannot change a role that is assigned to your own account.';
        }
        if (!empty($permissionIds)) {
            $requested = Permission::whereIn('id', $permissionIds)->pluck('slug');
            foreach ($requested as $slug) {
                if (!$actor->hasPermission((string) $slug)) {
                    return "You cannot grant the permission '{$slug}' because your account does not have it.";
                }
            }
        }
        return null;
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:roles,name',
            'description' => 'nullable|string',
            'permissions' => 'nullable|array',
        ]);

        if ($error = $this->roleChangeError(null, (string) $request->name, (array) ($request->permissions ?? []))) {
            return redirect()->back()->with('error', $error);
        }

        $role = Role::create([
            'name' => $request->name,
            'slug' => Str::slug($request->name),
            'description' => $request->description,
        ]);

        if ($request->filled('permissions')) {
            $role->permissions()->sync($request->permissions);
        }

        AdminAuditLog::create([
            'admin_id' => $this->actorId(),
            'action' => 'CREATE_ROLE',
            'ip_address' => $request->ip(),
            'details' => json_encode(['role_id' => $role->id, 'name' => $role->name]),
        ]);

        ActivityLog::log(
            'Role Created',
            "Created administrative role '{$role->name}' with " . count($request->permissions ?? []) . " permissions.",
            'admin',
            $this->actorId(),
            $this->actorName()
        );

        return redirect()->back()->with('success', 'Role created successfully!');
    }

    public function update(Request $request, $id)
    {
        $role = Role::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255|unique:roles,name,' . $id,
            'description' => 'nullable|string',
            'permissions' => 'nullable|array',
        ]);

        if ($error = $this->roleChangeError($role, (string) $request->name, (array) ($request->permissions ?? []))) {
            return redirect()->back()->with('error', $error);
        }

        $role->update([
            'name' => $request->name,
            // A protected role keeps its slug; renaming never turns a role into a privileged one.
            'slug' => in_array($role->slug, self::PROTECTED_SLUGS, true) ? $role->slug : Str::slug($request->name),
            'description' => $request->description,
        ]);

        $role->permissions()->sync($request->permissions ?? []);

        AdminAuditLog::create([
            'admin_id' => $this->actorId(),
            'action' => 'UPDATE_ROLE',
            'ip_address' => $request->ip(),
            'details' => json_encode(['role_id' => $role->id, 'name' => $role->name]),
        ]);

        ActivityLog::log(
            'Role Updated',
            "Updated administrative role '{$role->name}'.",
            'admin',
            $this->actorId(),
            $this->actorName()
        );

        return redirect()->back()->with('success', 'Role updated successfully!');
    }

    public function destroy($id)
    {
        $role = Role::findOrFail($id);
        if ($role->slug === 'super-admin') {
            return redirect()->back()->with('error', 'Cannot delete Super Admin role!');
        }
        $actor = $this->actor();
        if (!$actor || (!$actor->isSuperAdmin() && (in_array($role->slug, self::PROTECTED_SLUGS, true) || $actor->roles()->whereKey($role->id)->exists()))) {
            return redirect()->back()->with('error', 'You are not allowed to delete this role.');
        }
        $roleName = $role->name;
        $role->delete();

        ActivityLog::log(
            'Role Deleted',
            "Deleted administrative role '{$roleName}'.",
            'admin',
            $this->actorId(),
            $this->actorName()
        );

        return redirect()->back()->with('success', 'Role deleted successfully!');
    }
}
