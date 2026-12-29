<?php

declare(strict_types=1);

namespace App\Models;

final class UserBranchModel extends BaseBranchModel
{
    protected $table            = 'user_branches';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $allowedFields    = [
        'tenant_id',
        'branch_id',
        'user_id',
        'permission_deltas',
    ];

    protected array $casts = [
        'id'                => 'integer',
        'tenant_id'         => 'integer',
        'branch_id'         => 'integer',
        'user_id'           => 'integer',
        'permission_deltas' => '?json-array',
    ];
}
