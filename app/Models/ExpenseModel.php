<?php

declare(strict_types=1);

namespace App\Models;

final class ExpenseModel extends BaseBranchModel
{
    protected $table            = 'expenses';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $allowedFields    = [
        'tenant_id', 'branch_id', 'account_id', 'shift_id', 'doc_no', 'category',
        'amount_cents', 'payee_name', 'note', 'created_by', 'created_at',
    ];
    protected $useTimestamps = false;
    protected array $casts = [
        'id' => 'integer', 'tenant_id' => 'integer', 'branch_id' => 'integer',
        'account_id' => 'integer', 'shift_id' => '?integer', 'amount_cents' => 'integer',
        'created_by' => '?integer',
    ];
}
