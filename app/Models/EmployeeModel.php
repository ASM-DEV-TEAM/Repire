<?php

declare(strict_types=1);

namespace App\Models;

final class EmployeeModel extends BaseTenantModel
{
    protected $table            = 'employees';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $allowedFields    = [
        'tenant_id',
        'person_id',
        'user_id',
        'group_role',
        'status',
    ];

    protected array $casts = [
        'id'        => 'integer',
        'tenant_id' => 'integer',
        'person_id' => 'integer',
        'user_id'   => '?integer',
    ];
}
