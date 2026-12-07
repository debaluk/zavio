<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class ItemUomConversion extends Model
{
    use HasUuids;

    protected $fillable = [
        'tenant_id', 'item_id', 'uom_id', 'conversion_factor', 'is_active',
    ];

    protected function casts(): array
    {
        return ['conversion_factor' => 'decimal:8', 'is_active' => 'boolean'];
    }

    public function item()
    {
        return $this->belongsTo(Item::class);
    }

    public function unit()
    {
        return $this->belongsTo(UnitOfMeasure::class, 'uom_id');
    }
}
