<?php

declare(strict_types=1);

namespace App\Services;

use Config\Auth;
use Config\Database;

/**
 * Compiles a user's base group role plus active-branch (+,-) permission deltas
 * into a flat effective permission map keyed by concrete catalog leaf slugs.
 *
 * Minus (-) always overrides Plus (+) and the base role.
 */
final class PermissionCompiler
{
    private Auth $config;

    public function __construct(?Auth $config = null)
    {
        $this->config = $config ?? config(Auth::class);
    }

    /**
     * @param array<string, mixed>|object $user
     *
     * @return array<string, true>
     */
    public function compileForBranch(array|object $user, ?int $branchId = null): array
    {
        $tenantId = $this->field($user, 'tenant_id');
        $isPlatform = $tenantId === null || $tenantId === '';
        $tenantIdInt = $isPlatform ? null : (int) $tenantId;
        $isRoot = (bool) $this->field($user, 'is_root', false);
        $role = (string) $this->field($user, 'group_role', '');

        $roleDefinition = $this->config->groupRoles[$role] ?? null;
        if (! is_array($roleDefinition)) {
            return [];
        }

        $catalog = $isPlatform
            ? $this->config->platformPermissions()
            : $this->config->tenantPermissions();

        $basePatterns = $roleDefinition['permissions'] ?? [];
        $plusPatterns = [];
        $minusPatterns = [];

        $isOwner = ! $isPlatform && (
            $role === 'owner' || (bool) $this->field($user, 'is_tenant_owner', false)
        );

        if (! $isPlatform && ! $isOwner && $branchId !== null && $tenantIdInt !== null) {
            [$plusPatterns, $minusPatterns] = $this->deltasForBranch(
                $tenantIdInt,
                (int) $this->field($user, 'id', 0),
                $branchId
            );
        }

        $granted = $this->expand($basePatterns, $catalog);
        $granted = $this->expand($plusPatterns, $catalog) + $granted;
        $denied  = $this->expand($minusPatterns, $catalog);

        $effective = array_diff_key($granted, $denied);

        if (! $isRoot) {
            foreach (array_keys($effective) as $ability) {
                if (str_starts_with((string) $ability, 'platform.admin.')) {
                    unset($effective[$ability]);
                }
            }
        }

        // Tenant users must never hold platform permissions.
        if (! $isPlatform) {
            foreach (array_keys($effective) as $ability) {
                if (str_starts_with((string) $ability, 'platform.')) {
                    unset($effective[$ability]);
                }
            }
        }

        $result = [];
        foreach (array_keys($effective) as $ability) {
            $result[(string) $ability] = true;
        }
        ksort($result);

        return $result;
    }

    /**
     * @param array<string, mixed>|object $user
     *
     * @return array<string, true>
     */
    public function compile(array|object $user, ?int $branchId = null): array
    {
        return $this->compileForBranch($user, $branchId);
    }

    /**
     * @return array{0: list<string>, 1: list<string>} [plus, minus]
     */
    public function deltasForBranch(int $tenantId, int $userId, int $branchId): array
    {
        if ($tenantId <= 0 || $userId <= 0 || $branchId <= 0) {
            return [[], []];
        }

        // Phase 3.7.4: prefer employee_branches (via employee lookup by user_id).
        $employeeRow = Database::connect()
            ->table('employees')
            ->select('id')
            ->where('tenant_id', $tenantId)
            ->where('user_id', $userId)
            ->get()
            ->getRowArray();

        if (is_array($employeeRow) && isset($employeeRow['id'])) {
            $row = Database::connect()
                ->table('employee_branches')
                ->select('permission_deltas')
                ->where('tenant_id', $tenantId)
                ->where('employee_id', (int) $employeeRow['id'])
                ->where('branch_id', $branchId)
                ->get()
                ->getRowArray();
        } else {
            $row = Database::connect()
                ->table('user_branches')
                ->select('permission_deltas')
                ->where('tenant_id', $tenantId)
                ->where('user_id', $userId)
                ->where('branch_id', $branchId)
                ->get()
                ->getRowArray();
        }

        if ($row === null || ! isset($row['permission_deltas']) || $row['permission_deltas'] === null) {
            return [[], []];
        }

        $raw = $row['permission_deltas'];
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $deltas  = is_array($decoded) ? $decoded : [];
        } elseif (is_array($raw)) {
            $deltas = $raw;
        } else {
            $deltas = [];
        }

        $plus  = [];
        $minus = [];

        foreach ($deltas as $delta) {
            if (! is_string($delta)) {
                continue;
            }

            $delta = trim($delta);
            if (strlen($delta) < 2) {
                continue;
            }

            $sign = $delta[0];
            $token = strtolower(substr($delta, 1));
            if (preg_match('/^[a-z0-9_.*]+$/', $token) !== 1) {
                continue;
            }

            if ($sign === '+') {
                $plus[] = $token;
            } elseif ($sign === '-') {
                $minus[] = $token;
            }
        }

        return [$plus, $minus];
    }

    /**
     * @param list<string> $patterns
     * @param list<string> $catalog
     *
     * @return array<string, true>
     */
    private function expand(array $patterns, array $catalog): array
    {
        $expanded = [];

        foreach ($patterns as $pattern) {
            if (! is_string($pattern) || $pattern === '') {
                continue;
            }

            foreach ($catalog as $ability) {
                if (PermissionMatcher::matches($pattern, $ability)) {
                    $expanded[$ability] = true;
                }
            }
        }

        return $expanded;
    }

    private function field(array|object $user, string $key, mixed $default = null): mixed
    {
        if (is_array($user)) {
            return $user[$key] ?? $default;
        }

        if (property_exists($user, $key)) {
            return $user->{$key};
        }

        return $default;
    }
}
