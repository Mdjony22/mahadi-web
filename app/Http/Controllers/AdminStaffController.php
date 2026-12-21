<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Models\Role;
use App\Models\AdminAuditLog;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class AdminStaffController extends Controller
{
    /**
     * Whether the currently authenticated admin is a super admin.
     */
    private function actorIsSuperAdmin(): bool
    {
        $actor = Auth::guard('admin')->user();
        return $actor instanceof Admin && $actor->isSuperAdmin();
    }

    /**
     * Whether the given role grants super admin level access.
     */
    private function isPrivilegedRole(?Role $role): bool
    {
        return $role && in_array($role->slug, ['super-admin', 'admin'], true);
    }

    /**
     * Display a listing of administrative staff sub-accounts directly from admins table.
     */
    public function index(Request $request)
    {
        $query = Admin::with('roles')->latest();

        if ($request->filled('role')) {
            $roleSlug = $request->role;
            $query->whereHas('roles', function($rq) use ($roleSlug) {
                $rq->where('slug', $roleSlug);
            });
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('username', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $staffMembers = $query->paginate(15);
        $roles = Role::all();

        $stats = [
            'total_staff' => Admin::count(),
            'active_staff' => Admin::where('is_active', true)->count(),
            'super_admins' => Admin::whereHas('roles', function($q) { $q->where('slug', 'super-admin'); })->count(),
            'custom_staff' => Admin::whereHas('roles', function($q) { $q->where('slug', '!=', 'super-admin'); })->count(),
        ];

        return view('admin.staff.index', compact('staffMembers', 'roles', 'stats'));
    }

    /**
     * Store a newly created administrative staff account.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:50|alpha_dash:ascii|not_regex:/^[0-9]+$/|unique:admins,username',
            'phone' => 'nullable|string|max:20|unique:admins,phone',
            'email' => 'nullable|email|unique:admins,email',
            'password' => 'required|string|min:6',
            'role_id' => 'required|exists:roles,id',
            'status' => 'required|in:active,suspended',
        ]);

        $status = $request->status ?? 'active';
        $isActive = ($status === 'active');

        $roleObj = Role::find($request->role_id);
        if ($this->isPrivilegedRole($roleObj) && !$this->actorIsSuperAdmin()) {
            return redirect()->back()->withInput()->with('error', 'Only a Super Admin can create Super Admin accounts.');
        }
        $roleSlug = $roleObj ? $roleObj->slug : 'subadmin';
        $adminRole = ($roleSlug === 'super-admin' || $roleSlug === 'admin') ? 'superadmin' : 'subadmin';

        $admin = DB::transaction(function () use ($request, $status, $isActive, $adminRole) {
            $admin = Admin::create([
                'name' => $request->name,
                'username' => $request->username,
                'phone' => $request->phone,
                'email' => $request->email ?? ($request->username . '@' . (parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'example.com')),
                'password' => Hash::make($request->password),
                'security_pin' => Hash::make('1234'),
                'role' => $adminRole,
                'status' => $status,
                'is_active' => $isActive,
            ]);

            $admin->roles()->sync([$request->role_id]);
            return $admin;
        });

        $roleName = $roleObj ? $roleObj->name : 'Staff';

        AdminAuditLog::create([
            'admin_id' => Auth::guard('admin')->id() ?? Auth::id(),
            'action' => 'CREATE_STAFF',
            'ip_address' => $request->ip(),
            'details' => json_encode(['staff_id' => $admin->id, 'username' => $admin->username, 'role' => $roleName]),
        ]);

        ActivityLog::log('Staff Created', "Created new staff account @{$admin->username} with role '{$roleName}'", 'admin', Auth::guard('admin')->id() ?? Auth::id(), Auth::guard('admin')->user()->name ?? 'Admin');

        return redirect()->back()->with('success', "Staff account for @{$admin->username} created successfully with {$roleName} role!");
    }

    /**
     * Update existing staff account details and roles.
     */
    public function update(Request $request, $id)
    {
        $admin = Admin::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20|unique:admins,phone,' . $admin->id,
            'email' => 'nullable|email|unique:admins,email,' . $admin->id,
            'role_id' => 'required|exists:roles,id',
            'status' => 'required|in:active,suspended',
            'password' => 'nullable|string|min:6',
        ]);

        $status = $request->status;
        $isActive = ($status === 'active');

        $roleObj = Role::find($request->role_id);
        if (!$this->actorIsSuperAdmin() && ($admin->isSuperAdmin() || $this->isPrivilegedRole($roleObj))) {
            return redirect()->back()->with('error', 'Only a Super Admin can modify Super Admin accounts or grant Super Admin access.');
        }
        if ((int) $admin->id === (int) Auth::guard('admin')->id() && !$this->actorIsSuperAdmin()) {
            return redirect()->back()->with('error', 'You cannot change your own role or status.');
        }
        $roleSlug = $roleObj ? $roleObj->slug : 'subadmin';
        $adminRole = ($roleSlug === 'super-admin' || $roleSlug === 'admin') ? 'superadmin' : 'subadmin';

        $admin->name = $request->name;
        $admin->phone = $request->phone;
        if ($request->filled('email')) {
            $admin->email = $request->email;
        }
        $admin->role = $adminRole;
        $admin->status = $status;
        $admin->is_active = $isActive;

        if ($request->filled('password')) {
            $admin->password = Hash::make($request->password);
        }

        $admin->save();
        $admin->roles()->sync([$request->role_id]);

        $roleObj = Role::find($request->role_id);
        $roleName = $roleObj ? $roleObj->name : 'Staff';

        AdminAuditLog::create([
            'admin_id' => Auth::guard('admin')->id() ?? Auth::id(),
            'action' => 'UPDATE_STAFF',
            'ip_address' => $request->ip(),
            'details' => json_encode(['staff_id' => $admin->id, 'username' => $admin->username, 'role' => $roleName]),
        ]);

        ActivityLog::log('Staff Updated', "Updated staff account @{$admin->username} (Role: {$roleName})", 'admin', Auth::guard('admin')->id() ?? Auth::id(), Auth::guard('admin')->user()->name ?? 'Admin');

        return redirect()->back()->with('success', "Staff account for @{$admin->username} updated successfully!");
    }

    /**
     * Toggle Staff active / suspended status.
     */
    public function toggleStatus($id)
    {
        $admin = Admin::findOrFail($id);
        $currentAdminId = Auth::guard('admin')->id() ?? Auth::id();

        if ((int)$admin->id === (int)$currentAdminId) {
            return redirect()->back()->with('error', 'You cannot suspend your own active admin account!');
        }

        if ($admin->isSuperAdmin() && !$this->actorIsSuperAdmin()) {
            return redirect()->back()->with('error', 'Only a Super Admin can change a Super Admin account.');
        }

        $newStatus = ($admin->status === 'active') ? 'suspended' : 'active';
        $isActive = ($newStatus === 'active');

        $admin->status = $newStatus;
        $admin->is_active = $isActive;
        $admin->save();

        $actionText = $isActive ? 'activated' : 'suspended';
        ActivityLog::log('Staff Status Toggled', "Staff account @{$admin->username} was {$actionText}", 'admin', Auth::guard('admin')->id() ?? Auth::id(), Auth::guard('admin')->user()->name ?? 'Admin');

        return redirect()->back()->with('success', "Staff account @{$admin->username} has been {$actionText}.");
    }

    /**
     * Delete staff sub-account.
     */
    public function destroy($id)
    {
        $admin = Admin::findOrFail($id);
        $currentAdminId = Auth::guard('admin')->id() ?? Auth::id();

        if ((int)$admin->id === (int)$currentAdminId) {
            return redirect()->back()->with('error', 'You cannot delete your own active admin account!');
        }

        if ($admin->isSuperAdmin() && !$this->actorIsSuperAdmin()) {
            return redirect()->back()->with('error', 'Only a Super Admin can change a Super Admin account.');
        }

        $username = $admin->username;

        DB::transaction(function () use ($admin) {
            $admin->roles()->detach();
            $admin->delete();
        });

        AdminAuditLog::create([
            'admin_id' => $currentAdminId,
            'action' => 'DELETE_STAFF',
            'ip_address' => request()->ip(),
            'details' => json_encode(['staff_id' => $id, 'username' => $username]),
        ]);

        return redirect()->back()->with('success', "Staff @{$username} has been removed successfully!");
    }

    /**
     * Login as staff member (impersonate).
     */
    public function loginAs($id)
    {
        $targetAdmin = Admin::findOrFail($id);
        $actor = Auth::guard('admin')->user();

        if (!$this->actorIsSuperAdmin()) {
            return redirect()->back()->with('error', 'Only a Super Admin can log in as another staff member.');
        }

        if ($targetAdmin->isSuperAdmin() || ($actor && (int) $actor->id === (int) $targetAdmin->id)) {
            return redirect()->back()->with('error', 'Cannot impersonate a Super Admin account.');
        }

        if (!$targetAdmin->is_active || $targetAdmin->status !== 'active') {
            return redirect()->back()->with('error', 'Cannot login to an inactive or suspended staff account.');
        }

        Auth::guard('admin')->login($targetAdmin);
        session()->regenerate();

        ActivityLog::log(
            'Staff Impersonation',
            "Admin @" . ($actor->username ?? 'unknown') . " (ID " . ($actor->id ?? '?') . ") impersonated staff account @{$targetAdmin->username} (ID {$targetAdmin->id})",
            'admin',
            $actor->id ?? null,
            $actor->name ?? 'Admin',
            request()->ip()
        );

        return redirect()->route('admin.dashboard')->with('success', "Logged in as staff member @{$targetAdmin->username}");
    }
}
