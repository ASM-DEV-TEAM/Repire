<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AccountModel;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\I18n\Time;
use Config\Database;
use Config\Services;
use RuntimeException;

final class PaymentService
{
    public function __construct(private readonly ?BaseConnection $db = null)
    {
    }

    /**
     * Record a payment (one or many method lines) against a ref.
     * Supports split methods and can be called multiple times for the same ref (partial payments).
     *
     * @param array<int,array{method:string,account_id:int,amount_cents:int,reference_no?:string|null}> $lines
     * @return array{payment_id:int,payment_no:string,total_cents:int}
     */
    public function recordPayment(
        string $refType,
        ?int $refId,
        array $lines,
        ?string $partyType = null,
        ?int $partyId = null,
        ?int $branchId = null,
        ?int $shiftId = null,
        ?string $note = null,
        ?int $actorUserId = null,
        ?int $tenantId = null
    ): array {
        $tenantId    = $this->resolveTenantId($tenantId);
        $actorUserId = $actorUserId ?? $this->currentUserId();
        $branchId    = $branchId ?? $this->currentBranchId();
        $now = Time::now()->toDateTimeString();

        if ($branchId === null) {
            throw new RuntimeException('Branch context is required for payments.');
        }
        if ($lines === []) {
            throw new RuntimeException('At least one payment line is required.');
        }

        $normalized = [];
        $total = 0;
        foreach ($lines as $line) {
            $method = strtolower(trim((string) ($line['method'] ?? '')));
            $accountId = (int) ($line['account_id'] ?? 0);
            $amount = (int) ($line['amount_cents'] ?? 0);
            $referenceNo = isset($line['reference_no']) ? trim((string) $line['reference_no']) : null;

            if (! in_array($method, ['cash', 'transfer', 'qr', 'card', 'credit', 'deposit'], true)) {
                throw new RuntimeException('Invalid payment method: ' . $method);
            }
            if ($accountId <= 0 || $amount <= 0) {
                throw new RuntimeException('Each payment line needs a valid account and positive amount.');
            }
            $normalized[] = [
                'method' => $method,
                'account_id' => $accountId,
                'amount_cents' => $amount,
                'reference_no' => $referenceNo !== '' ? $referenceNo : null,
            ];
            $total += $amount;
        }

        $db = $this->db ?? Database::connect();
        $db->transException(true)->transStart();

        $paymentNo = $this->nextPaymentNo($tenantId);
        $db->table('payments')->insert([
            'tenant_id'              => $tenantId,
            'branch_id'              => $branchId,
            'payment_no'             => $paymentNo,
            'ref_type'               => $refType,
            'ref_id'                 => $refId,
            'party_type'             => $partyType,
            'party_id'               => $partyId,
            'status'                 => 'posted',
            'total_cents'            => $total,
            'received_by'            => $actorUserId,
            'paid_at'                => $now,
            'shift_id'               => $shiftId,
            'note'                   => $note,
            'reversal_of_payment_id' => null,
            'created_at'             => $now,
        ]);
        $paymentId = (int) $db->insertID();

        $ledger = new AccountLedgerService($db);
        $partyLedger = new PartyLedgerService($db);

        foreach ($normalized as $line) {
            $account = $this->findAccount($tenantId, $line['account_id']);
            $this->assertMethodAccount($line['method'], $account);

            $db->table('payment_lines')->insert([
                'tenant_id'    => $tenantId,
                'payment_id'   => (int) $paymentId,
                'method'       => $line['method'],
                'account_id'   => $line['account_id'],
                'amount_cents' => $line['amount_cents'],
                'reference_no' => $line['reference_no'],
                'created_at'   => $now,
            ]);

            if (in_array($line['method'], ['cash', 'transfer', 'qr', 'card'], true)) {
                $ledger->post(
                    accountId: $line['account_id'],
                    amountDeltaCents: $line['amount_cents'],
                    branchId: $branchId,
                    refType: $refType,
                    refId: $refId,
                    description: $note ?? 'Payment received',
                    tenantId: $tenantId,
                    shiftId: $shiftId,
                    transType: 'payment_receive',
                    paymentMethod: $line['method'],
                    actorUserId: $actorUserId
                );
                continue;
            }

            if ($line['method'] === 'credit') {
                $this->requireParty($partyType, $partyId);
                $ledger->post(
                    accountId: $line['account_id'],
                    amountDeltaCents: $line['amount_cents'],
                    branchId: $branchId,
                    refType: $refType,
                    refId: $refId,
                    description: $note ?? 'Credit charge',
                    tenantId: $tenantId,
                    shiftId: $shiftId,
                    transType: 'credit_charge',
                    paymentMethod: 'credit',
                    actorUserId: $actorUserId
                );
                $partyLedger->post(
                    partyType: (string) $partyType,
                    partyId: (int) $partyId,
                    bucket: 'credit',
                    amountDeltaCents: $line['amount_cents'],
                    entryType: 'credit_charge',
                    branchId: $branchId,
                    refType: $refType,
                    refId: $refId,
                    paymentId: (int) $paymentId,
                    actorUserId: $actorUserId,
                    note: $note,
                    tenantId: $tenantId
                );
                continue;
            }

            // deposit apply
            $this->requireParty($partyType, $partyId);
            $ledger->post(
                accountId: $line['account_id'],
                amountDeltaCents: -$line['amount_cents'],
                branchId: $branchId,
                refType: $refType,
                refId: $refId,
                description: $note ?? 'Deposit applied',
                tenantId: $tenantId,
                shiftId: $shiftId,
                transType: 'deposit_apply',
                paymentMethod: 'deposit',
                actorUserId: $actorUserId
            );
            $partyLedger->post(
                partyType: (string) $partyType,
                partyId: (int) $partyId,
                bucket: 'deposit',
                amountDeltaCents: -$line['amount_cents'],
                entryType: 'deposit_apply',
                branchId: $branchId,
                refType: $refType,
                refId: $refId,
                paymentId: (int) $paymentId,
                actorUserId: $actorUserId,
                note: $note,
                tenantId: $tenantId
            );
        }

        $db->transComplete();

        return ['payment_id' => (int) $paymentId, 'payment_no' => $paymentNo, 'total_cents' => $total];
    }

