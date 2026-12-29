<?php

declare(strict_types=1);

namespace App\Models;

final class AccountModel extends BaseTenantModel
{
    protected $table            = 'accounts';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $allowedFields    = [
        'tenant_id',
        'branch_id',
        'code',
        'name',
        'account_type',
        'balance_cents',
        'is_active',
    ];

    protected array $casts = [
        'id'            => 'integer',
        'tenant_id'     => 'integer',
        'branch_id'     => '?integer',
        'balance_cents' => 'integer',
        'is_active'     => 'boolean',
    ];
}
