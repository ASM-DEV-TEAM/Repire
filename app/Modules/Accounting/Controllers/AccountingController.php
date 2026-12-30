<?php

declare(strict_types=1);

namespace Modules\Accounting\Controllers;

use App\Controllers\BaseController;
use App\Models\AccountModel;
use App\Models\AccountTransactionModel;
use App\Models\CashShiftModel;
use App\Models\CustomerModel;
use App\Models\ExpenseModel;
use App\Models\PartyBalanceModel;
use App\Models\PaymentLineModel;
use App\Models\PaymentModel;
use App\Models\SupplierModel;
use App\Services\AccountLedgerService;
use App\Services\PaymentService;
use CodeIgniter\I18n\Time;
use Config\Database;
use RuntimeException;

final class AccountingController extends BaseController
{
    protected string $permissionPrefix = 'accounting';

    public function index()
    {
        authorize('accounting.account.view|accounting.ledger.view|accounting.shift.open|accounting.expense.create|accounting.payment.collect');

        $tenantId = tenant_id();
        $branchId = $this->activeBranchId();

        $accounts = (new AccountModel())->forTenant($tenantId)->orderBy('id', 'ASC')->findAll();
        $shifts = $branchId
            ? (new CashShiftModel())->forTenant($tenantId)->forBranch($branchId)->orderBy('id', 'DESC')->findAll(20)
            : [];
        $expenses = $branchId
            ? (new ExpenseModel())->forTenant($tenantId)->forBranch($branchId)->orderBy('id', 'DESC')->findAll(20)
            : [];
        $payments = $branchId
            ? (new PaymentModel())->forTenant($tenantId)->forBranch($branchId)->orderBy('id', 'DESC')->findAll(20)
            : [];
        $customers = (new CustomerModel())->forTenant($tenantId)->orderBy('id', 'DESC')->findAll(100);
        $suppliers = (new SupplierModel())->forTenant($tenantId)->orderBy('id', 'DESC')->findAll(100);

        return view('Modules\Accounting\Views\index', [
            'title' => 'Accounting & Cashups',
            'accounts' => $accounts,
            'shifts' => $shifts,
            'expenses' => $expenses,
            'payments' => $payments,
            'customers' => $customers,
            'suppliers' => $suppliers,
            'activeBranchId'   => $branchId,
            'cashShiftEnabled' => cash_shift_enabled($tenantId),
        ]);
    }

    public function storeAccount()
    {
        authorize('accounting.account.manage');

        $tenantId = tenant_id();
        $branchId = $this->activeBranchId();
        $name = trim((string) $this->request->getPost('name'));
        $code = strtoupper(trim((string) $this->request->getPost('code')));
        $type = strtolower(trim((string) $this->request->getPost('account_type')));
        $scope = (string) $this->request->getPost('scope');

        if ($name === '' || $code === '' || ! in_array($type, ['cash', 'bank', 'qr', 'card', 'ar', 'customer_deposit', 'other'], true)) {
            return redirect()->back()->withInput()->with('error', 'Invalid account data.');
        }

        (new AccountModel())->insert([
            'tenant_id' => $tenantId,
            'branch_id' => $scope === 'tenant' ? null : $branchId,
            'code' => $code,
            'name' => $name,
            'account_type' => $type,
            'balance_cents' => 0,
            'is_active' => 1,
        ]);

        return redirect()->to(site_url('accounting'))->with('success', 'Account created.');
    }

