<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\DomainException;
use App\Models\BranchModel;
use App\Models\EmployeeInviteModel;

use App\Models\UserModel;
use CodeIgniter\I18n\Time;
use Config\Auth;
use Config\Database;
use Config\Services;
use Throwable;

final class EmployeeOnboardingService
{
    public function __construct(private readonly ?\CodeIgniter\Database\BaseConnection $db = null)
    {
    }

    /**
     * @return array{invite: array<string,mixed>, token: string, url: string, expires_at: string}
     */
    public function createInvite(int $tenantId, int $invitedByUserId, array $input): array
    {
        $this->assertTenant($tenantId);
        $this->assertUser($invitedByUserId);

        $auth = config(Auth::class);
        $role = $auth->normalizeGroupRole((string) ($input['group_role'] ?? ''));
        if (! in_array($role, $auth->employeeRoles(), true)) {
            throw new DomainException('Invalid staff role for invitation.');
        }

        $emailInput = trim((string) ($input['email'] ?? ''));
        $email = $emailInput === '' ? null : AuthService::normalizeEmail($emailInput);

        if ($email !== null && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new DomainException('A valid email address is required.');
        }

        if ($email !== null) {
            $users = new UserModel();
            if ($users->findByEmail($email) !== null) {
                throw new DomainException('That email address is already registered.');
            }
        }

        $assignments = $this->normalizeAssignments($tenantId, $input['branch_assignments'] ?? []);

        $token = bin2hex(random_bytes(32));
        $hash  = hash('sha256', $token);
        $ttl   = (int) config(Auth::class)->inviteTtlHours;
        $expiresAt = Time::now()->addHours($ttl > 0 ? $ttl : 72)->toDateTimeString();

        $db = $this->db ?? Database::connect();
        $db->transException(true)->transStart();

        try {
            $inviteId = (new EmployeeInviteModel())->forTenant($tenantId)->insert([
                'tenant_id'              => $tenantId,
                'invited_by_user_id'     => $invitedByUserId,
                'email'                  => $email,
                'group_role'             => $role,
                'branch_assignments_json'=> $assignments,
                'token_hash'             => $hash,
                'expires_at'             => $expiresAt,
            ]);

            if (! is_int($inviteId) || $inviteId <= 0) {
                throw new DomainException('Unable to create staff invitation.');
            }

            $db->transComplete();
        } catch (Throwable $e) {
            $db->transRollback();

            if ($e instanceof DomainException) {
                throw $e;
            }

            throw new DomainException('Unable to create staff invitation.');
        }

        $invite = (new EmployeeInviteModel())->forTenant($tenantId)->find($inviteId);

        return [
            'invite'      => is_array($invite) ? $invite : [],
            'token'       => $token,
            'url'         => site_url('invite/' . $token),
            'expires_at'  => $expiresAt,
        ];
    }

    /**
     * @return array{invite: array<string,mixed>, tenant: array<string,mixed>, role_label: string, branch_assignments: list<array<string,mixed>>}
     */
    public function findPendingInvite(string $token): ?array
    {
        $token = trim($token);
        if (strlen($token) < 32) {
            return null;
        }

        $hash = hash('sha256', $token);
        $row = Database::connect()
            ->table('employee_invites')
            ->where('token_hash', $hash)
            ->get()
            ->getRowArray();

        if (! is_array($row)) {
            return null;
        }

        if ($row['revoked_at'] !== null || $row['accepted_at'] !== null) {
            return null;
        }

        if (strtotime((string) $row['expires_at']) <= Time::now()->getTimestamp()) {
            return null;
        }

        $tenant = (new \App\Models\TenantModel())->find((int) $row['tenant_id']);
        if (! is_array($tenant)) {
            return null;
        }

        $assignments = $this->decodeAssignments($row['branch_assignments_json'] ?? null);

        $auth = config(Auth::class);
        $role = $auth->normalizeGroupRole((string) ($row['group_role'] ?? ''));
        $label = (string) ($auth->groupRoles[$role]['label'] ?? $role);

        return [
            'invite'             => $row,
            'tenant'             => $tenant,
            'role_label'         => $label,
            'branch_assignments' => $assignments,
        ];
    }

