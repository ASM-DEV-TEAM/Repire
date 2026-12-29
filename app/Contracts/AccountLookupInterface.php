<?php
declare(strict_types=1);
namespace App\Contracts;
interface AccountLookupInterface
{
    public function listActivePaymentAccounts(int $tenantId, int $branchId): array;
    public function getOpenShiftForUser(int $tenantId, int $branchId, int $userId): ?array;
}