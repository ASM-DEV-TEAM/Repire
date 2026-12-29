<?php

declare(strict_types=1);

namespace App\Models;

use App\Exceptions\TenantContextException;
use CodeIgniter\Database\BaseBuilder;
use Config\Services;

/**
 * Base model for branch-operational tables.
 *
 * Enforces both tenant and branch isolation. Use `forPermittedBranches()` on a
 * clone when building owner/multi-branch reports.
 */
abstract class BaseBranchModel extends BaseTenantModel
{
    protected ?int $explicitBranchId = null;

    /** @var list<int>|null */
    protected ?array $explicitBranchIds = null;

    protected bool $allBranches = false;

    protected function initialize(): void
    {
        $this->appendAllowedScopeFields(['tenant_id', 'branch_id']);
    }

    public function forBranch(int $branchId): static
    {
        if ($branchId <= 0) {
            throw TenantContextException::invalidBranchId(static::class, $branchId);
        }

        $clone                  = $this->cloneWithoutBuilder();
        $clone->explicitBranchId  = $branchId;
        $clone->explicitBranchIds = null;
        $clone->allBranches       = false;

        return $clone;
    }

    /**
     * Restrict a query to an explicit list of branch IDs.
     *
     * @param list<int|string> $branchIds
     */
    public function forBranches(array $branchIds): static
    {
        $clone                  = $this->cloneWithoutBuilder();
        $clone->explicitBranchId  = null;
        $clone->explicitBranchIds = $this->normalizeBranchIds($branchIds);
        $clone->allBranches       = false;

        return $clone;
    }

    /**
     * Query across the user's permitted branches (or an explicit list).
     *
     * When no list is provided, uses context permitted branch IDs, falling back
     * to all branches of the active tenant for owners/multi-branch reports.
     *
     * @param list<int|string>|null $branchIds
     */
    public function forPermittedBranches(?array $branchIds = null): static
    {
        if ($branchIds !== null) {
            return $this->forBranches($branchIds);
        }

        $clone                 = $this->cloneWithoutBuilder();
        $clone->explicitBranchId = null;

        $permitted = Services::context()->permittedBranchIds();
        if ($permitted !== []) {
            $clone->explicitBranchIds = $this->normalizeBranchIds($permitted);
            $clone->allBranches       = false;
        } else {
            $clone->explicitBranchIds = null;
            $clone->allBranches       = true;
        }

        return $clone;
    }

    public function forAllBranches(): static
    {
        $clone                    = $this->cloneWithoutBuilder();
        $clone->explicitBranchId   = null;
        $clone->explicitBranchIds  = null;
        $clone->allBranches        = true;

        return $clone;
    }

    public function forTenant(int $tenantId): static
    {
        $clone                   = parent::forTenant($tenantId);
        $clone->explicitBranchId   = $this->explicitBranchId;
        $clone->explicitBranchIds  = $this->explicitBranchIds;
        $clone->allBranches        = $this->allBranches;

        return $clone;
    }

    public function builder(?string $table = null)
    {
        $isPrimaryTable = $table === null || $table === '' || $table === $this->table;
        $builder        = parent::builder($table);

        if ($isPrimaryTable) {
            $this->applyBranchScope($builder);
        }

        return $builder;
    }

    protected function applyTenantScope(BaseBuilder $builder, int $tenantId): void
    {
        $builder->where($this->table . '.tenant_id', $tenantId);
    }

    protected function applyBranchScope(BaseBuilder $builder): void
    {
        $branchIds = $this->resolveQueryBranchIds();

        if ($branchIds === null) {
            return;
        }

        if ($branchIds === []) {
            $builder->where($this->table . '.branch_id', -1);

            return;
        }

        if (count($branchIds) === 1) {
            $builder->where($this->table . '.branch_id', $branchIds[0]);

            return;
        }

        $builder->whereIn($this->table . '.branch_id', $branchIds);
    }

    /**
     * @return list<int>|null `null` means all branches in the tenant.
     */
    protected function resolveQueryBranchIds(): ?array
    {
        if ($this->allBranches) {
            return null;
        }

        if ($this->explicitBranchIds !== null) {
            return $this->explicitBranchIds;
        }

        if ($this->explicitBranchId !== null) {
            return [$this->explicitBranchId];
        }

        return [Services::context()->requireBranchId()];
    }

    protected function resolveWriteBranchId(): int
    {
        if ($this->explicitBranchId !== null) {
            return $this->explicitBranchId;
        }

        if ($this->explicitBranchIds !== null) {
            if (count($this->explicitBranchIds) === 1) {
                return $this->explicitBranchIds[0];
            }

            throw TenantContextException::missingBranchContext(static::class);
        }

        if ($this->allBranches) {
            throw TenantContextException::missingBranchContext(static::class);
        }

        return Services::context()->requireBranchId();
    }

    protected function applyInsertScope(array $row): array
    {
        $row       = parent::applyInsertScope($row);
        $branchId  = $this->resolveWriteBranchId();

        if (array_key_exists('branch_id', $row) && $row['branch_id'] !== null && $row['branch_id'] !== '') {
            $given = (int) $row['branch_id'];
            if ($given !== $branchId) {
                throw TenantContextException::branchMismatch($this->table, $branchId, $given);
            }
        }

        $row['branch_id'] = $branchId;

        return $row;
    }

    protected function scopeFieldsToStripOnUpdate(): array
    {
        return ['tenant_id', 'branch_id'];
    }

    /**
     * @param list<int|string> $branchIds
     *
     * @return list<int>
     */
    protected function normalizeBranchIds(array $branchIds): array
    {
        $normalized = [];

        foreach ($branchIds as $branchId) {
            if (is_numeric($branchId) && (int) $branchId > 0) {
                $normalized[(int) $branchId] = true;
            }
        }

        $ids = array_keys($normalized);
        sort($ids, SORT_NUMERIC);

        return $ids;
    }

    protected function cloneWithoutBuilder(): static
    {
        $clone          = clone $this;
        $clone->builder = null;

        return $clone;
    }
}