    public function openShift()
    {
        authorize('accounting.shift.open');
        $tenantId = tenant_id();
        if (! cash_shift_enabled($tenantId)) {
            return redirect()->back()->with('error', 'Cash shift is disabled in settings.');
        }
        $branchId = $this->activeBranchId();
        $userId = $this->currentUserId();
        $accountId = (int) $this->request->getPost('account_id');
        $opening = (int) $this->request->getPost('opening_float_cents');

        if ($branchId === null || $userId === null) {
            return redirect()->back()->with('error', 'Branch/user context required.');
        }

        $account = (new AccountModel())->forTenant($tenantId)->find($accountId);
        if (! is_array($account) || (string) ($account['account_type'] ?? '') !== 'cash') {
            return redirect()->back()->with('error', 'Cash account required.');
        }

        $existing = (new CashShiftModel())->forTenant($tenantId)->forBranch($branchId)
            ->where('account_id', $accountId)->where('status', 'open')->first();
        if (is_array($existing)) {
            return redirect()->back()->with('error', 'Shift already open for this account.');
        }

        $now = Time::now()->toDateTimeString();
        $db = Database::connect();
        $db->transException(true)->transStart();

        $shiftId = (new CashShiftModel())->insert([
            'tenant_id' => $tenantId,
            'branch_id' => $branchId,
            'account_id' => $accountId,
            'opened_by' => $userId,
            'closed_by' => null,
            'opened_at' => $now,
            'closed_at' => null,
            'opening_float_cents' => $opening,
            'expected_closing_cents' => null,
            'counted_closing_cents' => null,
            'variance_cents' => null,
            'status' => 'open',
            'note' => trim((string) $this->request->getPost('note')) ?: null,
        ], true);

        if ($opening !== 0) {
            (new AccountLedgerService($db))->post($accountId, $opening, $branchId, 'cash_shift', (int) $shiftId, 'Opening float', $tenantId, (int) $shiftId, 'shift_open', 'cash', $userId);
        }

        $db->transComplete();

        return redirect()->to(site_url('accounting'))->with('success', 'Shift opened.');
    }

    public function closeShift(int $shiftId)
    {
        authorize('accounting.shift.close');
        $tenantId = tenant_id();
        if (! cash_shift_enabled($tenantId)) {
            return redirect()->back()->with('error', 'Cash shift is disabled in settings.');
        }
        $branchId = $this->activeBranchId();
        $userId = $this->currentUserId();
        if ($branchId === null || $userId === null) {
            return redirect()->back()->with('error', 'Branch/user context required.');
        }

        $shift = (new CashShiftModel())->forTenant($tenantId)->forBranch($branchId)->find($shiftId);
        if (! is_array($shift) || (string) ($shift['status'] ?? '') !== 'open') {
            return redirect()->back()->with('error', 'Open shift not found.');
        }

        $counted = (int) $this->request->getPost('counted_closing_cents');
        $account = (new AccountModel())->forTenant($tenantId)->find((int) $shift['account_id']);
        if (! is_array($account)) {
            return redirect()->back()->with('error', 'Account not found.');
        }

        $expected = (int) $account['balance_cents'];
        $variance = $counted - $expected;

        (new CashShiftModel())->forTenant($tenantId)->update($shiftId, [
            'closed_by' => $userId,
            'closed_at' => Time::now()->toDateTimeString(),
            'expected_closing_cents' => $expected,
            'counted_closing_cents' => $counted,
            'variance_cents' => $variance,
            'status' => 'closed',
        ]);

        return redirect()->to(site_url('accounting'))->with('success', 'Shift closed.');
    }

