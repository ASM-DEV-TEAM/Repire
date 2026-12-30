<?php

declare(strict_types=1);

use App\Models\AccountModel;
use App\Models\AccountTransactionModel;
use App\Models\PartyBalanceModel;
use App\Services\AccountLedgerService;
use App\Services\PaymentService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use Config\Database;
use Config\Services;

final class AccountingLedgerTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $namespace = null;

    protected function setUp(): void
    {
        parent::setUp();
        Services::context()->clear();
    }

    protected function tearDown(): void
    {
        Services::context()->clear();
        parent::tearDown();
    }

    public function testAccountLedgerPostIsAppendOnlyAndAtomic(): void
    {
        $tenantId  = $this->createTenant('Acme');
        $accountId = $this->createAccount($tenantId, 'CASH1', 'cash');

        $service = new AccountLedgerService(Database::connect());
        $r1 = $service->post($accountId, 10050, null, 'manual', 1, 'in', $tenantId, null, 'income', 'cash', 1);
        $r2 = $service->post($accountId, -2500, null, 'manual', 2, 'out', $tenantId, null, 'expense', 'cash', 1);

        $this->assertSame(10050, $r1['balance_after_cents']);
        $this->assertSame(7550, $r2['balance_after_cents']);

        $account = $this->findAccount($tenantId, $accountId);
        $txs     = $this->accountTxs($tenantId, $accountId);

        $this->assertSame(7550, (int) $account['balance_cents']);
        $this->assertCount(2, $txs);
        $this->assertSame(7550, array_sum(array_map(static fn (array $r): int => (int) $r['amount_delta_cents'], $txs)));
        $this->assertSame(10050, (int) $txs[0]['balance_after_cents']);
        $this->assertSame(7550, (int) $txs[1]['balance_after_cents']);
    }

    public function testLedgerRollbackWhenListenerFails(): void
    {
        $tenantId  = $this->createTenant('Rollback');
        $accountId = $this->createAccount($tenantId, 'CASH2', 'cash');
        $service   = new AccountLedgerService(Database::connect());

        \CodeIgniter\Events\Events::on('account.transaction.posted', static function (): void {
            throw new RuntimeException('boom');
        });

        try {
            $service->post($accountId, 5000, null, 'manual', 1, 'x', $tenantId, null, 'income', 'cash', 1);
            $this->fail('Expected exception.');
        } catch (RuntimeException $e) {
            $this->assertSame('boom', $e->getMessage());
        } finally {
            \CodeIgniter\Events\Events::removeAllListeners('account.transaction.posted');
        }

        $account = $this->findAccount($tenantId, $accountId);
        $count   = Database::connect()->table('account_transactions')->where('tenant_id', $tenantId)->where('account_id', $accountId)->countAllResults();

        $this->assertSame(0, (int) $account['balance_cents']);
        $this->assertSame(0, $count);
    }

    public function testSplitPaymentPartialAndMethods(): void
    {
        $tenantId = $this->createTenant('Pay');
        $branchId = $this->createBranch($tenantId);
        $cash     = $this->createAccount($tenantId, 'CASH', 'cash', $branchId);
        $bank     = $this->createAccount($tenantId, 'BANK', 'bank');

        $service = new PaymentService(Database::connect());
        $service->recordPayment('manual_bill', 99, [
            ['method' => 'cash', 'account_id' => $cash, 'amount_cents' => 3000, 'reference_no' => ''],
            ['method' => 'transfer', 'account_id' => $bank, 'amount_cents' => 7000, 'reference_no' => 'slip1'],
        ], null, null, $branchId, null, 'part1', null, $tenantId);

        $service->recordPayment('manual_bill', 99, [
            ['method' => 'cash', 'account_id' => $cash, 'amount_cents' => 2000, 'reference_no' => ''],
        ], null, null, $branchId, null, 'part2', null, $tenantId);

        $cashAcc = $this->findAccount($tenantId, $cash);
        $bankAcc = $this->findAccount($tenantId, $bank);
        $txs     = Database::connect()->table('account_transactions')->where('tenant_id', $tenantId)->get()->getResultArray();

        $this->assertSame(5000, (int) $cashAcc['balance_cents']);
        $this->assertSame(7000, (int) $bankAcc['balance_cents']);
        $this->assertCount(3, $txs);
        $this->assertSame(12000, array_sum(array_map(static fn (array $r): int => (int) $r['amount_delta_cents'], $txs)));
    }

    public function testCreditAndDepositForCustomerAndSupplier(): void
    {
        $tenantId = $this->createTenant('Party');
        $branchId = $this->createBranch($tenantId);
        $cash     = $this->createAccount($tenantId, 'CASH', 'cash', $branchId);
        $ar       = $this->createAccount($tenantId, 'AR', 'ar');
        $dep      = $this->createAccount($tenantId, 'DEP', 'customer_deposit');

        $payment = new PaymentService(Database::connect());
        $payment->receiveDeposit('customer', 10, $cash, $dep, 10000, 'cash', $branchId, null, 'R1', 'deposit', null, $tenantId);

        $payment->recordPayment('manual_bill', 1, [
            ['method' => 'deposit', 'account_id' => $dep, 'amount_cents' => 3000],
        ], 'customer', 10, $branchId, null, 'use deposit', null, $tenantId);

        $payment->recordPayment('manual_bill', 2, [
            ['method' => 'credit', 'account_id' => $ar, 'amount_cents' => 5000],
        ], 'customer', 10, $branchId, null, 'credit sale', null, $tenantId);

        $payment->settleCredit('customer', 10, $cash, $ar, 2000, 'cash', 'manual_bill', 2, $branchId, null, 'S1', 'settle', null, $tenantId);

        $cashAcc = $this->findAccount($tenantId, $cash);
        $arAcc   = $this->findAccount($tenantId, $ar);
        $depAcc  = $this->findAccount($tenantId, $dep);
        $balance = Database::connect()->table('party_balances')->where('tenant_id', $tenantId)->where('party_type', 'customer')->where('party_id', 10)->get()->getRowArray();

        $this->assertSame(12000, (int) $cashAcc['balance_cents']);
        $this->assertSame(3000, (int) $arAcc['balance_cents']);
        $this->assertSame(7000, (int) $depAcc['balance_cents']);
        $this->assertIsArray($balance);
        $this->assertSame(3000, (int) $balance['credit_balance_cents']);
        $this->assertSame(7000, (int) $balance['deposit_balance_cents']);
    }

    public function testCannotApplyMoreDepositThanBalance(): void
    {
        $tenantId = $this->createTenant('Over');
        $branchId = $this->createBranch($tenantId);
        $dep      = $this->createAccount($tenantId, 'DEP', 'customer_deposit');
        $payment  = new PaymentService(Database::connect());

        $this->expectException(RuntimeException::class);
        $payment->recordPayment('manual_bill', 1, [
            ['method' => 'deposit', 'account_id' => $dep, 'amount_cents' => 1000],
        ], 'customer', 77, $branchId, null, 'nope', null, $tenantId);
    }

    public function testTenantIsolationForAccounts(): void
    {
        $a    = $this->createTenant('A');
        $b    = $this->createTenant('B');
        $accA = $this->createAccount($a, 'CASH-A', 'cash');
        $this->createAccount($b, 'CASH-B', 'cash');

        $found = Database::connect()->table('accounts')->where('tenant_id', $a)->get()->getResultArray();
        $this->assertCount(1, $found);
        $this->assertSame($accA, (int) $found[0]['id']);

        $this->expectException(RuntimeException::class);
        (new AccountLedgerService(Database::connect()))->post($accA, 100, null, 'manual', 1, null, $b);
    }

    public function testTenantSourceMismatchIsRejected(): void
    {
        $a    = $this->createTenant('CtxA');
        $b    = $this->createTenant('CtxB');
        $accB = $this->createAccount($b, 'CASH-B', 'cash');

        Services::context()->setTenantId($a);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Tenant context mismatch.');
        (new AccountLedgerService(Database::connect()))->post($accB, 100, null, 'manual', 1, null, $b);
    }

    public function testPaymentServiceRejectsTenantMismatch(): void
    {
        $a        = $this->createTenant('PayA');
        $b        = $this->createTenant('PayB');
        $branchB  = $this->createBranch($b);
        $cashB    = $this->createAccount($b, 'CASH-B', 'cash', $branchB);

        Services::context()->setTenantId($a);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Tenant context mismatch.');
        (new PaymentService(Database::connect()))->recordPayment('manual_bill', 1, [
            ['method' => 'cash', 'account_id' => $cashB, 'amount_cents' => 1000],
        ], null, null, $branchB, null, 'x', null, $b);
    }

    public function testCashShiftToggleUsesTenantContext(): void
    {
        helper('tenant_settings');
        $a = $this->createTenant('ToggleA');
        $b = $this->createTenant('ToggleB');

        $this->assertFalse(cash_shift_enabled($a));
        $this->assertFalse(cash_shift_enabled($b));

        tenant_setting_set('Accounting.cashShiftEnabled', true, $a);

        $this->assertTrue(cash_shift_enabled($a));
        $this->assertFalse(cash_shift_enabled($b));
    }

    private function createTenant(string $name): int
    {
        $db = Database::connect();
        $db->table('tenants')->insert([
            'name' => $name,
            'slug' => strtolower($name) . '-' . random_int(1000, 9999),
            'status' => 'active',
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        return (int) $db->insertID();
    }

    private function createBranch(int $tenantId): int
    {
        $db = Database::connect();
        $db->table('branches')->insert([
            'tenant_id' => $tenantId,
            'name' => 'Main',
            'code' => 'MAIN-' . random_int(100, 999),
            'is_active' => 1,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        return (int) $db->insertID();
    }

    private function createAccount(int $tenantId, string $code, string $type, ?int $branchId = null): int
    {
        $db = Database::connect();
        $db->table('accounts')->insert([
            'tenant_id' => $tenantId,
            'branch_id' => $branchId,
            'code' => $code,
            'name' => $code,
            'account_type' => $type,
            'balance_cents' => 0,
            'is_active' => 1,
        ]);

        return (int) $db->insertID();
    }

    /** @return array<string,mixed> */
    private function findAccount(int $tenantId, int $accountId): array
    {
        $row = Database::connect()->table('accounts')->where('tenant_id', $tenantId)->where('id', $accountId)->get()->getRowArray();
        $this->assertIsArray($row);
        return $row;
    }

    /** @return list<array<string,mixed>> */
    private function accountTxs(int $tenantId, int $accountId): array
    {
        return Database::connect()->table('account_transactions')->where('tenant_id', $tenantId)->where('account_id', $accountId)->orderBy('id', 'ASC')->get()->getResultArray();
    }
}
