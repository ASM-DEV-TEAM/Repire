<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Tenant branches / stock locations.
 *
 * This is a tenant-level table (not branch-scoped itself).
 */
final class BranchModel extends BaseTenantModel
{
    protected $table            = 'branches';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $allowedFields    = [
        'tenant_id',
        'code',
        'name',
        'phone',
        'address',
        'is_main',
        'is_active',
    ];

    protected array $casts = [
        'id'        => 'integer',
        'tenant_id' => 'integer',
        'is_main'   => 'boolean',
        'is_active' => 'boolean',
    ];
}
