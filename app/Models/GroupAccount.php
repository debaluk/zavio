<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class GroupAccount extends Model
{
    use HasUuids;

    protected $fillable = [
        'tenant_id', 'parent_id', 'code', 'name', 'account_type',
        'normal_balance', 'is_active',
    ];

    protected function casts(): array { return ['is_active' => 'boolean']; }
    public function parent() { return $this->belongsTo(self::class, 'parent_id'); }
    public function children() { return $this->hasMany(self::class, 'parent_id'); }
}
