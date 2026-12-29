<?php
declare(strict_types=1);
namespace App\Events;
final readonly class RepairDepositCollected
{
    public const NAME = 'repair.deposit.collected';
    public function __construct(
        public int $tenantId,
        public int $branchId,
        public int $ticketId,
        public int $accountId,
        public int $amountCents,
        public int $actorUserId,
    ) {}
}