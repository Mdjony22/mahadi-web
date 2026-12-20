<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Admin extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'admins';

    protected $fillable = [
        'name',
        'username',
        'email',
        'phone',
        'password',
        'role',
        'is_active',
        'status',
        'last_login_at',
        'last_login_ip',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'admin_role', 'admin_id', 'role_id');
    }

    public function isSuperAdmin(): bool
    {
        if ($this->username === 'admin') {
            return true;
        }
        if ($this->roles()->where('slug', 'super-admin')->exists()) {
            return true;
        }
        if ($this->role === 'superadmin' && !$this->roles()->where('slug', '!=', 'super-admin')->exists()) {
            return true;
        }
        return false;
    }

    public function hasRole(string $roleSlug): bool
    {
        if ($this->isSuperAdmin() && $roleSlug === 'super-admin') {
            return true;
        }
        return $this->roles()->where('slug', $roleSlug)->exists();
    }

    public function getRolesAttribute()
    {
        return $this->roles()->get();
    }

    public function hasPermission(string $permissionSlug): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        // Direct check across assigned admin roles
        foreach ($this->roles as $role) {
            if ($role->permissions && $role->permissions->contains('slug', $permissionSlug)) {
                return true;
            }
        }

        return false;
    }

    public function isAdmin(): bool
    {
        return true;
    }

    public function isAgent(): bool
    {
        return false;
    }

    public function isPlayer(): bool
    {
        return false;
    }
}
