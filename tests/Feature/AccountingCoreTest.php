<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AccountingPeriod;
use App\Models\Entity;
use App\Models\FiscalYear;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\Tenant;
use App\Models\TenantUser;
use App\Models\User;
use App\Services\Accounting\JournalPostingService;
use App\Services\Accounting\JournalReversalService;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Database\QueryException;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use LogicException;
use Tests\TestCase;

class AccountingCoreTest extends TestCase
{
    use RefreshDatabase;

    public function test_balanced_draft_journal_can_be_posted_and_then_becomes_immutable(): void
    {
        [$tenant, $entity, $period, $user] = $this->makeAccountingContext();
        $this->grantEntityScope($tenant, $entity, $user);
        [$debitAccount, $creditAccount] = $this->makeAccounts($tenant, $entity);
        $entry = $this->makeJournal($tenant, $entity, $period, $user, $debitAccount, $creditAccount);

        $posted = app(JournalPostingService::class)->post($entry, $user);

        $this->assertSame('posted', $posted->status);
        $this->assertNotNull($posted->posted_at);
        $this->assertSame($user->id, $posted->posted_by);

        try {
            $posted->update(['description' => 'Tidak boleh diubah']);
            $this->fail('Posted journal header should be immutable.');
        } catch (LogicException $exception) {
            $this->assertStringContainsString('tidak boleh diubah', $exception->getMessage());
        }

        try {
            $posted->lines()->firstOrFail()->update(['description' => 'Tidak boleh diubah']);
            $this->fail('Posted journal line should be immutable.');
        } catch (LogicException $exception) {
            $this->assertStringContainsString('hanya dapat dibuat', $exception->getMessage());
        }

        $this->expectException(LogicException::class);
        app(JournalPostingService::class)->post($posted, $user);
    }

    public function test_posted_journal_can_be_reversed_once_in_an_open_period(): void
    {
        [$tenant, $entity, $period, $user] = $this->makeAccountingContext();
        $this->grantEntityScope($tenant, $entity, $user);
        [$debitAccount, $creditAccount] = $this->makeAccounts($tenant, $entity);
        $entry = $this->makeJournal($tenant, $entity, $period, $user, $debitAccount, $creditAccount);

        $posted = app(JournalPostingService::class)->post($entry, $user);
        $reversal = app(JournalReversalService::class)->reverse(
            $posted,
            $period,
            'GJ-2027-REV-0001',
            '2027-01-20',
            'Koreksi jurnal',
            $user
        );

        $this->assertSame('posted', $reversal->status);
        $this->assertSame('reversed', $posted->fresh()->status);
        $this->assertSame('100.00', $reversal->lines()->where('line_no', 1)->value('credit'));
        $this->assertSame('100.00', $reversal->lines()->where('line_no', 2)->value('debit'));

        $this->expectException(LogicException::class);
        app(JournalReversalService::class)->reverse(
            $posted->fresh(),
            $period,
            'GJ-2027-REV-0002',
            '2027-01-21',
            'Reversal duplikat',
            $user
        );
    }

    public function test_unbalanced_journal_cannot_be_posted(): void
    {
        [$tenant, $entity, $period, $user] = $this->makeAccountingContext();
        $this->grantEntityScope($tenant, $entity, $user);
        [$debitAccount, $creditAccount] = $this->makeAccounts($tenant, $entity);
        $entry = $this->makeJournal($tenant, $entity, $period, $user, $debitAccount, $creditAccount, '100.00', '90.00');

        try {
            app(JournalPostingService::class)->post($entry, $user);
            $this->fail('Unbalanced journal should not be posted.');
        } catch (LogicException $exception) {
            $this->assertStringContainsString('harus sama', $exception->getMessage());
        }

        $this->assertSame('draft', $entry->fresh()->status);
    }

    public function test_journal_cannot_be_posted_when_period_is_closed(): void
    {
        [$tenant, $entity, $period, $user] = $this->makeAccountingContext();
        $this->grantEntityScope($tenant, $entity, $user);
        [$debitAccount, $creditAccount] = $this->makeAccounts($tenant, $entity);
        $entry = $this->makeJournal($tenant, $entity, $period, $user, $debitAccount, $creditAccount);
        $period->update(['status' => 'closed']);

        $this->expectException(LogicException::class);
        app(JournalPostingService::class)->post($entry, $user);
    }

