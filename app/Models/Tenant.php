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
            ->withPivot(['id', 'is_active', 'business_unit_id'])->withTimestamps();
    }
    public function memberships() { return $this->hasMany(TenantUser::class); }
    public function entities() { return $this->hasMany(Entity::class); }
    public function businessUnits() { return $this->hasMany(BusinessUnit::class); }
    public function itemCategories() { return $this->hasMany(ItemCategory::class); }
    public function items() { return $this->hasMany(Item::class); }
    public function customers() { return $this->hasMany(Customer::class); }
    public function suppliers() { return $this->hasMany(Supplier::class); }
    public function paymentMethods() { return $this->hasMany(PaymentMethod::class); }
    public function taxCodes() { return $this->hasMany(TaxCode::class); }
    public function groupAccounts() { return $this->hasMany(GroupAccount::class); }
}
