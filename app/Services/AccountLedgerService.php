<?php
declare(strict_types=1);
namespace App\Services;
use App\Models\AccountModel;
use App\Models\AccountTransactionModel;
use CodeIgniter\Database\BaseConnection;
use Config\Database;
use Config\Services;

final class AccountLedgerService
{
    public function __construct(private readonly ?BaseConnection $db = null) {}

    public function post(
        int $accountId,
        int $amountDeltaCents,
        ?int $branchId = null,
        ?string $refType = null,
        ?int $refId = null,
        ?string $description = null,
        ?int $tenantId = null
    ): array {
        $db = $this->db ?? Database::connect();
        $context = Services::context();
        $tenantId = $tenantId ?? $context->requireTenantId();

        $db->transException(true)->transStart();
        try {
            $account = (new AccountModel())->forTenant($tenantId)->find($accountId);
            if (!$account) {
                throw new \RuntimeException('Account not found.');
            }
            $before = (int) $account['balance_cents'];
            $after = $before + $amountDeltaCents;

            (new AccountModel())->forTenant($tenantId)->update($accountId, ['balance_cents' => $after]);

            $txId = (new AccountTransactionModel())->forTenant($tenantId)->insert([
                'tenant_id' => $tenantId,
                'account_id' => $accountId,
                'branch_id' => $branchId,
                'ref_type' => $refType,
                'ref_id' => $refId,
                'amount_delta_cents' => $amountDeltaCents,
                'balance_before_cents' => $before,
                'balance_after_cents' => $after,
                'description' => $description,
                'created_at' => date('Y-m-d H:i:s'),
            ]);

            $db->transComplete();

            // Event protocol (typed DTO)
            $dto = new \App\Events\AccountTransactionPosted(
                tenantId: $tenantId,
                accountId: $accountId,
                branchId: $branchId,
                amountDeltaCents: $amountDeltaCents,
                balanceBeforeCents: $before,
                balanceAfterCents: $after,
                refType: $refType,
                refId: $refId,
                description: $description
            );
            \CodeIgniter\Events\Events::trigger(\App\Events\AccountTransactionPosted::NAME, $dto);

            return ['transaction_id' => (int) $txId, 'balance_after_cents' => $after];
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }
    }
}