    public function test_journal_date_must_be_inside_its_accounting_period(): void
    {
        [$tenant, $entity, $period, $user] = $this->makeAccountingContext();
        $this->grantEntityScope($tenant, $entity, $user);
        [$debitAccount, $creditAccount] = $this->makeAccounts($tenant, $entity);
        $entry = $this->makeJournal($tenant, $entity, $period, $user, $debitAccount, $creditAccount, '100.00', '100.00', '2027-02-01');

        $this->expectException(LogicException::class);
        app(JournalPostingService::class)->post($entry, $user);
    }

    public function test_membership_without_entity_assignment_cannot_post_entity_journal(): void
    {
        [$tenant, $entity, $period, $user] = $this->makeAccountingContext();
        $this->grantEntityScope($tenant, $entity, $user, false);
        [$debitAccount, $creditAccount] = $this->makeAccounts($tenant, $entity);
        $entry = $this->makeJournal($tenant, $entity, $period, $user, $debitAccount, $creditAccount);

        $this->expectException(LogicException::class);
        app(JournalPostingService::class)->post($entry, $user);
    }

    public function test_journal_header_cannot_be_deleted_while_lines_exist(): void
    {
        [$tenant, $entity, $period, $user] = $this->makeAccountingContext();
        [$debitAccount, $creditAccount] = $this->makeAccounts($tenant, $entity);
        $entry = $this->makeJournal($tenant, $entity, $period, $user, $debitAccount, $creditAccount);

        $this->expectException(QueryException::class);

        DB::table('journal_entries')->where('id', $entry->id)->delete();
    }

    public function test_accounting_period_cannot_be_deleted_while_balance_cache_exists(): void
    {
        [$tenant, $entity, $period] = $this->makeAccountingContext();
        [$account] = $this->makeAccounts($tenant, $entity);

        DB::table('account_period_balances')->insert([
            'id' => (string) Str::uuid(),
            'tenant_id' => $tenant->id,
            'entity_id' => $entity->id,
            'period_id' => $period->id,
            'account_id' => $account->id,
            'opening_debit' => '0.00',
            'opening_credit' => '0.00',
            'movement_debit' => '0.00',
            'movement_credit' => '0.00',
            'closing_debit' => '0.00',
            'closing_credit' => '0.00',
        ]);

        $this->expectException(QueryException::class);

        DB::table('accounting_periods')->where('id', $period->id)->delete();
    }

    public function test_account_cannot_be_deleted_while_group_mapping_exists(): void
    {
        [$tenant, $entity] = $this->makeAccountingContext();
        [$account] = $this->makeAccounts($tenant, $entity);
        $groupAccountId = (string) Str::uuid();
        $mappingId = (string) Str::uuid();

        DB::table('group_accounts')->insert([
            'id' => $groupAccountId,
            'tenant_id' => $tenant->id,
            'code' => 'GROUP-100',
            'name' => 'Group Cash',
            'account_type' => 'asset',
            'normal_balance' => 'debit',
            'is_active' => true,
        ]);

        DB::table('group_account_mappings')->insert([
            'id' => $mappingId,
            'tenant_id' => $tenant->id,
            'entity_id' => $entity->id,
            'account_id' => $account->id,
            'group_account_id' => $groupAccountId,
            'effective_from' => '2027-01-01',
        ]);

        $this->expectException(QueryException::class);

        DB::table('accounts')->where('id', $account->id)->delete();
    }

    public function test_journal_cannot_be_deleted_while_reversal_relationship_exists(): void
    {
        [$tenant, $entity, $period, $user] = $this->makeAccountingContext();
        $this->grantEntityScope($tenant, $entity, $user);
        [$debitAccount, $creditAccount] = $this->makeAccounts($tenant, $entity);
        $entry = $this->makeJournal($tenant, $entity, $period, $user, $debitAccount, $creditAccount);
        $posted = app(JournalPostingService::class)->post($entry, $user);

        app(JournalReversalService::class)->reverse(
            $posted,
            $period,
            'GJ-2027-REV-0001',
            '2027-01-20',
            'Koreksi jurnal',
            $user
        );

        $this->expectException(QueryException::class);

        DB::table('journal_entries')->where('id', $posted->id)->delete();
    }

