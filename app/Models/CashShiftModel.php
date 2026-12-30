<?php

declare(strict_types=1);

namespace App\Models;

final class CashShiftModel extends BaseBranchModel
{
    protected $table            = 'cash_shifts';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $allowedFields    = [
        'tenant_id', 'branch_id', 'account_id', 'opened_by', 'closed_by',
        'opened_at', 'closed_at', 'opening_float_cents', 'expected_closing_cents',
        'counted_closing_cents', 'variance_cents', 'status', 'note',
    ];
    protected array $casts = [
        'id' => 'integer', 'tenant_id' => 'integer', 'branch_id' => 'integer',
        'account_id' => 'integer', 'opened_by' => 'integer', 'closed_by' => '?integer',
        'opening_float_cents' => 'integer', 'expected_closing_cents' => '?integer',
        'counted_closing_cents' => '?integer', 'variance_cents' => '?integer',
    ];
}