    /**
     * @return array{user: array<string,mixed>, branch_assignments: list<array<string,mixed>>}
     */
    public function acceptInvite(string $token, string $email, string $password): array
    {
        $pending = $this->findPendingInvite($token);
        if ($pending === null) {
            throw new DomainException('This invitation is invalid or has expired.');
        }

        $invite = $pending['invite'];
        $tenantId = (int) $invite['tenant_id'];
        $lockedEmail = $invite['email'] !== null && $invite['email'] !== ''
            ? AuthService::normalizeEmail((string) $invite['email'])
            : null;

        $email = AuthService::normalizeEmail($email);
        if ($lockedEmail !== null) {
            if ($email === '') {
                $email = $lockedEmail;
            } elseif ($email !== $lockedEmail) {
                throw new DomainException('This invitation is locked to a different email address.');
            }
        } else {
            if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new DomainException('A valid email address is required.');
            }
        }

        if (strlen($password) < 8) {
            throw new DomainException('Password must be at least 8 characters.');
        }

        $users = new UserModel();
        if ($users->findByEmail($email) !== null) {
            throw new DomainException('That email address is already registered.');
        }

        $assignments = $pending['branch_assignments'];
        if ($assignments === []) {
            throw new DomainException('This invitation is missing branch assignments.');
        }

        $db = $this->db ?? Database::connect();
        $db->transException(true)->transStart();

        try {
            $groupRole = config(Auth::class)->normalizeGroupRole((string) $invite['group_role']);

            $userId = (new UserModel())->insert([
                'tenant_id'           => $tenantId,
                'email'               => $email,
                'password_hash'       => password_hash($password, PASSWORD_DEFAULT),
                'full_name'           => $this->localPart($email),
                'phone'               => null,
                'group_role'          => $groupRole,
                'is_root'             => 0,
                'is_tenant_owner'     => 0,
                'must_change_password'=> 0,
                'status'              => 'active',
                'permissions_version' => 1,
            ]);

            if (! is_int($userId) || $userId <= 0) {
                throw new DomainException('Unable to create staff account.');
            }

            $employeeId = (new \App\Models\EmployeeModel())->forTenant($tenantId)->insert([
                'tenant_id'            => $tenantId,
                'user_id'              => $userId,
                'group_role'           => $groupRole,
                'status'               => 'active',
                'must_change_password' => 0,
            ]);
            if (! is_int($employeeId) || $employeeId <= 0) {
                throw new DomainException('Unable to create employee record.');
            }

            foreach ($assignments as $assignment) {
                $branchId = (int) ($assignment['branch_id'] ?? 0);
                if ($branchId <= 0) {
                    continue;
                }

                $deltas = $this->sanitizeDeltas(
                    config(Auth::class)->tenantPermissions(),
                    $assignment['permission_deltas'] ?? ($assignment['deltas'] ?? [])
                );

                (new \App\Models\EmployeeBranchModel())
                    ->forTenant($tenantId)
                    ->forBranch($branchId)
                    ->insert([
                        'employee_id'       => $employeeId,
                        'permission_deltas' => $deltas === [] ? null : $deltas,
                    ]);
            }

            (new EmployeeInviteModel())->forTenant($tenantId)->update((int) $invite['id'], [
                'accepted_user_id' => $userId,
                'accepted_at'      => Time::now()->toDateTimeString(),
            ]);

            $db->transComplete();
        } catch (Throwable $e) {
            $db->transRollback();

            if ($e instanceof DomainException) {
                throw $e;
            }

            throw new DomainException('Unable to accept invitation.');
        }

        $user = (new UserModel())->find($userId);

