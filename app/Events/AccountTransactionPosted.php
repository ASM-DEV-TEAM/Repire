<?php

declare(strict_types=1);

namespace App\Events;

final readonly class AccountTransactionPosted
{
    public const NAME = 'account.transaction.posted';

    public function __construct(
        public int $tenantId,
        public int $accountId,
        public ?int $branchId,
        public int $amountDeltaCents,
        public int $balanceBeforeCents,
        public int $balanceAfterCents,
        public ?string $refType,
        public ?int $refId,
        public ?string $description,
        public ?int $shiftId = null,
        public ?string $transType = null,
        public ?string $paymentMethod = null,
        public ?int $actorUserId = null,
    ) {
    }
}