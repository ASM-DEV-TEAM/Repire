<?php
declare(strict_types=1);
namespace App\Events;
final readonly class InventoryReceivingPosted
{
    public const NAME = 'inventory.receiving.posted';
    public function __construct(
        public int $tenantId,
        public int $branchId,
        public int $receivingId,
        public string $mode,
        public int $paidAmountCents,
        public ?int $accountId,
        public int $actorUserId,
    ) {}
}