        return [
            'user'             => is_array($user) ? $user : [],
            'branch_assignments'=> $assignments,
        ];
    }

    /**
     * @return array{user: array<string,mixed>}
     */
    public function createStaff(int $tenantId, int $actorUserId, array $input): array
    {
        $this->assertTenant($tenantId);
        $this->assertUser($actorUserId);

        $email = AuthService::normalizeEmail((string) ($input['email'] ?? ''));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new DomainException('A valid email address is required.');
        }

        $password = (string) ($input['password'] ?? '');
        if (strlen($password) < 8) {
            throw new DomainException('Password must be at least 8 characters.');
        }

        $fullName = trim((string) ($input['full_name'] ?? ''));
        if ($fullName === '') {
            $fullName = $this->localPart($email);
        } elseif (strlen($fullName) > 150) {
            throw new DomainException('Name must be 150 characters or fewer.');
        }

        $auth = config(Auth::class);
        $role = $auth->normalizeGroupRole((string) ($input['group_role'] ?? ''));
        if (! in_array($role, $auth->employeeRoles(), true)) {
            throw new DomainException('Invalid staff role.');
        }

        $mustChange = ! empty($input['must_change_password']);

        $users = new UserModel();
        if ($users->findByEmail($email) !== null) {
            throw new DomainException('That email address is already registered.');
        }

        $assignments = $this->normalizeAssignments($tenantId, $input['branch_assignments'] ?? []);

        $db = $this->db ?? Database::connect();
        $db->transException(true)->transStart();

        try {
            $userId = (new UserModel())->insert([
                'tenant_id'           => $tenantId,
                'email'               => $email,
                'password_hash'       => password_hash($password, PASSWORD_DEFAULT),
                'full_name'           => $fullName,
                'phone'               => null,
                'group_role'          => $role,
                'is_root'             => 0,
                'is_tenant_owner'     => 0,
                'must_change_password'=> $mustChange ? 1 : 0,
                'status'              => 'active',
                'permissions_version' => 1,
            ]);

            if (! is_int($userId) || $userId <= 0) {
                throw new DomainException('Unable to create staff member.');
            }

            // Phase 3.7.2 dual-write: also create employee row.
            $employeeId = (new \App\Models\EmployeeModel())->forTenant($tenantId)->insert([
                'tenant_id'            => $tenantId,
                'user_id'              => $userId,
                'group_role'           => $role,
                'status'               => 'active',
                'must_change_password' => $mustChange ? 1 : 0,
            ]);
            if (! is_int($employeeId) || $employeeId <= 0) {
                throw new DomainException('Unable to create employee record.');
            }

            foreach ($assignments as $assignment) {
                $branchId = (int) ($assignment['branch_id'] ?? 0);
                if ($branchId <= 0) {
                    continue;
                }

                $deltas = $this->sanitizeDeltas(
                    config(Auth::class)->tenantPermissions(),
                    $assignment['permission_deltas'] ?? ($assignment['deltas'] ?? [])
                );

                (new \App\Models\EmployeeBranchModel())
                    ->forTenant($tenantId)
                    ->forBranch($branchId)
                    ->insert([
                        'employee_id'       => $employeeId,
                        'permission_deltas' => $deltas === [] ? null : $deltas,
                    ]);
            }

            $db->transComplete();
        } catch (Throwable $e) {
            $db->transRollback();

            if ($e instanceof DomainException) {
                throw $e;
            }

            throw new DomainException('Unable to create staff member.');
        }

        $user = (new UserModel())->find($userId);

        return ['user' => is_array($user) ? $user : []];
    }

    /**
     * @return list<array<string,mixed>>
     */
    public function listStaff(int $tenantId): array
    {
        $this->assertTenant($tenantId);

        $rows = Database::connect()
            ->table('employees')
            ->select('employees.*, users.email, users.full_name, users.phone, users.status as user_status')
            ->join('users', 'users.id = employees.user_id', 'left')
            ->where('employees.tenant_id', $tenantId)
            ->orderBy('employees.created_at', 'DESC')
            ->get()
            ->getResultArray();

        return is_array($rows) ? $rows : [];
    }

    /**
     * @return list<array<string,mixed>>
     */
    public function listInvites(int $tenantId): array
    {
        $this->assertTenant($tenantId);

        $rows = Database::connect()
            ->table('employee_invites')
            ->where('tenant_id', $tenantId)
            ->orderBy('created_at', 'DESC')
            ->get()
            ->getResultArray();

        foreach ($rows as $index => $row) {
            $rows[$index]['branch_assignments_json'] = $this->decodeAssignments(
                $row['branch_assignments_json'] ?? null
            );
        }

        return $rows;
    }

    /**
     * @return list<array{branch_id: int, permission_deltas: list<string>}>
     */
    public function normalizeAssignments(int $tenantId, mixed $raw): array
    {
        if (! is_array($raw) || $raw === []) {
            throw new DomainException('At least one branch assignment is required.');
        }

        $normalized = [];
        $seen = [];

        foreach ($raw as $key => $value) {
            if (is_int($key) && is_array($value) && isset($value['branch_id'])) {
                $branchId = (int) $value['branch_id'];
                $deltas = $value['permission_deltas'] ?? ($value['deltas'] ?? []);
            } elseif (is_array($value) && isset($value['branch_id'])) {
                $branchId = (int) $value['branch_id'];
                $deltas = $value['permission_deltas'] ?? ($value['deltas'] ?? []);
            } else {
                // Support associative maps: branch_id => deltas (array or string).
                if (is_numeric($key)) {
                    $branchId = (int) $key;
                    $deltas = $value;
                } else {
                    continue;
                }
            }

            if ($branchId <= 0 || isset($seen[$branchId])) {
                continue;
            }

            $branch = (new BranchModel())->forTenant($tenantId)->where('id', $branchId)->where('is_active', 1)->first();
            if (! is_array($branch)) {
                throw new DomainException('One or more selected branches are invalid.');
            }

            $seen[$branchId] = true;
            $normalized[] = [
                'branch_id'         => $branchId,
                'permission_deltas' => $this->sanitizeDeltas(
                    config(Auth::class)->tenantPermissions(),
                    $deltas
                ),
            ];
        }

        if ($normalized === []) {
            throw new DomainException('At least one valid branch assignment is required.');
        }

        return $normalized;
    }

    /**
     * @param list<string> $catalog
     * @return list<string>
     */
    public function sanitizeDeltas(array $catalog, mixed $raw): array
    {
        $items = is_array($raw) ? $raw : preg_split('/[\s,]+/', trim((string) $raw), -1, PREG_SPLIT_NO_EMPTY);
        if (! is_array($items)) {
            $items = [];
        }

        $result  = [];
        $invalid = [];

        foreach ($items as $item) {
            if (! is_string($item)) {
                continue;
            }

            $item = trim($item);
            if ($item === '') {
                continue;
            }

            $sign = $item[0];
            if ($sign !== '+' && $sign !== '-') {
                $invalid[] = $item;
                continue;
            }

            $token = strtolower(substr($item, 1));
            if (preg_match('/^[a-z0-9_.*]+$/', $token) !== 1) {
                $invalid[] = $item;
                continue;
            }

            // Allow module shorthand (e.g. "-settings") by expanding to "settings.*".
            if (! str_contains($token, '.') && ! str_contains($token, '*')) {
                $expanded = $token . '.*';
                foreach ($catalog as $ability) {
                    if (PermissionMatcher::matches($expanded, $ability)) {
                        $token = $expanded;
                        break;
                    }
                }
            }

            $valid = false;
            foreach ($catalog as $ability) {
                if (PermissionMatcher::matches($token, $ability)) {
                    $valid = true;
                    break;
                }
            }

            if (! $valid) {
                $invalid[] = $item;
                continue;
            }

            $signed = $sign . $token;
            if (! in_array($signed, $result, true)) {
                $result[] = $signed;
            }
        }

        if ($invalid !== []) {
            throw new DomainException('Invalid permission deltas: ' . implode(', ', array_values(array_unique($invalid))) . '. Use full codes or module shorthand with ".*" (e.g. -settings.*).');
        }

        return array_values($result);
    }

    /**
     * @return list<array<string,mixed>>
     */
    private function decodeAssignments(mixed $raw): array
    {
        if (is_array($raw)) {
            return array_values($raw);
        }

        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                return array_values($decoded);
            }
        }

        return [];
    }

    private function localPart(string $email): string
    {
        $local = strstr($email, '@', true);
        $local = $local === false ? $email : $local;
        $local = trim(str_replace(['.', '_', '-', '+'], ' ', $local));

        return $local !== '' ? ucwords($local) : 'Staff Member';
    }

    private function assertTenant(int $tenantId): void
    {
        if ($tenantId <= 0) {
            throw new DomainException('Tenant context is required.');
        }
    }

    private function assertUser(int $userId): void
    {
        if ($userId <= 0) {
            throw new DomainException('Actor context is required.');
        }
    }

    /**
     * @param list<mixed> $branchIds
     * @param array<mixed, mixed> $deltaInputs
     * @return list<array{branch_id: int, permission_deltas: list<string>}>
     */
    public function parseBranchAssignments(array $branchIds, array $deltaInputs): array
    {
        $raw = [];
        foreach ($branchIds as $branchId) {
            $bid = (int) $branchId;
            if ($bid <= 0) {
                continue;
            }

            $deltas = $deltaInputs[$bid] ?? $deltaInputs[(string) $bid] ?? '';
            $raw[] = [
                'branch_id'         => $bid,
                'permission_deltas' => is_array($deltas)
                    ? $deltas
                    : preg_split('/[\s,]+/', trim((string) $deltas), -1, PREG_SPLIT_NO_EMPTY),
            ];
        }

        return $raw;
    }
}
