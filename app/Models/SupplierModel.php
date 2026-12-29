<?php

declare(strict_types=1);

namespace App\Models;

final class SupplierModel extends BaseTenantModel
{
    protected $table            = 'suppliers';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $allowedFields    = [
        'tenant_id',
        'company_name',
        'contact_name',
        'phone',
        'email',
        'tax_id',
        'address',
        'is_active',
    ];

    protected array $casts = [
        'id'        => 'integer',
        'tenant_id' => 'integer',
        'is_active' => 'boolean',
    ];
}
