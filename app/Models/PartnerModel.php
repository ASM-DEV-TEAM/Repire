<?php

declare(strict_types=1);

namespace App\Models;

final class PartnerModel extends BaseTenantModel
{
    protected $table            = 'partners';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $allowedFields    = [
        'tenant_id',
        'person_id',
        'type',
        'code',
        'company_name',
        'is_walk_in',
        'is_active',
    ];
    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';

    protected array $casts = [
        'id'         => 'integer',
        'tenant_id'  => 'integer',
        'person_id'  => 'integer',
        'is_walk_in' => 'boolean',
        'is_active'  => 'boolean',
    ];

    /** @return list<array<string,mixed>> */
    public function customers(?int $tenantId = null): array
    {
        return $this->scopeRole('customer', $tenantId)->findAll();
    }

    /** @return list<array<string,mixed>> */
    public function suppliers(?int $tenantId = null): array
    {
        return $this->scopeRole('supplier', $tenantId)->findAll();
    }

    public function scopeRole(string $role, ?int $tenantId = null): static
    {
        $model = $tenantId === null ? $this : $this->forTenant($tenantId);

        return $model->groupStart()
            ->where('type', $role)
            ->orWhere('type', 'both')
            ->groupEnd();
    }
}
