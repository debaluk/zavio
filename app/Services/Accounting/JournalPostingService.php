<?php

namespace App\Services\Accounting;

use App\Models\Account;
use App\Models\AccountingPeriod;
use App\Models\BusinessUnit;
use App\Models\Entity;
use App\Models\JournalEntry;
use App\Models\User;
use App\Support\Authorization\OrganizationAccess;
use Illuminate\Support\Facades\DB;
use LogicException;

final class JournalPostingService
{
    public function __construct(
        private readonly OrganizationAccess $organizationAccess
    ) {
    }

    public function post(JournalEntry $journalEntry, User $actor): JournalEntry
    {
        return DB::transaction(function () use ($journalEntry, $actor) {
            $entry = JournalEntry::query()
                ->whereKey($journalEntry->id)
                ->lockForUpdate()
                ->firstOrFail();

            $entity = Entity::query()
                ->where('tenant_id', $entry->tenant_id)
                ->whereKey($entry->entity_id)
                ->firstOrFail();

            if (! $this->organizationAccess->canAccessEntityData($actor, $entity)) {
                throw new LogicException('User tidak memiliki akses ke data akuntansi Entity ini.');
            }

            if ($entry->status !== 'draft') {
                throw new LogicException('Hanya jurnal draft yang dapat diposting.');
            }

            $period = AccountingPeriod::query()
                ->where('tenant_id', $entry->tenant_id)
                ->where('entity_id', $entry->entity_id)
                ->whereKey($entry->period_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($period->status !== 'open') {
                throw new LogicException('Periode akuntansi tidak terbuka.');
            }

            $journalDate = $entry->journal_date->toDateString();
            if ($journalDate < $period->starts_on->toDateString()
                || $journalDate > $period->ends_on->toDateString()) {
                throw new LogicException('Tanggal jurnal berada di luar periode akuntansi.');
            }

            $lines = $entry->lines()->lockForUpdate()->get();
            if ($lines->count() < 2) {
                throw new LogicException('Jurnal harus memiliki minimal dua baris.');
            }

            foreach ($lines as $line) {
                $debit = (string) $line->debit;
                $credit = (string) $line->credit;

                if (str_starts_with($debit, '-') || str_starts_with($credit, '-')) {
                    throw new LogicException('Nilai debit dan kredit tidak boleh negatif.');
                }

                $hasDebit = $this->compareDecimal($debit, '0') > 0;
                $hasCredit = $this->compareDecimal($credit, '0') > 0;

                if ($hasDebit === $hasCredit) {
                    throw new LogicException('Setiap baris harus memiliki tepat satu sisi debit atau kredit.');
                }
            }

            $accountIds = $lines->pluck('account_id')->unique()->values();
            $validAccounts = Account::query()
                ->where('tenant_id', $entry->tenant_id)
                ->where('entity_id', $entry->entity_id)
                ->whereIn('id', $accountIds)
                ->where('is_active', true)
                ->where('is_postable', true)
                ->lockForUpdate()
                ->get(['id'])
                ->count();

            if ($validAccounts !== $accountIds->count()) {
                throw new LogicException('Jurnal menggunakan akun nonaktif, non-postable, atau di luar Entity.');
            }

            $unitIds = $lines->pluck('business_unit_id')
                ->filter()
                ->push($entry->business_unit_id)
                ->filter()
                ->unique()
                ->values();

            if ($unitIds->isNotEmpty()) {
                $validUnits = BusinessUnit::query()
                    ->where('tenant_id', $entry->tenant_id)
                    ->where('entity_id', $entry->entity_id)
                    ->whereIn('id', $unitIds)
                    ->where('is_active', true)
                    ->lockForUpdate()
                    ->get(['id'])
                    ->count();

                if ($validUnits !== $unitIds->count()) {
                    throw new LogicException('Jurnal menggunakan Business Unit nonaktif atau di luar Entity.');
                }
            }

            $totals = DB::table('journal_lines')
                ->where('journal_entry_id', $entry->id)
                ->selectRaw('COALESCE(SUM(debit), 0) AS debit_total, COALESCE(SUM(credit), 0) AS credit_total')
                ->first();

            if ($this->compareDecimal((string) $totals->debit_total, (string) $totals->credit_total) !== 0
                || $this->compareDecimal((string) $totals->debit_total, '0') <= 0) {
                throw new LogicException('Total debit dan kredit harus sama dan lebih besar dari nol.');
            }

            $entry->forceFill([
                'status' => 'posted',
                'posted_at' => now(),
                'posted_by' => $actor->id,
            ])->save();

            return $entry->fresh(['lines', 'period']);
        }, 5);
    }

    /**
     * Compare non-negative decimal values without converting money to float.
     */
    private function compareDecimal(string $left, string $right): int
    {
        [$leftWhole, $leftFraction] = array_pad(explode('.', $left, 2), 2, '');
        [$rightWhole, $rightFraction] = array_pad(explode('.', $right, 2), 2, '');

        $leftWhole = ltrim($leftWhole, '0') ?: '0';
        $rightWhole = ltrim($rightWhole, '0') ?: '0';
        $leftFraction = str_pad($leftFraction, 2, '0');
        $rightFraction = str_pad($rightFraction, 2, '0');

        if (strlen($leftWhole) !== strlen($rightWhole)) {
            return strlen($leftWhole) <=> strlen($rightWhole);
        }

        $wholeComparison = strcmp($leftWhole, $rightWhole);
        if ($wholeComparison !== 0) {
            return $wholeComparison <=> 0;
        }

        return strcmp(substr($leftFraction, 0, 2), substr($rightFraction, 0, 2)) <=> 0;
    }
}
