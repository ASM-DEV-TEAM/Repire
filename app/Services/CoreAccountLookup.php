<?php
declare(strict_types=1);
namespace App\Services;
use App\Contracts\AccountLookupInterface;
use App\Models\AccountModel;
class CoreAccountLookup implements AccountLookupInterface
{
    public function listActivePaymentAccounts(int $tenantId, int $branchId): array
    {
        $model = (new AccountModel())->forTenant($tenantId);
        // branch-scoped OR tenant-shared (branch_id null)
        $model->groupStart()->where('branch_id', $branchId)->orWhere('branch_id', null)->groupEnd();
        $model->where('is_active', 1);
        return $model->findAll();
    }
    public function getOpenShiftForUser(int $tenantId, int $branchId, int $userId): ?array
    {
        // cash_shifts table owned by Accounting module (Phase 6); return null until then
        return null;
    }
}