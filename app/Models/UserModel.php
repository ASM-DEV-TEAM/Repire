<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

/**
 * Global identity table (`users`).
 *
 * Platform users have tenant_id = NULL, so this model intentionally performs
 * unscoped auth lookups by globally unique email. Tenant-scoped queries MUST
 * always bind tenant_id explicitly (see AuthService / onboarding services).
 */
final class UserModel extends Model
{
    protected $table            = 'users';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'tenant_id',
        'email',
        'password_hash',
        'full_name',
        'phone',
        'group_role',
        'is_root',
        'is_tenant_owner',
        'must_change_password',
        'status',
        'permissions_version',
        'last_login_at',
    ];
    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected array $casts = [
        'id'                   => 'integer',
        'tenant_id'            => '?integer',
        'is_root'              => 'boolean',
        'is_tenant_owner'      => 'boolean',
        'must_change_password' => 'boolean',
        'permissions_version'  => 'integer',
    ];

    public function findByEmail(string $email): ?array
    {
        return $this->where('email', strtolower(trim($email)))->first();
    }
}
