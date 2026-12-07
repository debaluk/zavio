<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use LogicException;

class JournalLine extends Model
{
    use HasUuids;

    protected $fillable = [
        'tenant_id', 'entity_id', 'journal_entry_id', 'account_id',
        'business_unit_id', 'line_no', 'description', 'debit', 'credit',
    ];

    protected function casts(): array
    {
        return ['line_no' => 'integer', 'debit' => 'decimal:2', 'credit' => 'decimal:2'];
    }

    protected static function booted(): void
    {
        static::saving(function (self $line) {
            $entry = JournalEntry::query()->find($line->journal_entry_id);
            if (! $entry || $entry->status !== 'draft') {
                throw new LogicException('Baris hanya dapat dibuat atau diubah selama jurnal berstatus draft.');
            }
        });

        static::deleting(function (self $line) {
            $entry = JournalEntry::query()->find($line->journal_entry_id);
            if (! $entry || $entry->status !== 'draft') {
                throw new LogicException('Baris jurnal posted tidak boleh dihapus.');
            }
        });
    }

    public function journalEntry() { return $this->belongsTo(JournalEntry::class); }
    public function account() { return $this->belongsTo(Account::class); }
    public function businessUnit() { return $this->belongsTo(BusinessUnit::class); }
}
