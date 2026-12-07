<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class FiscalYear extends Model
{
    use HasUuids;

    protected $fillable = [
        'tenant_id', 'entity_id', 'code', 'name', 'starts_on', 'ends_on', 'status',
    ];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
        ];
    }

    public function entity()
    {
        return $this->belongsTo(Entity::class);
    }

    public function periods()
    {
        return $this->hasMany(AccountingPeriod::class);
    }
}
