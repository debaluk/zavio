<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class JournalReversal extends Model
{
    use HasUuids;

    protected $fillable = [
        'tenant_id', 'entity_id', 'original_journal_id', 'reversal_journal_id',
        'reason', 'created_by',
    ];

    public function originalJournal() { return $this->belongsTo(JournalEntry::class, 'original_journal_id'); }
    public function reversalJournal() { return $this->belongsTo(JournalEntry::class, 'reversal_journal_id'); }
    public function createdBy() { return $this->belongsTo(User::class, 'created_by'); }
}
