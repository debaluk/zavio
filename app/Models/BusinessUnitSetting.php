<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class BusinessUnitSetting extends Model
{
    use HasUuids;

    protected $fillable = ['tenant_id', 'business_unit_id', 'setting_key', 'setting_value'];

    protected function casts(): array
    {
        return ['setting_value' => 'array'];
    }

    public function businessUnit()
    {
        return $this->belongsTo(BusinessUnit::class);
    }
}
