<?php
declare(strict_types=1);
namespace App\Models;
use CodeIgniter\Model;

final class TenantSubscriptionModel extends BaseTenantModel
{
    protected $table = 'tenant_subscriptions';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $protectFields = true;
    protected $allowedFields = [
        'tenant_id', 'plan_code', 'status', 'starts_at', 'expires_at',
        'branch_limit', 'staff_limit', 'enabled_modules',
    ];
    protected $useTimestamps = true;
    protected $dateFormat = 'datetime';
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';
    protected array $casts = [
        'id' => 'integer',
        'tenant_id' => 'integer',
        'branch_limit' => 'integer',
        'staff_limit' => 'integer',
        'enabled_modules' => '?json-array',
    ];
}