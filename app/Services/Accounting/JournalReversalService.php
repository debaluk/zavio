<?php

namespace App\Services\Accounting;

use App\Models\AccountingPeriod;
use App\Models\Entity;
use App\Models\JournalEntry;
use App\Models\JournalReversal;
use App\Models\User;
use App\Support\Authorization\OrganizationAccess;
use Illuminate\Support\Facades\DB;
use LogicException;

final class JournalReversalService
{
    public function __construct(
        private readonly OrganizationAccess $organizationAccess,
        private readonly JournalPostingService $postingService
    ) {
    }

    public function reverse(
        JournalEntry $originalJournal,
        AccountingPeriod $reversalPeriod,
        string $documentNo,
        string $reversalDate,
        string $reason,
        User $actor
    ): JournalEntry {
        return DB::transaction(function () use (
            $originalJournal, $reversalPeriod, $documentNo, $reversalDate, $reason, $actor
        ) {
            $original = JournalEntry::query()
                ->whereKey($originalJournal->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($original->status !== 'posted') {
                throw new LogicException('Hanya jurnal posted yang dapat dibalik.');
            }

            if (JournalReversal::query()->where('original_journal_id', $original->id)->exists()) {
                throw new LogicException('Jurnal ini sudah pernah dibalik.');
            }

            if ($reversalPeriod->tenant_id !== $original->tenant_id
                || $reversalPeriod->entity_id !== $original->entity_id) {
                throw new LogicException('Periode reversal harus berada pada Tenant dan Entity yang sama.');
            }

            $entity = Entity::query()
                ->where('tenant_id', $original->tenant_id)
                ->whereKey($original->entity_id)
                ->firstOrFail();

            if (! $this->organizationAccess->canAccessEntityData($actor, $entity)) {
                throw new LogicException('User tidak memiliki akses ke data akuntansi Entity ini.');
            }

            $originalLines = $original->lines()->orderBy('line_no')->get();
            if ($originalLines->count() < 2) {
                throw new LogicException('Jurnal asal tidak memiliki detail yang cukup untuk reversal.');
            }

            $reversal = JournalEntry::create([
                'tenant_id' => $original->tenant_id,
                'entity_id' => $original->entity_id,
                'business_unit_id' => $original->business_unit_id,
                'period_id' => $reversalPeriod->id,
                'document_no' => $documentNo,
                'journal_date' => $reversalDate,
                'description' => 'Reversal '.$original->document_no.': '.$reason,
                'source_type' => 'journal_reversal',
                'source_id' => $original->id,
                'status' => 'draft',
                'created_by' => $actor->id,
            ]);

            foreach ($originalLines as $line) {
                $reversal->lines()->create([
                    'tenant_id' => $original->tenant_id,
                    'entity_id' => $original->entity_id,
                    'account_id' => $line->account_id,
                    'business_unit_id' => $line->business_unit_id,
                    'line_no' => $line->line_no,
                    'description' => $line->description,
                    'debit' => $line->credit,
                    'credit' => $line->debit,
                ]);
            }

            $postedReversal = $this->postingService->post($reversal, $actor);

            JournalReversal::create([
                'tenant_id' => $original->tenant_id,
                'entity_id' => $original->entity_id,
                'original_journal_id' => $original->id,
                'reversal_journal_id' => $postedReversal->id,
                'reason' => $reason,
                'created_by' => $actor->id,
            ]);

            // Intentional state transition performed only by this reversal workflow.
            DB::table('journal_entries')
                ->where('id', $original->id)
                ->where('status', 'posted')
                ->update(['status' => 'reversed', 'updated_at' => now()]);

            return $postedReversal->fresh(['lines', 'period']);
        }, 5);
    }
}
