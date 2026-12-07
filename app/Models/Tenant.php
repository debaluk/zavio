<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class Tenant extends Model
{
    use HasUuids;

    protected $fillable = ['name', 'slug', 'status', 'logo_path'];

    public function users()
    {
        return $this->belongsToMany(User::class, 'tenant_user')
            ->withPivot(['id', 'is_active'])->withTimestamps();
    }

    public function memberships() { return $this->hasMany(TenantUser::class); }
    public function entities() { return $this->hasMany(Entity::class); }
}
