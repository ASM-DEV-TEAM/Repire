<?php

declare(strict_types=1);

namespace App\Models;

final class PartyBalanceModel extends BaseTenantModel
{
    protected $table            = 'party_balances';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $allowedFields    = [
        'tenant_id', 'party_type', 'party_id', 'credit_balance_cents', 'deposit_balance_cents', 'updated_at',
    ];
    protected $useTimestamps = false;
    protected array $casts = [
        'id' => 'integer', 'tenant_id' => 'integer', 'party_id' => 'integer',
        'credit_balance_cents' => 'integer', 'deposit_balance_cents' => 'integer',
    ];
}
