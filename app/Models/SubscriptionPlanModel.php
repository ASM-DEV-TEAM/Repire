<?php
declare(strict_types=1);
namespace App\Models;
use CodeIgniter\Model;

final class SubscriptionPlanModel extends Model
{
    protected $table = 'subscription_plans';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $protectFields = true;
    protected $allowedFields = [
        'code', 'name', 'description', 'branch_limit', 'staff_limit',
        'enabled_modules', 'price_cents', 'billing_period_days', 'is_active',
    ];
    protected $useTimestamps = true;
    protected $dateFormat = 'datetime';
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';
    protected array $casts = [
        'id' => 'integer',
        'branch_limit' => 'integer',
        'staff_limit' => 'integer',
        'price_cents' => 'integer',
        'billing_period_days' => 'integer',
        'is_active' => 'boolean',
        'enabled_modules' => '?json-array',
    ];
}