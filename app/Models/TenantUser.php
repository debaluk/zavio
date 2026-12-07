<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class TenantUser extends Model
{
    use HasUuids;

    protected $table = 'tenant_user';
    protected $fillable = ['tenant_id', 'user_id', 'is_active'];

    protected function casts(): array { return ['is_active' => 'boolean']; }

    public function tenant() { return $this->belongsTo(Tenant::class); }
    public function user() { return $this->belongsTo(User::class); }
    public function roles()
    {
        $relation = $this->belongsToMany(Role::class, 'tenant_user_roles')
            ->withPivot('tenant_id');

        // whereHas() membangun relasi dari model kosong; filter hanya saat
        // relasi dipanggil dari instance Membership yang sudah memiliki tenant_id.
        if ($this->tenant_id !== null) {
            $relation->wherePivot('tenant_id', $this->tenant_id);
        }

        return $relation;
    }

    public function entities()
    {
        return $this->belongsToMany(Entity::class, 'tenant_user_entities', 'tenant_user_id', 'entity_id')
            ->withPivot('tenant_id')
            ->wherePivot('tenant_id', $this->tenant_id);
    }

    public function businessUnits()
    {
        return $this->belongsToMany(BusinessUnit::class, 'tenant_user_business_units', 'tenant_user_id', 'business_unit_id')
            ->withPivot('tenant_id')
            ->wherePivot('tenant_id', $this->tenant_id);
    }
}
