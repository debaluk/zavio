<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class BusinessUnit extends Model
{
    use HasUuids;
    protected $fillable = ['tenant_id', 'entity_id', 'business_type_id', 'code', 'name', 'address', 'logo_path', 'is_active'];
    protected function casts(): array { return ['is_active' => 'boolean']; }
    public function tenant() { return $this->belongsTo(Tenant::class); }
    public function entity() { return $this->belongsTo(Entity::class); }
    public function businessType() { return $this->belongsTo(BusinessType::class); }
    public function memberships() { return $this->hasMany(TenantUser::class); }
    public function warehouses() { return $this->hasMany(Warehouse::class); }
    public function settings() { return $this->hasMany(BusinessUnitSetting::class); }
}
