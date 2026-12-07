<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class EntitySetting extends Model
{
    use HasUuids;

    protected $fillable = ['tenant_id', 'entity_id', 'setting_key', 'setting_value'];

    protected function casts(): array
    {
        return ['setting_value' => 'array'];
    }

    public function entity()
    {
        return $this->belongsTo(Entity::class);
    }
}
