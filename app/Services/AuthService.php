<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\BranchModel;
use App\Models\TenantModel;
use App\Models\UserModel;
use Config\Auth;
use Config\Database;
use Config\Services;
use CodeIgniter\I18n\Time;

/**
 * Email-only authentication, session hydration and active-branch management.
 */
final class AuthService
{
    public function __construct(private readonly ?UserModel $users = null)
    {
    }

    public static function normalizeEmail(string $email): string
    {
        return strtolower(trim($email));
    }

    /**
     * @return array{success: bool, user: array<string, mixed>|null, message: string, retry_after: int}
     */
    public function attempt(string $email, string $password, string $ipAddress = ''): array
    {
        $config = config(Auth::class);
        $email  = self::normalizeEmail($email);
        $key    = $this->throttleKey($email, $ipAddress);
        $throttler = service('throttler');

        if (! $throttler->check($key, $config->loginMaxAttempts, $config->loginLockoutSeconds)) {
            $retry = max(1, (int) $throttler->getTokenTime());

            return [
                'success'     => false,
                'user'        => null,
                'message'     => sprintf('Too many login attempts. Please try again in %d seconds.', $retry),
                'retry_after' => $retry,
            ];
        }

        $user = $this->userModel()->findByEmail($email);
        if ($user === null || ! password_verify($password, (string) $user['password_hash'])) {
            return [
                'success'     => false,
                'user'        => null,
                'message'     => 'Invalid email or password.',
                'retry_after' => 0,
            ];
        }

        if (($user['status'] ?? '') !== 'active') {
            return [
                'success'     => false,
                'user'        => null,
                'message'     => 'Your account is not active. Please contact an administrator.',
                'retry_after' => 0,
            ];
        }

        if ($user['tenant_id'] !== null && $user['tenant_id'] !== '') {
            $tenant = (new TenantModel())->find((int) $user['tenant_id']);
            $tenantStatus = is_array($tenant) ? (string) ($tenant['status'] ?? '') : '';

            if (! is_array($tenant) || $tenantStatus !== 'active') {
                $message = $tenantStatus === 'pending'
                    ? 'Your organization is pending admin approval. Please try again after it is approved.'
                    : 'Your organization is currently suspended. Please contact support.';

                return [
                    'success'     => false,
                    'user'        => null,
                    'message'     => $message,
                    'retry_after' => 0,
                ];
            }
        }

        $throttler->remove($key);

        $now = Time::now()->toDateTimeString();
        $this->userModel()->update((int) $user['id'], ['last_login_at' => $now]);
        $user['last_login_at'] = $now;

        return [
            'success'     => true,
            'user'        => $user,
            'message'     => 'Signed in successfully.',
            'retry_after' => 0,
        ];
    }

    public function findUserById(int $userId): ?array
    {
        if ($userId <= 0) {
            return null;
        }

        $user = $this->userModel()->find($userId);

        return is_array($user) ? $user : null;
    }

    public function findUserByEmail(string $email): ?array
    {
        return $this->userModel()->findByEmail(self::normalizeEmail($email));
    }

    public function loginUser(array $user, ?int $branchId = null): void
    {
        $userId = (int) ($user['id'] ?? 0);
        if ($userId <= 0) {
            return;
        }

        session()->set(config(Auth::class)->sessionUserKey, $userId);
        $this->hydrateContext($user, $branchId);
    }

    /**
     * Complete a successful login: rotate session, hydrate context, and mark device.
     */
    public function completeLogin(array $user, ?int $branchId = null): void
    {
        session()->regenerate(true);
        $this->loginUser($user, $branchId);
        helper('auth');
        mark_known_device();
    }

    public function hydrateContext(array $user, ?int $requestedBranchId = null): void
    {
        $context  = Services::context();
        $config   = config(Auth::class);
        $tenantId = isset($user['tenant_id']) && $user['tenant_id'] !== null ? (int) $user['tenant_id'] : null;

        if ($tenantId === null) {
            $context->setContext($user, null, null, true, []);
            session()->remove($config->sessionBranchKey);

            return;
        }

        $branches = $this->resolvePermittedBranches($tenantId, $user);
        $branchIds = array_map(static fn (array $branch): int => (int) $branch['id'], $branches);

        $sessionBranch = session()->get($config->sessionBranchKey);
        $activeBranchId = null;

        foreach ([$requestedBranchId, is_numeric($sessionBranch) ? (int) $sessionBranch : null] as $candidate) {
            if ($candidate !== null && in_array($candidate, $branchIds, true)) {
                $activeBranchId = $candidate;
                break;
            }
        }

        if ($activeBranchId === null) {
            foreach ($branches as $branch) {
                if (! empty($branch['is_main'])) {
                    $activeBranchId = (int) $branch['id'];
                    break;
                }
            }
        }

        if ($activeBranchId === null && $branchIds !== []) {
            $activeBranchId = $branchIds[0];
        }

        $context->setContext($user, $tenantId, $activeBranchId, false, $branchIds);

        if ($activeBranchId !== null) {
            session()->set($config->sessionBranchKey, $activeBranchId);
        } else {
            session()->remove($config->sessionBranchKey);
        }
    }

