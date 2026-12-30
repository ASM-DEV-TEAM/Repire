<?php

declare(strict_types=1);

namespace App\Models;

final class PaymentModel extends BaseBranchModel
{
    protected $table            = 'payments';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $allowedFields    = [
        'tenant_id', 'branch_id', 'payment_no', 'ref_type', 'ref_id', 'party_type', 'party_id',
        'status', 'total_cents', 'received_by', 'paid_at', 'shift_id', 'note',
        'reversal_of_payment_id', 'created_at',
    ];
    protected $useTimestamps = false;
    protected array $casts = [
        'id' => 'integer', 'tenant_id' => 'integer', 'branch_id' => 'integer',
        'ref_id' => '?integer', 'party_id' => '?integer', 'total_cents' => 'integer',
        'received_by' => '?integer', 'shift_id' => '?integer', 'reversal_of_payment_id' => '?integer',
    ];
}
