<?php

declare(strict_types=1);

namespace App\Models;

final class EmployeeInviteModel extends BaseTenantModel
{
    protected $table            = 'employee_invites';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $allowedFields    = [
        'tenant_id',
        'invited_by_user_id',
        'email',
        'group_role',
        'branch_assignments_json',
        'token_hash',
        'expires_at',
        'accepted_user_id',
        'accepted_at',
        'revoked_at',
    ];

    // employee_invites only has created_at.
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = '';

    protected array $casts = [
        'id'                      => 'integer',
        'tenant_id'               => 'integer',
        'invited_by_user_id'      => 'integer',
        'branch_assignments_json' => '?json-array',
        'accepted_user_id'        => '?integer',
    ];
}
