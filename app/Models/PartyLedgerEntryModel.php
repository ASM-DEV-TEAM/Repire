<?php

declare(strict_types=1);

namespace App\Models;

/** Immutable append-only party credit/deposit ledger. */
final class PartyLedgerEntryModel extends BaseTenantModel
{
    protected $table            = 'party_ledger_entries';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $allowedFields    = [
        'tenant_id', 'branch_id', 'party_type', 'party_id', 'bucket', 'entry_type',
        'amount_delta_cents', 'balance_before_cents', 'balance_after_cents',
        'ref_type', 'ref_id', 'payment_id', 'actor_user_id', 'note', 'created_at',
    ];
    protected $useTimestamps = false;
    protected array $casts = [
        'id' => 'integer', 'tenant_id' => 'integer', 'branch_id' => '?integer',
        'party_id' => 'integer', 'amount_delta_cents' => 'integer',
        'balance_before_cents' => 'integer', 'balance_after_cents' => 'integer',
        'ref_id' => '?integer', 'payment_id' => '?integer', 'actor_user_id' => '?integer',
    ];
}
