<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class JournalEntry extends Model
{
    use HasUuids;

    protected $fillable = [
        'tenant_id', 'entity_id', 'business_unit_id', 'period_id', 'document_no',
        'journal_date', 'description', 'source_type', 'source_id', 'status',
        'posted_at', 'posted_by', 'created_by',
    ];

    protected function casts(): array
    {
        return ['journal_date' => 'date', 'posted_at' => 'datetime'];
    }

    public function period() { return $this->belongsTo(AccountingPeriod::class, 'period_id'); }
    public function lines() { return $this->hasMany(JournalLine::class); }
    public function entity() { return $this->belongsTo(Entity::class); }
    public function businessUnit() { return $this->belongsTo(BusinessUnit::class); }
    public function postedBy() { return $this->belongsTo(User::class, 'posted_by'); }
    public function createdBy() { return $this->belongsTo(User::class, 'created_by'); }
}
