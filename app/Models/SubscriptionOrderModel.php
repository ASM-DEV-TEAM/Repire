<?php

declare(strict_types=1);

namespace App\Models;

final class SubscriptionOrderModel extends BaseTenantModel
{
    protected $table = 'subscription_orders';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $protectFields = true;
    protected $allowedFields = [
        'tenant_id', 'plan_code', 'intent', 'amount_cents', 'currency_code', 'status',
        'period_days', 'starts_at', 'ends_at', 'payment_method', 'provider_ref',
        'payment_token_hash', 'payment_token_expires_at', 'note', 'snapshot',
        'created_by', 'reviewed_by', 'reviewed_at',
    ];

    protected array $casts = [
        'id' => 'integer',
        'tenant_id' => 'integer',
        'amount_cents' => 'integer',
        'period_days' => 'integer',
        'created_by' => '?integer',
        'reviewed_by' => '?integer',
        'snapshot' => '?json-array',
    ];
}
