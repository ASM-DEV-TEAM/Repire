<?php

declare(strict_types=1);

namespace App\Models;

final class CustomerModel extends BaseTenantModel
{
    protected $table            = 'customers';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $allowedFields    = [
        'tenant_id',
        'person_id',
        'code',
        'is_walk_in',
    ];

    protected array $casts = [
        'id'         => 'integer',
        'tenant_id'  => 'integer',
        'person_id'  => 'integer',
        'is_walk_in' => 'boolean',
    ];
}
