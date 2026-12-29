<?php
declare(strict_types=1);
namespace App\Services;
use App\Contracts\CatalogLookupInterface;
final class NullCatalogLookup implements CatalogLookupInterface
{
    public function searchItemsForBranch(int $tenantId, int $branchId, string $query, ?string $type = null): array { return []; }
    public function getItemWithBranchStock(int $tenantId, int $branchId, int $itemId): ?array { return null; }
    public function expandKitComponents(int $tenantId, int $kitItemId): array { return []; }
}