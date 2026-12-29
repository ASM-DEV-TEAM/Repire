<?php
declare(strict_types=1);
namespace App\Services;
use App\Contracts\PayableTicketLookupInterface;
final class NullPayableTicketLookup implements PayableTicketLookupInterface
{
    public function findPayableTicket(int $tenantId, int $branchId, string $ticketNoOrId): ?array { return null; }
}