    private function makeAccountingContext(): array
    {
        $tenant = Tenant::create([
            'name' => 'Accounting Tenant',
            'slug' => 'accounting-tenant',
            'status' => 'active',
        ]);

        $entity = Entity::create([
            'tenant_id' => $tenant->id,
            'code' => 'ENT-01',
            'name' => 'Entity One',
        ]);

        $year = FiscalYear::create([
            'tenant_id' => $tenant->id,
            'entity_id' => $entity->id,
            'code' => 'FY2027',
            'name' => 'Fiscal Year 2027',
            'starts_on' => '2027-01-01',
            'ends_on' => '2027-12-31',
            'status' => 'open',
        ]);

        $period = AccountingPeriod::create([
            'tenant_id' => $tenant->id,
            'entity_id' => $entity->id,
            'fiscal_year_id' => $year->id,
            'period_no' => 1,
            'code' => '2027-01',
            'name' => 'January 2027',
            'starts_on' => '2027-01-01',
            'ends_on' => '2027-01-31',
            'status' => 'open',
        ]);

        $user = User::create([
            'name' => 'Accounting User',
            'email' => 'accounting@example.test',
            'password' => 'password',
            'is_active' => true,
        ]);

        app(TenantContext::class)->set($tenant);

        return [$tenant, $entity, $period, $user];
    }

    private function grantEntityScope(Tenant $tenant, Entity $entity, User $user, bool $withEntity = true): void
    {
        $membership = TenantUser::create([
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
            'is_active' => true,
        ]);

        if ($withEntity) {
            DB::table('tenant_user_entities')->insert([
                'tenant_id' => $tenant->id,
                'tenant_user_id' => $membership->id,
                'entity_id' => $entity->id,
            ]);
        }
    }

    private function makeAccounts(Tenant $tenant, Entity $entity): array
    {
        $debit = Account::create([
            'tenant_id' => $tenant->id,
            'entity_id' => $entity->id,
            'code' => '1001',
            'name' => 'Cash',
            'account_type' => 'asset',
            'normal_balance' => 'debit',
            'is_postable' => true,
            'is_active' => true,
        ]);

        $credit = Account::create([
            'tenant_id' => $tenant->id,
            'entity_id' => $entity->id,
            'code' => '3001',
            'name' => 'Equity',
            'account_type' => 'equity',
            'normal_balance' => 'credit',
            'is_postable' => true,
            'is_active' => true,
        ]);

        return [$debit, $credit];
    }

    private function makeJournal(
        Tenant $tenant,
        Entity $entity,
        AccountingPeriod $period,
        User $user,
        Account $debitAccount,
        Account $creditAccount,
        string $debit = '100.00',
        string $credit = '100.00',
        string $date = '2027-01-15'
    ): JournalEntry {
        $entry = JournalEntry::create([
            'tenant_id' => $tenant->id,
            'entity_id' => $entity->id,
            'period_id' => $period->id,
            'document_no' => 'GJ-2027-0001',
            'journal_date' => $date,
            'description' => 'Opening journal',
            'status' => 'draft',
            'created_by' => $user->id,
        ]);

        JournalLine::create([
            'tenant_id' => $tenant->id,
            'entity_id' => $entity->id,
            'journal_entry_id' => $entry->id,
            'account_id' => $debitAccount->id,
            'line_no' => 1,
            'debit' => $debit,
            'credit' => '0.00',
        ]);

        JournalLine::create([
            'tenant_id' => $tenant->id,
            'entity_id' => $entity->id,
            'journal_entry_id' => $entry->id,
            'account_id' => $creditAccount->id,
            'line_no' => 2,
            'debit' => '0.00',
            'credit' => $credit,
        ]);

        return $entry;
    }
}
