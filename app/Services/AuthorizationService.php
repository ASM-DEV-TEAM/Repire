<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\AuthorizationException;
use Config\Services;

/**
 * Runtime RBAC evaluator with wide-case expression support and per-context caching.
 */
final class AuthorizationService
{
    private PermissionCompiler $compiler;

    public function __construct(?PermissionCompiler $compiler = null)
    {
        $this->compiler = $compiler ?? new PermissionCompiler();
    }

    /**
     * @param array<string, mixed>|object|null $user
     *
     * @return array<string, true>
     */
    public function effectivePermissions(?int $branchId = null, array|object|null $user = null): array
    {
        $context = Services::context();
        $user ??= $context->user();

        if ($user === null) {
            return [];
        }

        $tenantId  = $this->field($user, 'tenant_id');
        $tenantKey = $tenantId === null || $tenantId === '' ? 'platform' : (string) (int) $tenantId;
        $branchKey = $branchId ?? $context->branchId();
        $cacheKey  = implode('|', [
            (int) $this->field($user, 'id', 0),
            $tenantKey,
            $branchKey === null ? '-' : (string) $branchKey,
            (string) $this->field($user, 'permissions_version', 1),
            (string) $this->field($user, 'group_role', ''),
            (string) $this->field($user, 'is_root', 0),
            (string) $this->field($user, 'is_tenant_owner', 0),
        ]);

        $cached = $context->getCachedPermissions($cacheKey);
        if ($cached !== null) {
            return $cached;
        }

        $compiled = $this->compiler->compileForBranch($user, $branchKey);
        $context->cachePermissions($cacheKey, $compiled);

        return $compiled;
    }

    public function can(string $expression, ?int $branchId = null): bool
    {
        $expression = trim($expression);
        if ($expression === '') {
            return false;
        }

        $map = $this->effectivePermissions($branchId);
        if ($map === []) {
            return false;
        }

        foreach (explode('|', $expression) as $orGroup) {
            $orGroup = trim($orGroup);
            if ($orGroup === '') {
                continue;
            }

            $allTrue = true;
            foreach (explode('&', $orGroup) as $token) {
                $token = trim($token);
                if ($token === '' || ! $this->matchesToken($token, $map)) {
                    $allTrue = false;
                    break;
                }
            }

            if ($allTrue) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param list<string>|string $expressions
     */
    public function canAny(array|string $expressions, ?int $branchId = null): bool
    {
        if (is_string($expressions)) {
            return $this->can($expressions, $branchId);
        }

        foreach ($expressions as $expression) {
            if ($this->can((string) $expression, $branchId)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param list<string>|string $expressions
     */
    public function canAll(array|string $expressions, ?int $branchId = null): bool
    {
        if (is_string($expressions)) {
            return $this->can($expressions, $branchId);
        }

        if ($expressions === []) {
            return false;
        }

        foreach ($expressions as $expression) {
            if (! $this->can((string) $expression, $branchId)) {
                return false;
            }
        }

        return true;
    }

    public function authorize(string $expression, ?int $branchId = null): void
    {
        if (! $this->can($expression, $branchId)) {
            throw AuthorizationException::forPermission($expression);
        }
    }

    /**
     * @param array<string, true> $map
     */
    private function matchesToken(string $token, array $map): bool
    {
        if (! str_contains($token, '*')) {
            return isset($map[$token]);
        }

        foreach (array_keys($map) as $granted) {
            if (PermissionMatcher::matches($token, (string) $granted)) {
                return true;
            }
        }

        return false;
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
