<?php
declare(strict_types=1);
namespace App\Events;
final readonly class RepairPartRequisitioned
{
    public const NAME = 'repair.part.requisitioned';
    public function __construct(
        public int $tenantId,
        public int $branchId,
        public int $ticketId,
        public int $itemId,
        public int $quantity,
        public int $unitCostCents,
        public int $actorUserId,
    ) {}
}