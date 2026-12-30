<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\AccountLedgerInterface;
use App\Events\AccountTransactionPosted;
use App\Models\AccountModel;
use App\Models\AccountTransactionModel;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Events\Events;
use CodeIgniter\I18n\Time;
use Config\Database;
use Config\Services;
use RuntimeException;

/**
 * Single writer for account balances + immutable account_transactions.
 */
final class AccountLedgerService implements AccountLedgerInterface
{
    public function __construct(private readonly ?BaseConnection $db = null)
    {
    }

    public function post(
        int $accountId,
        int $amountDeltaCents,
        ?int $branchId = null,
        ?string $refType = null,
        ?int $refId = null,
        ?string $description = null,
        ?int $tenantId = null,
        ?int $shiftId = null,
        ?string $transType = null,
        ?string $paymentMethod = null,
        ?int $actorUserId = null
    ): array {
        if ($amountDeltaCents === 0) {
            throw new RuntimeException('amount_delta_cents must not be zero.');
        }

        $db              = $this->db ?? Database::connect();
        $context         = Services::context();
        $contextTenantId = method_exists($context, 'tenantId') ? $context->tenantId() : null;

        if ($tenantId !== null) {
            if ($contextTenantId !== null && $contextTenantId !== $tenantId) {
                throw new RuntimeException('Tenant context mismatch.');
            }
        } else {
            $tenantId = $context->requireTenantId();
        }

        $now = Time::now()->toDateTimeString();

        $db->transException(true)->transStart();

        try {
            $account = (new AccountModel())->forTenant($tenantId)->find($accountId);
            if (! is_array($account)) {
                throw new RuntimeException('Account not found.');
            }
            if (! (bool) ($account['is_active'] ?? false)) {
                throw new RuntimeException('Account is inactive.');
            }

            $accountBranchId = isset($account['branch_id']) ? (int) $account['branch_id'] : null;
            if ($accountBranchId !== null && $branchId !== null && $accountBranchId !== $branchId) {
                throw new RuntimeException('Account does not belong to the requested branch.');
            }

            $before = (int) $account['balance_cents'];
            $after  = $before + $amountDeltaCents;

            (new AccountModel())->forTenant($tenantId)->update($accountId, ['balance_cents' => $after]);

            $txId = (new AccountTransactionModel())->forTenant($tenantId)->insert([
                'tenant_id'            => $tenantId,
                'account_id'           => $accountId,
                'branch_id'            => $branchId ?? $accountBranchId,
                'shift_id'             => $shiftId,
                'trans_type'           => $transType,
                'payment_method'       => $paymentMethod,
                'ref_type'             => $refType,
                'ref_id'               => $refId,
                'actor_user_id'        => $actorUserId,
                'amount_delta_cents'   => $amountDeltaCents,
                'balance_before_cents' => $before,
                'balance_after_cents'  => $after,
                'description'          => $description,
                'created_at'           => $now,
            ], true);

            $dto = new AccountTransactionPosted(
                tenantId: $tenantId,
                accountId: $accountId,
                branchId: $branchId ?? $accountBranchId,
                amountDeltaCents: $amountDeltaCents,
                balanceBeforeCents: $before,
                balanceAfterCents: $after,
                refType: $refType,
                refId: $refId,
                description: $description,
                shiftId: $shiftId,
                transType: $transType,
                paymentMethod: $paymentMethod,
                actorUserId: $actorUserId,
            );

            // Must stay inside the transaction so listener failures roll back the posting.
            Events::trigger(AccountTransactionPosted::NAME, $dto);

            $db->transComplete();

            return [
                'transaction_id'      => (int) $txId,
                'balance_after_cents' => $after,
            ];
        } catch (\Throwable $e) {
            if ($db->transStatus() !== false) {
                $db->transRollback();
            }
            throw $e;
        }
    }
}