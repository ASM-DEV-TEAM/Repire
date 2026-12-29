<?php
declare(strict_types=1);
namespace App\Events;
final readonly class RepairStatusChanged
{
    public const NAME = 'repair.status.changed';
    public function __construct(
        public int $tenantId,
        public int $branchId,
        public int $ticketId,
        public ?string $fromStatus,
        public string $toStatus,
        public ?int $actorUserId,
        public bool $isPublic = true,
    ) {}
}