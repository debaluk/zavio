<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class Role extends Model
{
    use HasUuids;

    protected $fillable = ['tenant_id', 'name', 'key', 'description', 'is_system'];
    protected function casts(): array { return ['is_system' => 'boolean']; }
    public function permissions() { return $this->belongsToMany(Permission::class, 'role_permissions'); }
}
