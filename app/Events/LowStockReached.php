<?php
declare(strict_types=1);
namespace App\Events;
final readonly class LowStockReached
{
    public const NAME = 'inventory.stock.low';
    public function __construct(
        public int $tenantId,
        public int $branchId,
        public int $itemId,
        public int $qtyOnHand,
        public int $reorderLevel,
    ) {}
}