<?php
declare(strict_types=1);
namespace App\Services;
use App\Models\BranchModel;
use App\Models\TenantSubscriptionModel;
use App\Models\UserModel;
use Config\Services as CIServices;

final class SubscriptionService
{
    public function activeSubscription(?int $tenantId = null): ?array
    {
        $tenantId = $tenantId ?? CIServices::context()->requireTenantId();
        $row = (new TenantSubscriptionModel())
            ->forTenant($tenantId)
            ->where('status', 'active')
            ->orderBy('id', 'DESC')
            ->first();
        return is_array($row) ? $row : null;
    }

    public function isExpired(?int $tenantId = null): bool
    {
        $sub = $this->activeSubscription($tenantId);
        if ($sub === null || empty($sub['expires_at'])) {
            return false;
        }
        return strtotime((string) $sub['expires_at']) < time();
    }

    public function isGracePeriod(?int $tenantId = null): bool
    {
        $sub = $this->activeSubscription($tenantId);
        if ($sub === null || empty($sub['expires_at'])) {
            return false;
        }
        $expiredAt = strtotime((string) $sub['expires_at']);
        $graceEnd = $expiredAt + (7 * 86400);
        return $expiredAt < time() && time() <= $graceEnd;
    }

    public function isReadOnly(?int $tenantId = null): bool
    {
        return $this->isExpired($tenantId) && ! $this->isGracePeriod($tenantId);
    }

    public function branchLimit(?int $tenantId = null): int
    {
        $sub = $this->activeSubscription($tenantId);
        return (int) ($sub['branch_limit'] ?? 1);
    }

    public function staffLimit(?int $tenantId = null): int
    {
        $sub = $this->activeSubscription($tenantId);
        return (int) ($sub['staff_limit'] ?? 5);
    }

    public function enabledModules(?int $tenantId = null): array
    {
        $sub = $this->activeSubscription($tenantId);
        if (is_array($sub) && ! empty($sub['enabled_modules'])) {
            return (array) $sub['enabled_modules'];
        }
        return ['inventory', 'accounting', 'repair', 'pos'];
    }

    public function canAddBranch(?int $tenantId = null): bool
    {
        $tenantId = $tenantId ?? CIServices::context()->requireTenantId();
        $count = (new BranchModel())->forTenant($tenantId)->countAllResults();
        return $count < $this->branchLimit($tenantId);
    }

    public function canAddStaff(?int $tenantId = null): bool
    {
        $tenantId = $tenantId ?? CIServices::context()->requireTenantId();
        $count = (new UserModel())->where('tenant_id', $tenantId)->countAllResults();
        return $count < $this->staffLimit($tenantId);
    }

    public function moduleEnabled(string $module, ?int $tenantId = null): bool
    {
        return in_array($module, $this->enabledModules($tenantId), true);
    }
}