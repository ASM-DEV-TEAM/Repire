<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Immutable append-only financial ledger.
 * Do not UPDATE or DELETE rows; corrections must be contra entries.
 */
final class AccountTransactionModel extends BaseTenantModel
{
    protected $table            = 'account_transactions';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'tenant_id',
        'account_id',
        'branch_id',
        'shift_id',
        'trans_type',
        'payment_method',
        'ref_type',
        'ref_id',
        'actor_user_id',
        'amount_delta_cents',
        'balance_before_cents',
        'balance_after_cents',
        'description',
        'created_at',
    ];
    protected $useTimestamps = false;
    protected $dateFormat    = 'datetime';
    protected array $casts   = [
        'id'                   => 'integer',
        'tenant_id'            => 'integer',
        'account_id'           => 'integer',
        'branch_id'            => '?integer',
        'shift_id'             => '?integer',
        'ref_id'               => '?integer',
        'actor_user_id'        => '?integer',
        'amount_delta_cents'   => 'integer',
        'balance_before_cents' => 'integer',
        'balance_after_cents'  => 'integer',
    ];
}