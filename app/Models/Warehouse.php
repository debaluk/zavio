<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Warehouse extends Model
{
    use HasUuids;

    protected $fillable = [
        'tenant_id', 'business_unit_id', 'code', 'name', 'description', 'is_active',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function businessUnit()
    {
        return $this->belongsTo(BusinessUnit::class);
    }
}
