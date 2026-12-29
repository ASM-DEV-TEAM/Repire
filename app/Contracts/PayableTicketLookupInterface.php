<?php
declare(strict_types=1);
namespace App\Contracts;
interface PayableTicketLookupInterface
{
    public function findPayableTicket(int $tenantId, int $branchId, string $ticketNoOrId): ?array;
}