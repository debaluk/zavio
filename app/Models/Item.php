<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Item extends Model
{
    use HasUuids;

    protected $fillable = [
        'tenant_id', 'category_id', 'base_uom_id', 'code', 'name',
        'item_type', 'barcode', 'description', 'is_active',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function category()
    {
        return $this->belongsTo(ItemCategory::class, 'category_id');
    }

    public function baseUnit()
    {
        return $this->belongsTo(UnitOfMeasure::class, 'base_uom_id');
    }

    public function unitConversions()
    {
        return $this->hasMany(ItemUomConversion::class);
    }
}
