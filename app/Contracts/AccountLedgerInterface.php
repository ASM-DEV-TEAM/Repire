<?php

declare(strict_types=1);

namespace App\Contracts;

interface AccountLedgerInterface
{
    /**
     * Append one immutable ledger entry and update account balance atomically.
     *
     * @return array{transaction_id:int,balance_after_cents:int}
     */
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
    ): array;
}