    /**
     * Receive deposit from customer/supplier into a real money account and increase deposit liability.
     *
     * @return array{payment_id:int,payment_no:string,total_cents:int}
     */
    public function receiveDeposit(
        string $partyType,
        int $partyId,
        int $receiveAccountId,
        int $depositLiabilityAccountId,
        int $amountCents,
        string $receiveMethod = 'cash',
        ?int $branchId = null,
        ?int $shiftId = null,
        ?string $referenceNo = null,
        ?string $note = null,
        ?int $actorUserId = null,
        ?int $tenantId = null
    ): array {
        if ($amountCents <= 0) {
            throw new RuntimeException('Deposit amount must be positive.');
        }
        $receiveMethod = strtolower(trim($receiveMethod));
        if (! in_array($receiveMethod, ['cash', 'transfer', 'qr', 'card'], true)) {
            throw new RuntimeException('Invalid deposit receive method.');
        }
        $this->requireParty($partyType, $partyId);

        $tenantId    = $this->resolveTenantId($tenantId);
        $actorUserId = $actorUserId ?? $this->currentUserId();
        $branchId    = $branchId ?? $this->currentBranchId();
        $now         = Time::now()->toDateTimeString();
        if ($branchId === null) {
            throw new RuntimeException('Branch context is required.');
        }

        $receive   = $this->findAccount($tenantId, $receiveAccountId);
        $liability = $this->findAccount($tenantId, $depositLiabilityAccountId);
        $this->assertMethodAccount($receiveMethod, $receive);
        if (($liability['account_type'] ?? '') !== 'customer_deposit') {
            throw new RuntimeException('Deposit liability account type must be customer_deposit.');
        }

        $db = $this->db ?? Database::connect();
        $db->transException(true)->transStart();

        $refType   = $partyType === 'supplier' ? 'supplier_deposit' : 'customer_deposit';
        $paymentNo = $this->nextPaymentNo($tenantId);
        $db->table('payments')->insert([
            'tenant_id'              => $tenantId,
            'branch_id'              => $branchId,
            'payment_no'             => $paymentNo,
            'ref_type'               => $refType,
            'ref_id'                 => $partyId,
            'party_type'             => $partyType,
            'party_id'               => $partyId,
            'status'                 => 'posted',
            'total_cents'            => $amountCents,
            'received_by'            => $actorUserId,
            'paid_at'                => $now,
            'shift_id'               => $shiftId,
            'note'                   => $note,
            'reversal_of_payment_id' => null,
            'created_at'             => $now,
        ]);
        $paymentId = (int) $db->insertID();

        $db->table('payment_lines')->insert([
            'tenant_id'    => $tenantId,
            'payment_id'   => $paymentId,
            'method'       => $receiveMethod,
            'account_id'   => $receiveAccountId,
            'amount_cents' => $amountCents,
            'reference_no' => $referenceNo,
            'created_at'   => $now,
        ]);

        $ledger      = new AccountLedgerService($db);
        $partyLedger = new PartyLedgerService($db);

        $ledger->post($receiveAccountId, $amountCents, $branchId, $refType, $partyId, $note ?? 'Deposit received', $tenantId, $shiftId, 'deposit_receive', $receiveMethod, $actorUserId);
        $ledger->post($depositLiabilityAccountId, $amountCents, $branchId, $refType, $partyId, $note ?? 'Deposit liability increase', $tenantId, $shiftId, 'deposit_liability_increase', 'deposit', $actorUserId);
        $partyLedger->post($partyType, $partyId, 'deposit', $amountCents, 'deposit_receive', $branchId, $refType, $partyId, (int) $paymentId, $actorUserId, $note, $tenantId);

        $db->transComplete();

        return ['payment_id' => (int) $paymentId, 'payment_no' => $paymentNo, 'total_cents' => $amountCents];
    }

