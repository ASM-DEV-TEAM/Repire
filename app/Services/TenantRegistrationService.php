<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\DomainException;
use App\Models\AccountModel;
use App\Models\BranchModel;
use App\Models\CustomerModel;
use App\Models\TenantModel;
use App\Models\UserModel;
use CodeIgniter\Database\BaseConnection;
use Config\Database;
use Throwable;

final class TenantRegistrationService
{
    public function __construct(private readonly ?BaseConnection $db = null)
    {
    }

    /**
     * @return array{
     *     tenant: array<string, mixed>,
     *     branch: array<string, mixed>,
     *     user: array<string, mixed>,
     *     customer: array<string, mixed>,
     *     account: array<string, mixed>
     * }
     */
    public function register(array $input): array
    {
        $shopName  = trim((string) ($input['shop_name'] ?? $input['name'] ?? ''));
        $ownerName = trim((string) ($input['owner_name'] ?? $input['full_name'] ?? ''));
        $email     = AuthService::normalizeEmail((string) ($input['email'] ?? ''));
        $password  = (string) ($input['password'] ?? '');
        $confirm   = array_key_exists('password_confirm', $input)
            ? (string) $input['password_confirm']
            : $password;
        $currency  = strtoupper(trim((string) ($input['currency_code'] ?? 'THB')));
        $taxRate   = (int) ($input['tax_rate_bps'] ?? 700);
        $slugInput = trim((string) ($input['slug'] ?? ''));

        if (strlen($shopName) < 2 || strlen($shopName) > 150) {
            throw new DomainException('Shop name must be between 2 and 150 characters.');
        }

        if ($ownerName === '' || strlen($ownerName) > 150) {
            throw new DomainException('Owner name is required and must be 150 characters or fewer.');
        }

        if (! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
            throw new DomainException('A valid email address is required.');
        }

        if (strlen($password) < 8) {
            throw new DomainException('Password must be at least 8 characters.');
        }

        if ($confirm !== $password) {
            throw new DomainException('Password confirmation does not match.');
        }

        if ($currency === '' || strlen($currency) !== 3) {
            $currency = 'THB';
        }

        if ($taxRate < 0 || $taxRate > 100000) {
            throw new DomainException('Tax rate is out of range.');
        }

        $users = new UserModel();
        if ($users->findByEmail($email) !== null) {
            throw new DomainException('That email address is already registered.');
        }

        $slug = $this->resolveSlug($shopName, $slugInput);

        $db = $this->db ?? Database::connect();
        $db->transException(true)->transStart();

        try {
            $tenantId = (new TenantModel())->insert([
                'name'            => $shopName,
                'slug'            => $slug,
                'status'          => 'active',
                'currency_code'   => $currency,
                'tax_rate_bps'    => $taxRate,
                'enabled_modules' => ['inventory', 'accounting', 'repair', 'pos'],
            ]);

            if (! is_int($tenantId) || $tenantId <= 0) {
                throw new DomainException('Unable to create tenant organization.');
            }

            $branchId = (new BranchModel())->forTenant($tenantId)->insert([
                'code'    => 'HQ',
                'name'    => 'Main Branch',
                'phone'   => null,
                'address' => null,
                'is_main' => 1,
                'is_active' => 1,
            ]);

            if (! is_int($branchId) || $branchId <= 0) {
                throw new DomainException('Unable to create default branch.');
            }

            $customerId = (new CustomerModel())->forTenant($tenantId)->insert([
                'code'       => 'WALKIN',
                'full_name'  => 'Walk-in Customer',
                'phone'      => null,
                'email'      => null,
                'tax_id'     => null,
                'address'    => null,
                'notes'      => 'Default walk-in customer created during registration.',
                'is_walk_in' => 1,
            ]);

            if (! is_int($customerId) || $customerId <= 0) {
                throw new DomainException('Unable to create default customer.');
            }

            $accountId = (new AccountModel())->forTenant($tenantId)->insert([
                'branch_id'     => $branchId,
                'code'          => 'CASH',
                'name'          => 'Cash Drawer',
                'account_type'  => 'cash',
                'balance_cents' => 0,
                'is_active'     => 1,
            ]);

            if (! is_int($accountId) || $accountId <= 0) {
                throw new DomainException('Unable to create default cash drawer account.');
            }

            $userId = (new UserModel())->insert([
                'tenant_id'           => $tenantId,
                'email'               => $email,
                'password_hash'       => password_hash($password, PASSWORD_DEFAULT),
                'full_name'           => $ownerName,
                'phone'               => null,
                'group_role'          => 'owner',
                'is_root'             => 0,
                'is_tenant_owner'     => 1,
                'must_change_password'=> 0,
                'status'              => 'active',
                'permissions_version' => 1,
            ]);

            if (! is_int($userId) || $userId <= 0) {
                throw new DomainException('Unable to create owner account.');
            }

            $db->transComplete();
        } catch (Throwable $e) {
            $db->transRollback();

            if ($e instanceof DomainException) {
                throw $e;
            }

            if ($e instanceof \CodeIgniter\Database\Exceptions\DatabaseException) {
                throw new DomainException('That email or shop slug is already in use.');
            }

            throw $e;
        }

        $tenant   = (new TenantModel())->find($tenantId);
        $branch   = (new BranchModel())->forTenant($tenantId)->find($branchId);
        $customer = (new CustomerModel())->forTenant($tenantId)->find($customerId);
        $account  = (new AccountModel())->forTenant($tenantId)->find($accountId);
        $user     = (new UserModel())->find($userId);

        return [
            'tenant'   => is_array($tenant) ? $tenant : [],
            'branch'   => is_array($branch) ? $branch : [],
            'user'     => is_array($user) ? $user : [],
            'customer' => is_array($customer) ? $customer : [],
            'account'  => is_array($account) ? $account : [],
        ];
    }

    private function resolveSlug(string $shopName, string $slugInput): string
    {
        if ($slugInput !== '') {
            $slug = strtolower(trim($slugInput));
            if (preg_match('/^[a-z0-9](?:[a-z0-9-]{1,78}[a-z0-9])?$/', $slug) !== 1) {
                throw new DomainException('Shop slug must contain only lowercase letters, numbers and hyphens.');
            }

            $existing = (new TenantModel())->where('slug', $slug)->first();
            if (is_array($existing)) {
                throw new DomainException('That shop slug is already taken.');
            }

            return $slug;
        }

        $base = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $shopName) ?? '', '-'));
        if ($base === '') {
            $base = 'shop';
        }
        $base = substr($base, 0, 70);

        $slug = $base;
        $suffix = 2;
        while (true) {
            $existing = (new TenantModel())->where('slug', $slug)->first();
            if (! is_array($existing)) {
                return $slug;
            }

            $slug = $base . '-' . $suffix;
            $suffix++;

            if ($suffix > 1000) {
                throw new DomainException('Unable to allocate a unique shop slug.');
            }
        }
    }
}
