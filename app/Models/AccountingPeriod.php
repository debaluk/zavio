<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class AccountingPeriod extends Model
{
    use HasUuids;

    protected $fillable = [
        'tenant_id', 'entity_id', 'fiscal_year_id', 'period_no', 'code', 'name',
        'starts_on', 'ends_on', 'status', 'closed_at', 'closed_by',
    ];

    protected function casts(): array
    {
        return [
            'period_no' => 'integer',
            'starts_on' => 'date',
            'ends_on' => 'date',
            'closed_at' => 'datetime',
        ];
    }

    public function fiscalYear()
    {
        return $this->belongsTo(FiscalYear::class);
    }

    public function journalEntries()
    {
        return $this->hasMany(JournalEntry::class, 'period_id');
    }

    public function accountBalances()
    {
        return $this->hasMany(AccountPeriodBalance::class, 'period_id');
    }

    public function closedBy()
    {
        return $this->belongsTo(User::class, 'closed_by');
    }
}
