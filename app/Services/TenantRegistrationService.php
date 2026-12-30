<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\DomainException;
use App\Models\AccountModel;
use App\Models\BranchModel;
use App\Models\EmployeeModel;
use App\Models\PersonModel;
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
     *     account: array<string, mixed>,
     *     person: array<string, mixed>,
     *     employee: array<string, mixed>
     * }
     */
    public function register(array $input): array
    {
        $shopName  = trim((string) ($input['shop_name'] ?? $input['name'] ?? ''));
        $firstName = trim((string) ($input['first_name'] ?? ''));
        $lastName  = trim((string) ($input['last_name'] ?? ''));
        $ownerName = trim((string) ($input['owner_name'] ?? $input['full_name'] ?? ''));

        if ($firstName === '' && $ownerName !== '') {
            [$firstName, $lastName] = $this->splitName($ownerName);
        }

        $email     = AuthService::normalizeEmail((string) ($input['email'] ?? ''));
        $password  = (string) ($input['password'] ?? '');
        $confirm   = array_key_exists('password_confirm', $input)
            ? (string) $input['password_confirm']
            : $password;
        $currency  = strtoupper(trim((string) ($input['currency_code'] ?? 'THB')));
        $taxRate   = (int) ($input['tax_rate_bps'] ?? 700);
        $slugInput = trim((string) ($input['slug'] ?? ''));

        if ($firstName === '') {
            [$firstName, $lastName] = $this->defaultOwnerName($email);
        }

        if (strlen($shopName) < 2 || strlen($shopName) > 150) {
            throw new DomainException('Shop name must be between 2 and 150 characters.');
        }

        if ($firstName === '' || strlen($firstName) > 100 || strlen($lastName) > 100) {
            throw new DomainException('Owner name is invalid.');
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

        $requireApproval = (bool) config('Registration')->requireTenantApproval;
        $tenantStatus    = $requireApproval ? 'pending' : 'active';

        $db = $this->db ?? Database::connect();
        $db->transException(true)->transStart();

        try {
            $tenantId = (new TenantModel())->insert([
                'name'            => $shopName,
                'slug'            => $slug,
                'status'          => $tenantStatus,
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

            $personId = (new PersonModel())->forTenant($tenantId)->insert([
                'first_name' => $firstName,
                'last_name'  => $lastName,
                'phone'      => null,
                'email'      => $email,
            ]);

            if (! is_int($personId) || $personId <= 0) {
                throw new DomainException('Unable to create owner profile.');
            }

            $userId = (new UserModel())->insert([
                'tenant_id'            => $tenantId,
                'person_id'            => $personId,
                'email'                => $email,
                'password_hash'        => password_hash($password, PASSWORD_DEFAULT),
                'full_name'            => trim($firstName . ' ' . $lastName),
                'phone'                => null,
                'group_role'           => 'owner',
                'is_root'              => 0,
                'must_change_password' => 0,
                'status'               => 'active',
                'permissions_version'  => 1,
            ]);

            if (! is_int($userId) || $userId <= 0) {
                throw new DomainException('Unable to create owner account.');
            }

            $employeeId = (new EmployeeModel())->forTenant($tenantId)->insert([
                'person_id'  => $personId,
                'user_id'    => $userId,
                'group_role' => 'owner',
                'status'     => 'active',
            ]);

            if (! is_int($employeeId) || $employeeId <= 0) {
                throw new DomainException('Unable to create owner employee record.');
            }

            if ($tenantStatus === 'active') {
                (new \App\Services\SubscriptionService($db))->startTrial($tenantId);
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
        $account  = (new AccountModel())->forTenant($tenantId)->find($accountId);
        $user     = (new UserModel())->find($userId);
        $person   = (new PersonModel())->forTenant($tenantId)->find($personId);
        $employee = (new EmployeeModel())->forTenant($tenantId)->find($employeeId);

        return [
            'tenant'   => is_array($tenant) ? $tenant : [],
            'branch'   => is_array($branch) ? $branch : [],
            'user'     => is_array($user) ? $user : [],
            'account'  => is_array($account) ? $account : [],
            'person'   => is_array($person) ? $person : [],
            'employee' => is_array($employee) ? $employee : [],
        ];
    }

    /**
     * @return array{0:string,1:string}
     */
    private function defaultOwnerName(string $email): array
    {
        $local = trim((string) strstr($email, '@', true));
        if ($local === '') {
            $local = $email;
        }

        $local = preg_replace('/[._\-]+/', ' ', $local) ?? $local;
        $local = trim(preg_replace('/\s+/', ' ', $local) ?? $local);
        $local = $local !== '' ? $local : 'Owner';

        if (mb_strlen($local) > 100) {
            $local = trim(mb_substr($local, 0, 100));
        }

        return [$local !== '' ? $local : 'Owner', ''];
    }

    /**
     * @return array{0:string,1:string}
     */
    private function splitName(string $name): array
    {
        $parts = preg_split('/\s+/', trim($name), 2) ?: [];
        $first = trim((string) ($parts[0] ?? ''));
        $last  = trim((string) ($parts[1] ?? ''));

        return [$first, $last];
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
