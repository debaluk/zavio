<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class AccountPeriodBalance extends Model
{
    use HasUuids;

    protected $fillable = [
        'tenant_id', 'entity_id', 'period_id', 'account_id',
        'opening_debit', 'opening_credit', 'movement_debit', 'movement_credit',
        'closing_debit', 'closing_credit', 'calculated_at',
    ];

    protected function casts(): array
    {
        return [
            'opening_debit' => 'decimal:2', 'opening_credit' => 'decimal:2',
            'movement_debit' => 'decimal:2', 'movement_credit' => 'decimal:2',
            'closing_debit' => 'decimal:2', 'closing_credit' => 'decimal:2',
            'calculated_at' => 'datetime',
        ];
    }

    public function account() { return $this->belongsTo(Account::class); }
    public function period() { return $this->belongsTo(AccountingPeriod::class, 'period_id'); }
}