    /**
     * Settle outstanding credit (AR/AP) by receiving/paying real money.
     *
     * @return array{payment_id:int,payment_no:string,total_cents:int}
     */
    public function settleCredit(
        string $partyType,
        int $partyId,
        int $receiveAccountId,
        int $arAccountId,
        int $amountCents,
        string $receiveMethod = 'cash',
        ?string $refType = null,
        ?int $refId = null,
        ?int $branchId = null,
        ?int $shiftId = null,
        ?string $referenceNo = null,
        ?string $note = null,
        ?int $actorUserId = null,
        ?int $tenantId = null
    ): array {
        if ($amountCents <= 0) {
            throw new RuntimeException('Settlement amount must be positive.');
        }
        $receiveMethod = strtolower(trim($receiveMethod));
        if (! in_array($receiveMethod, ['cash', 'transfer', 'qr', 'card'], true)) {
            throw new RuntimeException('Invalid settlement method.');
        }
        $this->requireParty($partyType, $partyId);

        $tenantId    = $this->resolveTenantId($tenantId);
        $actorUserId = $actorUserId ?? $this->currentUserId();
        $branchId    = $branchId ?? $this->currentBranchId();
        $now         = Time::now()->toDateTimeString();
        if ($branchId === null) {
            throw new RuntimeException('Branch context is required.');
        }

        $receive = $this->findAccount($tenantId, $receiveAccountId);
        $ar      = $this->findAccount($tenantId, $arAccountId);
        $this->assertMethodAccount($receiveMethod, $receive);
        if (($ar['account_type'] ?? '') !== 'ar') {
            throw new RuntimeException('AR account type must be ar.');
        }

        $db = $this->db ?? Database::connect();
        $db->transException(true)->transStart();

        $refType   = $refType ?? ($partyType === 'supplier' ? 'supplier_credit_settlement' : 'customer_credit_settlement');
        $refId     = $refId ?? $partyId;
        $paymentNo = $this->nextPaymentNo($tenantId);
        $db->table('payments')->insert([
            'tenant_id'              => $tenantId,
            'branch_id'              => $branchId,
            'payment_no'             => $paymentNo,
            'ref_type'               => $refType,
            'ref_id'                 => $refId,
            'party_type'             => $partyType,
            'party_id'               => $partyId,
            'status'                 => 'posted',
            'total_cents'            => $amountCents,
            'received_by'            => $actorUserId,
            'paid_at'                => $now,
            'shift_id'               => $shiftId,
            'note'                   => $note,
            'reversal_of_payment_id' => null,
            'created_at'             => $now,
        ]);
        $paymentId = (int) $db->insertID();

        $db->table('payment_lines')->insert([
            'tenant_id'    => $tenantId,
            'payment_id'   => $paymentId,
            'method'       => $receiveMethod,
            'account_id'   => $receiveAccountId,
            'amount_cents' => $amountCents,
            'reference_no' => $referenceNo,
            'created_at'   => $now,
        ]);

        $ledger      = new AccountLedgerService($db);
        $partyLedger = new PartyLedgerService($db);

        $ledger->post($receiveAccountId, $amountCents, $branchId, $refType, $refId, $note ?? 'Credit settlement received', $tenantId, $shiftId, 'credit_settle_receive', $receiveMethod, $actorUserId);
        $ledger->post($arAccountId, -$amountCents, $branchId, $refType, $refId, $note ?? 'Credit settlement AR reduction', $tenantId, $shiftId, 'credit_settle', 'credit', $actorUserId);
        $partyLedger->post($partyType, $partyId, 'credit', -$amountCents, 'credit_settle', $branchId, $refType, $refId, (int) $paymentId, $actorUserId, $note, $tenantId);

        $db->transComplete();

        return ['payment_id' => (int) $paymentId, 'payment_no' => $paymentNo, 'total_cents' => $amountCents];
    }