    public function logout(): void
    {
        $config = config(Auth::class);
        session()->remove([$config->sessionUserKey, $config->sessionBranchKey]);
        Services::context()->clear();
        session()->regenerate(true);
        helper('auth');
        clear_known_device();
    }

    public function switchBranch(int $branchId): bool
    {
        $context = Services::context();
        if ($branchId <= 0 || $context->isPlatformScope() || $context->tenantId() === null) {
            return false;
        }

        if (! in_array($branchId, $context->permittedBranchIds(), true)) {
            return false;
        }

        $branch = Database::connect()
            ->table('branches')
            ->where('tenant_id', $context->tenantId())
            ->where('id', $branchId)
            ->where('is_active', 1)
            ->get()
            ->getRowArray();

        if ($branch === null) {
            return false;
        }

        $config = config(Auth::class);
        session()->set($config->sessionBranchKey, $branchId);
        $context->setBranchId($branchId);

        return true;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function permittedBranchRows(): array
    {
        $context  = Services::context();
        $tenantId = $context->tenantId();
        $ids      = $context->permittedBranchIds();

        if ($tenantId === null || $context->isPlatformScope() || $ids === []) {
            return [];
        }

        $rows = (new BranchModel())
            ->forTenant($tenantId)
            ->whereIn('id', $ids)
            ->where('is_active', 1)
            ->orderBy('is_main', 'DESC')
            ->orderBy('name', 'ASC')
            ->findAll();

        return is_array($rows) ? $rows : [];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function activeBranchRow(): ?array
    {
        $activeId = Services::context()->branchId();
        if ($activeId === null) {
            return null;
        }

        foreach ($this->permittedBranchRows() as $branch) {
            if ((int) $branch['id'] === $activeId) {
                return $branch;
            }
        }

        return null;
    }

    public function tenantName(): string
    {
        $tenantId = Services::context()->tenantId();
        if ($tenantId === null) {
            return 'Platform';
        }

        $tenant = (new TenantModel())->find($tenantId);

        return is_array($tenant) && isset($tenant['name']) ? (string) $tenant['name'] : 'Repire';
    }

    /**
     * @param array<string, mixed> $user
     *
     * @return list<array<string, mixed>>
     */
    private function resolvePermittedBranches(int $tenantId, array $user): array
    {
        $role          = (string) ($user['group_role'] ?? '');
        $isTenantOwner = $role === 'owner';

        if ($isTenantOwner) {
            $rows = (new BranchModel())
                ->forTenant($tenantId)
                ->where('is_active', 1)
                ->orderBy('is_main', 'DESC')
                ->orderBy('name', 'ASC')
                ->findAll();

            return is_array($rows) ? $rows : [];
        }

        $userId = (int) ($user['id'] ?? 0);
        if ($userId <= 0) {
            return [];
        }

        $empRow = Database::connect()
            ->table('employees')
            ->select('id')
            ->where('tenant_id', $tenantId)
            ->where('user_id', $userId)
            ->get()
            ->getRowArray();

        if (! is_array($empRow) || ! isset($empRow['id'])) {
            return [];
        }

        $rows = Database::connect()
            ->table('branches')
            ->select('branches.*')
            ->join('employee_branches', 'employee_branches.branch_id = branches.id')
            ->where('employee_branches.tenant_id', $tenantId)
            ->where('employee_branches.employee_id', (int) $empRow['id'])
            ->where('branches.tenant_id', $tenantId)
            ->where('branches.is_active', 1)
            ->orderBy('branches.is_main', 'DESC')
            ->orderBy('branches.name', 'ASC')
            ->get()
            ->getResultArray();

        return is_array($rows) ? $rows : [];
    }

    private function throttleKey(string $email, string $ipAddress): string
    {
        return 'login_' . substr(hash('sha256', $email . '|' . trim($ipAddress)), 0, 32);
    }

    private function userModel(): UserModel
    {
        return $this->users ?? new UserModel();
    }
}
