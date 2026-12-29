<?php
declare(strict_types=1);
namespace App\Events;
final readonly class PosSaleReturned
{
    public const NAME = 'pos.sale.returned';
    public function __construct(
        public int $tenantId,
        public int $branchId,
        public int $saleId,
        public ?int $parentSaleId,
        public array $items,
        public int $cashierUserId,
    ) {}
}