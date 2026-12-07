<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class DocumentSequence extends Model
{
    use HasUuids;

    protected $fillable = [
        'tenant_id', 'entity_id', 'numbering_profile_id', 'business_unit_id',
        'scope_key', 'period_key', 'last_number',
    ];

    protected function casts(): array
    {
        return ['last_number' => 'integer'];
    }

    public function numberingProfile()
    {
        return $this->belongsTo(NumberingProfile::class);
    }

    public function businessUnit()
    {
        return $this->belongsTo(BusinessUnit::class);
    }
}
