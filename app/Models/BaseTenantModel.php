<?php

declare(strict_types=1);

namespace App\Models;

use App\Exceptions\TenantContextException;
use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Model;
use Config\Services;

/**
 * Base model for tenant-owned tables.
 *
 * - Adds `tenant_id` filtering to every primary-table query.
 * - Automatically injects `tenant_id` on inserts and validates caller-supplied values.
 * - Prevents changing `tenant_id` through updates.
 */
abstract class BaseTenantModel extends Model
{
    protected $useTimestamps = true;

    protected $dateFormat = 'datetime';

    protected $createdField = 'created_at';

    protected $updatedField = 'updated_at';

    protected ?int $explicitTenantId = null;

    protected function initialize(): void
    {
        $this->appendAllowedScopeFields(['tenant_id']);
    }

    /**
     * Return a scoped clone that targets a specific tenant.
     *
     * Intended for platform support and provisioning flows; normal tenant
     * operations use the active context service.
     */
    public function forTenant(int $tenantId): static
    {
        if ($tenantId <= 0) {
            throw TenantContextException::invalidTenantId(static::class, $tenantId);
        }

        $clone                  = clone $this;
        $clone->explicitTenantId = $tenantId;
        $clone->builder          = null;

        return $clone;
    }

    public function builder(?string $table = null)
    {
        $isPrimaryTable = $table === null || $table === '' || $table === $this->table;
        $builder        = parent::builder($table);

        if ($isPrimaryTable) {
            $this->applyTenantScope($builder, $this->resolveTenantId());
        }

        return $builder;
    }

    public function insert($row = null, bool $returnID = true)
    {
        $row = $this->normalizeRowForWrite($row);
        $row = $this->applyInsertScope($row);

        return parent::insert($row, $returnID);
    }

    public function insertBatch(?array $set = null, ?bool $escape = null, int $batchSize = 100, bool $testing = false)
    {
        if (is_array($set)) {
            foreach ($set as $index => $row) {
                $row       = $this->normalizeRowForWrite($row);
                $set[$index] = $this->applyInsertScope($row);
            }
        }

        return parent::insertBatch($set, $escape, $batchSize, $testing);
    }

    public function update($id = null, $row = null): bool
    {
        if (is_array($row)) {
            $row = $this->stripScopeFields($row);
        }

        return parent::update($id, $row);
    }

    public function updateBatch(?array $set = null, ?string $index = null, int $batchSize = 100, bool $returnSQL = false)
    {
        if (is_array($set)) {
            foreach ($set as $indexKey => $row) {
                if (is_array($row)) {
                    $set[$indexKey] = $this->stripScopeFields($row);
                }
            }
        }

        return parent::updateBatch($set, $index, $batchSize, $returnSQL);
    }

    public function replace(?array $row = null, bool $returnSQL = false)
    {
        throw new TenantContextException('replace() is not permitted on tenant-scoped models.');
    }

    protected function appendAllowedScopeFields(array $fields): void
    {
        if ($this->allowedFields === []) {
            return;
        }

        $this->allowedFields = array_values(array_unique(array_merge($this->allowedFields, $fields)));
    }

    protected function resolveTenantId(): int
    {
        if ($this->explicitTenantId !== null) {
            return $this->explicitTenantId;
        }

        return Services::context()->requireTenantId();
    }

    protected function applyTenantScope(BaseBuilder $builder, int $tenantId): void
    {
        $builder->where($this->table . '.tenant_id', $tenantId);
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    protected function applyInsertScope(array $row): array
    {
        $tenantId = $this->resolveTenantId();

        if (array_key_exists('tenant_id', $row) && $row['tenant_id'] !== null && $row['tenant_id'] !== '') {
            $given = (int) $row['tenant_id'];
            if ($given !== $tenantId) {
                throw TenantContextException::tenantMismatch($this->table, $tenantId, $given);
            }
        }

        $row['tenant_id'] = $tenantId;

        return $row;
    }

    /**
     * Extra columns to remove when updating to prevent scope tampering.
     *
     * @return list<string>
     */
    protected function scopeFieldsToStripOnUpdate(): array
    {
        return ['tenant_id'];
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    protected function stripScopeFields(array $row): array
    {
        foreach ($this->scopeFieldsToStripOnUpdate() as $field) {
            unset($row[$field]);
        }

        return $row;
    }

    /**
     * Normalize model rows/entities to arrays so scope fields can be enforced.
     *
     * @return array<string, mixed>
     */
    protected function normalizeRowForWrite(mixed $row): array
    {
        if ($row === null) {
            return [];
        }

        if (is_array($row)) {
            return $row;
        }

        if (is_object($row)) {
            if (method_exists($row, 'toRawArray')) {
                return (array) $row->toRawArray();
            }

            return (array) $row;
        }

        return [];
    }
}
