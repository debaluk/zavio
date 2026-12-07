<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class NumberingProfile extends Model
{
    use HasUuids;

    protected $fillable = [
        'tenant_id', 'entity_id', 'document_type', 'name', 'reset_policy',
        'numbering_scope', 'include_business_unit', 'format_pattern', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'include_business_unit' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function entity()
    {
        return $this->belongsTo(Entity::class);
    }

    public function sequences()
    {
        return $this->hasMany(DocumentSequence::class);
    }
}