    private function resolveTenantId(?int $tenantId): int
    {
        $context         = Services::context();
        $contextTenantId = method_exists($context, 'tenantId') ? $context->tenantId() : null;

        if ($tenantId !== null) {
            if ($contextTenantId !== null && $contextTenantId !== $tenantId) {
                throw new RuntimeException('Tenant context mismatch.');
            }

            return $tenantId;
        }

        return $context->requireTenantId();
    }

    private function nextPaymentNo(int $tenantId): string
    {
        $db = $this->db ?? Database::connect();
        $n  = $db->table('payments')->where('tenant_id', $tenantId)->countAllResults() + 1;

        return 'PMT-' . str_pad((string) $n, 6, '0', STR_PAD_LEFT);
    }

    /** @return array<string,mixed> */
    private function findAccount(int $tenantId, int $accountId): array
    {
        $account = (new AccountModel())->forTenant($tenantId)->find($accountId);
        if (! is_array($account)) {
            throw new RuntimeException('Account not found.');
        }
        if (! (bool) ($account['is_active'] ?? false)) {
            throw new RuntimeException('Account is inactive.');
        }
        return $account;
    }

    /** @param array<string,mixed> $account */
    private function assertMethodAccount(string $method, array $account): void
    {
        $type = (string) ($account['account_type'] ?? '');
        $ok = match ($method) {
            'cash' => $type === 'cash',
            'transfer', 'qr' => in_array($type, ['bank', 'qr', 'other'], true),
            'card' => in_array($type, ['card', 'bank', 'other'], true),
            'credit' => $type === 'ar',
            'deposit' => $type === 'customer_deposit',
            default => false,
        };
        if (! $ok) {
            throw new RuntimeException('Payment method does not match account type.');
        }
    }

    private function requireParty(?string $partyType, ?int $partyId): void
    {
        if (! in_array($partyType, ['customer', 'supplier'], true) || ($partyId ?? 0) <= 0) {
            throw new RuntimeException('A valid customer/supplier party is required.');
        }
    }

    private function currentUserId(): ?int
    {
        try {
            $user = Services::context()->user();
        } catch (\Throwable) {
            return null;
        }

        if (is_array($user)) {
            $id = (int) ($user['id'] ?? 0);
            return $id > 0 ? $id : null;
        }

        if (is_object($user) && isset($user->id)) {
            $id = (int) $user->id;
            return $id > 0 ? $id : null;
        }

        return null;
    }

    private function currentBranchId(): ?int
    {
        try {
            $id = Services::context()->requireBranchId();
            return $id > 0 ? $id : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
