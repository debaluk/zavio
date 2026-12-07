<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class AccountMapping extends Model
{
    use HasUuids;

    protected $fillable = ['tenant_id', 'entity_id', 'source_module', 'source_key', 'account_id'];

    public function account() { return $this->belongsTo(Account::class); }
    public function entity() { return $this->belongsTo(Entity::class); }
}
