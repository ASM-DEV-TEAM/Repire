<?php
declare(strict_types=1);
namespace App\Events;
final readonly class PosSaleCompleted
{
    public const NAME = 'pos.sale.completed';
    public function __construct(
        public int $tenantId,
        public int $branchId,
        public int $saleId,
        public string $saleNo,
        public ?int $repairTicketId,
        public array $items,
        public array $payments,
        public int $cashierUserId,
    ) {}
}