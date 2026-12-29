<?php
declare(strict_types=1);
namespace App\Events;
final readonly class RepairPartReturned
{
    public const NAME = 'repair.part.returned';
    public function __construct(
        public int $tenantId,
        public int $branchId,
        public int $ticketId,
        public int $itemId,
        public int $quantity,
        public ?int $requisitionStockTxId,
        public int $actorUserId,
    ) {}
}