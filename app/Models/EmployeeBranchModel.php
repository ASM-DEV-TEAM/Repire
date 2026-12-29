<?php
declare(strict_types=1);

namespace App\Models;

final class EmployeeBranchModel extends BaseBranchModel
{
    protected $table            = 'employee_branches';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $allowedFields    = [
        'tenant_id',
        'employee_id',
        'branch_id',
        'permission_deltas',
    ];

    protected array $casts = [
        'id'                => 'integer',
        'tenant_id'         => 'integer',
        'employee_id'       => 'integer',
        'branch_id'         => 'integer',
        'permission_deltas' => '?json-array',
    ];
}