    public function storeExpense()
    {
        authorize('accounting.expense.create');
        $tenantId = tenant_id();
        $branchId = $this->activeBranchId();
        $userId = $this->currentUserId();
        if ($branchId === null) {
            return redirect()->back()->with('error', 'Branch context required.');
        }

        $accountId = (int) $this->request->getPost('account_id');
        $amount = (int) $this->request->getPost('amount_cents');
        $category = trim((string) $this->request->getPost('category'));
        $shiftId = $this->request->getPost('shift_id') !== null && $this->request->getPost('shift_id') !== '' ? (int) $this->request->getPost('shift_id') : null;
        if ($amount <= 0 || $category === '') {
            return redirect()->back()->withInput()->with('error', 'Invalid expense data.');
        }

        $account = (new AccountModel())->forTenant($tenantId)->find($accountId);
        if (! is_array($account)) {
            return redirect()->back()->with('error', 'Account not found.');
        }

        try {
            $requiredShiftId = $this->requireOpenCashShiftIfEnabled($tenantId, $branchId, $accountId);
        } catch (RuntimeException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
        if ($requiredShiftId !== null) {
            $shiftId = $requiredShiftId;
        } elseif (! cash_shift_enabled($tenantId)) {
            $shiftId = null;
        }

        $now = Time::now()->toDateTimeString();
        $docNo = 'EXP-' . str_pad((string) ((new ExpenseModel())->forTenant($tenantId)->countAllResults() + 1), 6, '0', STR_PAD_LEFT);
        $db = Database::connect();
        $db->transException(true)->transStart();

        $expenseId = (new ExpenseModel())->insert([
            'tenant_id' => $tenantId,
            'branch_id' => $branchId,
            'account_id' => $accountId,
            'shift_id' => $shiftId,
            'doc_no' => $docNo,
            'category' => $category,
            'amount_cents' => $amount,
            'payee_name' => trim((string) $this->request->getPost('payee_name')) ?: null,
            'note' => trim((string) $this->request->getPost('note')) ?: null,
            'created_by' => $userId,
            'created_at' => $now,
        ], true);

        $paymentMethod = (string) ($account['account_type'] ?? 'cash');
        (new AccountLedgerService($db))->post($accountId, -$amount, $branchId, 'expense', (int) $expenseId, $category, $tenantId, $shiftId, 'expense', $paymentMethod, $userId);

        $db->transComplete();

        return redirect()->to(site_url('accounting'))->with('success', 'Expense recorded.');
    }

    public function storePayment()
    {
        authorize('accounting.payment.collect');
        $tenantId = tenant_id();

        $refType = trim((string) $this->request->getPost('ref_type')) ?: 'manual';
        $refId = $this->request->getPost('ref_id') !== '' ? (int) $this->request->getPost('ref_id') : null;
        $partyType = trim((string) $this->request->getPost('party_type')) ?: null;
        $partyId = $this->request->getPost('party_id') !== '' ? (int) $this->request->getPost('party_id') : null;
        $shiftId = $this->request->getPost('shift_id') !== '' ? (int) $this->request->getPost('shift_id') : null;
        $note = trim((string) $this->request->getPost('note')) ?: null;

        $methods = (array) $this->request->getPost('method');
        $accountIds = (array) $this->request->getPost('account_id');
        $amounts = (array) $this->request->getPost('amount_cents');
        $refs = (array) $this->request->getPost('reference_no');

        $lines = [];
        foreach ($methods as $i => $method) {
            $amount = (int) ($amounts[$i] ?? 0);
            $accountId = (int) ($accountIds[$i] ?? 0);
            if ($method === '' && $amount === 0 && $accountId === 0) {
                continue;
            }
            $lines[] = [
                'method' => (string) $method,
                'account_id' => $accountId,
                'amount_cents' => $amount,
                'reference_no' => (string) ($refs[$i] ?? ''),
            ];
        }

        try {
            $branchId = $this->activeBranchId();
            if ($branchId !== null && cash_shift_enabled($tenantId)) {
                foreach ($lines as $line) {
                    $requiredShiftId = $this->requireOpenCashShiftIfEnabled($tenantId, $branchId, (int) ($line['account_id'] ?? 0));
                    if ($requiredShiftId !== null) {
                        $shiftId = $requiredShiftId;
                    }
                }
            } elseif (! cash_shift_enabled($tenantId)) {
                $shiftId = null;
            }

            (new PaymentService())->recordPayment($refType, $refId, $lines, $partyType, $partyId, $branchId, $shiftId, $note, $this->currentUserId(), $tenantId);
        } catch (RuntimeException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->to(site_url('accounting'))->with('success', 'Payment recorded.');
    }

    public function storeDeposit()
    {
        authorize('accounting.payment.collect');
        try {
            $tenantId = tenant_id();
            $branchId = $this->activeBranchId();
            $shiftId  = $this->request->getPost('shift_id') !== '' ? (int) $this->request->getPost('shift_id') : null;
            $receiveAccountId = (int) $this->request->getPost('receive_account_id');

            if ($branchId !== null && cash_shift_enabled($tenantId)) {
                $requiredShiftId = $this->requireOpenCashShiftIfEnabled($tenantId, $branchId, $receiveAccountId);
                if ($requiredShiftId !== null) {
                    $shiftId = $requiredShiftId;
                }
            } elseif (! cash_shift_enabled($tenantId)) {
                $shiftId = null;
            }

            (new PaymentService())->receiveDeposit(
                partyType: (string) $this->request->getPost('party_type'),
                partyId: (int) $this->request->getPost('party_id'),
                receiveAccountId: $receiveAccountId,
                depositLiabilityAccountId: (int) $this->request->getPost('deposit_liability_account_id'),
                amountCents: (int) $this->request->getPost('amount_cents'),
                receiveMethod: (string) ($this->request->getPost('receive_method') ?: 'cash'),
                branchId: $branchId,
                shiftId: $shiftId,
                referenceNo: trim((string) $this->request->getPost('reference_no')) ?: null,
                note: trim((string) $this->request->getPost('note')) ?: null,
                actorUserId: $this->currentUserId(),
                tenantId: $tenantId
            );
        } catch (RuntimeException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->to(site_url('accounting'))->with('success', 'Deposit received.');
    }

    public function storeCreditSettlement()
    {
        authorize('accounting.payment.collect');
        try {
            $tenantId = tenant_id();
            $branchId = $this->activeBranchId();
            $shiftId  = $this->request->getPost('shift_id') !== '' ? (int) $this->request->getPost('shift_id') : null;
            $receiveAccountId = (int) $this->request->getPost('receive_account_id');

            if ($branchId !== null && cash_shift_enabled($tenantId)) {
                $requiredShiftId = $this->requireOpenCashShiftIfEnabled($tenantId, $branchId, $receiveAccountId);
                if ($requiredShiftId !== null) {
                    $shiftId = $requiredShiftId;
                }
            } elseif (! cash_shift_enabled($tenantId)) {
                $shiftId = null;
            }

            (new PaymentService())->settleCredit(
                partyType: (string) $this->request->getPost('party_type'),
                partyId: (int) $this->request->getPost('party_id'),
                receiveAccountId: $receiveAccountId,
                arAccountId: (int) $this->request->getPost('ar_account_id'),
                amountCents: (int) $this->request->getPost('amount_cents'),
                receiveMethod: (string) ($this->request->getPost('receive_method') ?: 'cash'),
                refType: trim((string) $this->request->getPost('ref_type')) ?: null,
                refId: $this->request->getPost('ref_id') !== '' ? (int) $this->request->getPost('ref_id') : null,
                branchId: $branchId,
                shiftId: $shiftId,
                referenceNo: trim((string) $this->request->getPost('reference_no')) ?: null,
                note: trim((string) $this->request->getPost('note')) ?: null,
                actorUserId: $this->currentUserId(),
                tenantId: $tenantId
            );
        } catch (RuntimeException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->to(site_url('accounting'))->with('success', 'Credit settlement recorded.');
    }

    public function ledger()
    {
        authorize('accounting.ledger.view');
        $tenantId = tenant_id();
        $accountId = (int) $this->request->getGet('account_id');
        $partyType = trim((string) $this->request->getGet('party_type'));
        $partyId = (int) $this->request->getGet('party_id');

        $txModel = (new AccountTransactionModel())->forTenant($tenantId)->orderBy('id', 'DESC');
        if ($accountId > 0) {
            $txModel->where('account_id', $accountId);
        }
        $transactions = $txModel->findAll(200);

        $partyBalances = [];
        if ($partyType !== '' && $partyId > 0) {
            $partyBalances = (new PartyBalanceModel())->forTenant($tenantId)
                ->where('party_type', $partyType)->where('party_id', $partyId)->findAll();
        }

        $accounts = (new AccountModel())->forTenant($tenantId)->orderBy('id', 'ASC')->findAll();

        return view('Modules\Accounting\Views\ledger', [
            'title' => 'Accounting Ledger',
            'transactions' => $transactions,
            'accounts' => $accounts,
            'partyBalances' => $partyBalances,
            'selectedAccountId' => $accountId,
        ]);
    }

    private function requireOpenCashShiftIfEnabled(int $tenantId, int $branchId, int $accountId): ?int
    {
        if (! cash_shift_enabled($tenantId)) {
            return null;
        }

        $account = (new AccountModel())->forTenant($tenantId)->find($accountId);
        if (! is_array($account) || (string) ($account['account_type'] ?? '') !== 'cash') {
            return null;
        }

        $shift = (new CashShiftModel())->forTenant($tenantId)->forBranch($branchId)
            ->where('account_id', $accountId)
            ->where('status', 'open')
            ->first();

        if (! is_array($shift)) {
            throw new RuntimeException('Open cash shift is required for this cash account.');
        }

        return (int) $shift['id'];
    }

    private function activeBranchId(): ?int
    {
        $branchId = session('active_branch_id');
        if (is_numeric($branchId) && (int) $branchId > 0) {
            return (int) $branchId;
        }
        $user = service('context')->user();
        $first = is_array($user) ? ($user['branch_ids'][0] ?? null) : null;
        return is_numeric($first) ? (int) $first : null;
    }

    private function currentUserId(): ?int
    {
        $user = service('context')->user();
        $id = is_array($user) ? (int) ($user['id'] ?? 0) : 0;
        return $id > 0 ? $id : null;
    }
}
