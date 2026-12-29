<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

/**
 * Root SaaS tenants table (platform-owned, not tenant-scoped).
 */
final class TenantModel extends Model
{
    protected $table            = 'tenants';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'name',
        'slug',
        'status',
        'currency_code',
        'tax_rate_bps',
        'enabled_modules',
        'settings_json',
    ];
    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected array $casts = [
        'id'             => 'integer',
        'tax_rate_bps'   => 'integer',
        'enabled_modules' => '?json-array',
        'settings_json'  => '?json-array',
    ];
}
