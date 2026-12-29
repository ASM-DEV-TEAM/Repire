<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\TenantContextException;

/**
 * Holds the active request/user context for tenant and branch isolation.
 *
 * Kept deliberately small and framework-agnostic so models, filters, services
 * and CLI commands can share one source of truth.
 */
final class ContextService
{
    /** @var array<string, mixed>|object|null */
    private array|object|null $user = null;

    private ?int $tenantId = null;

    private ?int $branchId = null;

    private bool $platformScope = false;

    /** @var list<int> */
    private array $permittedBranchIds = [];

    /** @var array<string, array<string, true>> */
    private array $permissionCache = [];

    /**
     * @param array<string, mixed>|object|null $user
     */
    public function setUser(array|object|null $user): self
    {
        $this->user = $user;
        $this->permissionCache = [];

        return $this;
    }

    /**
     * @return array<string, mixed>|object|null
     */
    public function user(): array|object|null
    {
        return $this->user;
    }

    public function userId(): ?int
    {
        if (is_array($this->user)) {
            $id = $this->user['id'] ?? null;
        } elseif (is_object($this->user)) {
            $id = $this->user->id ?? null;
        } else {
            $id = null;
        }

        return $id !== null && is_numeric($id) ? (int) $id : null;
    }

    public function requireUserId(): int
    {
        $id = $this->userId();
        if ($id === null || $id <= 0) {
            throw \App\Exceptions\TenantContextException::missingTenantContext('user');
        }

        return $id;
    }

    public function setTenantId(?int $tenantId): self
    {
        $this->tenantId = $tenantId !== null && $tenantId > 0 ? $tenantId : null;
        $this->permissionCache = [];

        return $this;
    }

    public function tenantId(): ?int
    {
        return $this->tenantId;
    }

    public function hasTenant(): bool
    {
        return $this->tenantId !== null;
    }

    public function requireTenantId(): int
    {
        if ($this->tenantId === null) {
            throw TenantContextException::missingTenantContext('active context');
        }

        return $this->tenantId;
    }

    public function setBranchId(?int $branchId): self
    {
        $this->branchId = $branchId !== null && $branchId > 0 ? $branchId : null;
        $this->permissionCache = [];

        return $this;
    }

    public function branchId(): ?int
    {
        return $this->branchId;
    }

    public function hasBranch(): bool
    {
        return $this->branchId !== null;
    }

    public function requireBranchId(): int
    {
        if ($this->branchId === null) {
            throw TenantContextException::missingBranchContext('active context');
        }

        return $this->branchId;
    }

    public function setPlatformScope(bool $isPlatformScope): self
    {
        $this->platformScope = $isPlatformScope;
        $this->permissionCache = [];

        return $this;
    }

    public function isPlatformScope(): bool
    {
        return $this->platformScope;
    }

    /**
     * @param list<int|string> $branchIds
     */
    public function setPermittedBranchIds(array $branchIds): self
    {
        $normalized = [];

        foreach ($branchIds as $branchId) {
            if (is_numeric($branchId) && (int) $branchId > 0) {
                $normalized[(int) $branchId] = true;
            }
        }

        $this->permittedBranchIds = array_keys($normalized);

        return $this;
    }

    /**
     * @return list<int>
     */
    public function permittedBranchIds(): array
    {
        return $this->permittedBranchIds;
    }

    public function addPermittedBranchId(int $branchId): self
    {
        if ($branchId > 0 && ! in_array($branchId, $this->permittedBranchIds, true)) {
            $this->permittedBranchIds[] = $branchId;
            sort($this->permittedBranchIds, SORT_NUMERIC);
        }

        return $this;
    }

    public function clearPermittedBranchIds(): self
    {
        $this->permittedBranchIds = [];

        return $this;
    }

    /**
     * @param array<string, mixed>|object|null $user
     * @param list<int|string>                 $permittedBranchIds
     */
    public function setContext(
        array|object|null $user = null,
        ?int $tenantId = null,
        ?int $branchId = null,
        bool $isPlatformScope = false,
        array $permittedBranchIds = []
    ): self {
        $this->user = $user;
        $this->tenantId = $tenantId !== null && $tenantId > 0 ? $tenantId : null;
        $this->branchId = $branchId !== null && $branchId > 0 ? $branchId : null;
        $this->platformScope = $isPlatformScope;
        $this->setPermittedBranchIds($permittedBranchIds);
        $this->permissionCache = [];

        return $this;
    }

    /**
     * @return array<string, true>|null
     */
    public function getCachedPermissions(string $cacheKey): ?array
    {
        return $this->permissionCache[$cacheKey] ?? null;
    }

    /**
     * @param array<string, true> $permissions
     */
    public function cachePermissions(string $cacheKey, array $permissions): self
    {
        $this->permissionCache[$cacheKey] = $permissions;

        return $this;
    }

    public function clearPermissionCache(): self
    {
        $this->permissionCache = [];

        return $this;
    }

    public function clear(): self
    {
        $this->user = null;
        $this->tenantId = null;
        $this->branchId = null;
        $this->platformScope = false;
        $this->permittedBranchIds = [];
        $this->permissionCache = [];

        return $this;
    }
}
