<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasUuids;

    protected $fillable = ['name', 'email', 'password', 'is_platform_admin', 'is_active'];
    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_platform_admin' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function tenants()
    {
        return $this->belongsToMany(Tenant::class, 'tenant_user')
            ->withPivot(['id', 'is_active'])->withTimestamps();
    }

    public function hasTenantAccess(string $tenantId): bool
    {
        if (! $this->is_active || $this->is_platform_admin) {
            return false;
        }

        return $this->tenants()
            ->where('tenants.id', $tenantId)
            ->where('tenants.status', 'active')
            ->wherePivot('is_active', true)
            ->exists();
    }

    public function hasPermission(string $permission, string $tenantId): bool
    {
        if (! $this->is_active || $this->is_platform_admin) {
            return false;
        }

        return TenantUser::query()
            ->where('tenant_id', $tenantId)
            ->where('user_id', $this->id)
            ->where('is_active', true)
            ->whereHas('roles.permissions', fn ($query) => $query->where('permissions.key', $permission))
            ->exists();
    }
}
