<?php

declare(strict_types=1);

namespace App\Models;

final class PaymentLineModel extends BaseTenantModel
{
    protected $table            = 'payment_lines';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $allowedFields    = [
        'tenant_id', 'payment_id', 'method', 'account_id', 'amount_cents', 'reference_no', 'created_at',
    ];
    protected $useTimestamps = false;
    protected array $casts = [
        'id' => 'integer', 'tenant_id' => 'integer', 'payment_id' => 'integer',
        'account_id' => '?integer', 'amount_cents' => 'integer',
    ];
}
