<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Account extends Model
{
    use HasUuids;

    protected $fillable = [
        'tenant_id', 'entity_id', 'parent_id', 'code', 'name', 'account_type',
        'normal_balance', 'is_postable', 'is_active', 'description',
    ];

    protected function casts(): array
    {
        return ['is_postable' => 'boolean', 'is_active' => 'boolean'];
    }

    public function mappings() { return $this->hasMany(AccountMapping::class); }
    public function groupMappings() { return $this->hasMany(GroupAccountMapping::class); }

    public function entity() { return $this->belongsTo(Entity::class); }
    public function parent() { return $this->belongsTo(self::class, 'parent_id'); }
    public function children() { return $this->hasMany(self::class, 'parent_id'); }
    public function journalLines() { return $this->hasMany(JournalLine::class); }
}
