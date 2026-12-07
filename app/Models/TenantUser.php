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
    public function roles() { return $this->belongsToMany(Role::class, 'tenant_user_roles')->withPivot('tenant_id'); }
}
