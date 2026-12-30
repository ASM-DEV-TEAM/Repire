<?php

declare(strict_types=1);

namespace App\Models;

final class SubscriptionPaymentModel extends BaseTenantModel
{
    protected $table = 'subscription_payments';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $protectFields = true;
    protected $allowedFields = [
        'tenant_id', 'order_id', 'amount_cents', 'status', 'method',
        'reference', 'note', 'proof_path', 'confirmed_by', 'confirmed_at',
    ];

    protected array $casts = [
        'id' => 'integer',
        'tenant_id' => 'integer',
        'order_id' => 'integer',
        'amount_cents' => 'integer',
        'confirmed_by' => '?integer',
    ];
}
