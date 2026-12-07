<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class GroupAccountMapping extends Model
{
    use HasUuids;

    protected $fillable = [
        'tenant_id', 'entity_id', 'account_id', 'group_account_id',
        'effective_from', 'effective_to',
    ];

    protected function casts(): array
    {
        return ['effective_from' => 'date', 'effective_to' => 'date'];
    }

    public function account() { return $this->belongsTo(Account::class); }
    public function groupAccount() { return $this->belongsTo(GroupAccount::class); }
    public function entity() { return $this->belongsTo(Entity::class); }
}
