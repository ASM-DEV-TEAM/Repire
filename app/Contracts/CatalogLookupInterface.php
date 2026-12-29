<?php
declare(strict_types=1);
namespace App\Contracts;
interface CatalogLookupInterface
{
    public function searchItemsForBranch(int $tenantId, int $branchId, string $query, ?string $type = null): array;
    public function getItemWithBranchStock(int $tenantId, int $branchId, int $itemId): ?array;
    public function expandKitComponents(int $tenantId, int $kitItemId): array;
}