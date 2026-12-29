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
        $subscription = $this->activeSubscription($tenantId);
        if ($subscription === null || empty($subscription['expires_at'])) {
            return false;
        }

        return strtotime((string) $subscription['expires_at']) < time();
    }

    public function isGracePeriod(?int $tenantId = null): bool
    {
        $subscription = $this->activeSubscription($tenantId);
        if ($subscription === null || empty($subscription['expires_at'])) {
            return false;
        }

        $expiredAt = strtotime((string) $subscription['expires_at']);
        $graceEnd  = $expiredAt + (7 * 86400);

        return $expiredAt < time() && time() <= $graceEnd;
    }

    public function isReadOnly(?int $tenantId = null): bool
    {
        return $this->isExpired($tenantId) && ! $this->isGracePeriod($tenantId);
    }

    public function branchLimit(?int $tenantId = null): int
    {
        $subscription = $this->activeSubscription($tenantId);

        return (int) ($subscription['branch_limit'] ?? 1);
    }

    public function staffLimit(?int $tenantId = null): int
    {
        $subscription = $this->activeSubscription($tenantId);

        return (int) ($subscription['staff_limit'] ?? 5);
    }

    /**
     * @return list<string>
     */
    public function enabledFeatures(?int $tenantId = null): array
    {
        $subscription = $this->activeSubscription($tenantId);
        $features     = $subscription['enabled_modules'] ?? null;
        if (is_array($features) && $features !== []) {
            return array_values(array_map(static fn (mixed $feature): string => (string) $feature, $features));
        }

        return ['inventory', 'accounting', 'repair', 'pos'];
    }

    public function canAddBranch(?int $tenantId = null): bool
    {
        $tenantId = $tenantId ?? CIServices::context()->requireTenantId();
        $count    = (new BranchModel())->forTenant($tenantId)->countAllResults();

        return $count < $this->branchLimit($tenantId);
    }

    public function canAddStaff(?int $tenantId = null): bool
    {
        $tenantId = $tenantId ?? CIServices::context()->requireTenantId();
        $count    = (new UserModel())->where('tenant_id', $tenantId)->countAllResults();

        return $count < $this->staffLimit($tenantId);
    }

    /**
     * Checks a subscription feature toggle for the tenant plan.
     * The key may match an HMVC module slug and/or permission domain prefix.
     */
    public function featureEnabled(string $feature, ?int $tenantId = null): bool
    {
        return in_array($feature, $this->enabledFeatures($tenantId), true);
    }
}