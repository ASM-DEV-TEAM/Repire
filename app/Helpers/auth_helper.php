<?php

declare(strict_types=1);

use App\Exceptions\AuthorizationException;
use App\Services\AuthorizationService;
use App\Services\ContextService;
use Config\Services;

if (! function_exists('auth_user')) {
    /**
     * @return array<string, mixed>|object|null
     */
    function auth_user(): array|object|null
    {
        return Services::context()->user();
    }
}

if (! function_exists('auth_user_id')) {
    function auth_user_id(): ?int
    {
        return Services::context()->userId();
    }
}

if (! function_exists('tenant_id')) {
    function tenant_id(): ?int
    {
        return Services::context()->tenantId();
    }
}

if (! function_exists('branch_id')) {
    function branch_id(): ?int
    {
        return Services::context()->branchId();
    }
}

if (! function_exists('auth_value')) {
    function auth_value(array|object|null $user, string $key, mixed $default = null): mixed
    {
        if (is_array($user)) {
            return $user[$key] ?? $default;
        }

        if (is_object($user) && property_exists($user, $key)) {
            return $user->{$key};
        }

        return $default;
    }
}

if (! function_exists('in_role')) {
    /**
     * @param string|list<string> $roles
     */
    function in_role(string|array $roles): bool
    {
        $user = auth_user();
        if ($user === null) {
            return false;
        }

        $role = (string) auth_value($user, 'group_role', '');
        if ($role === '') {
            return false;
        }

        $roles = is_array($roles) ? $roles : [$roles];

        foreach ($roles as $candidate) {
            if ($role === trim((string) $candidate)) {
                return true;
            }
        }

        return false;
    }
}

if (! function_exists('can')) {
    function can(string $expression, ?int $branchId = null): bool
    {
        /** @var AuthorizationService $authz */
        $authz = service('authz');

        return $authz->can($expression, $branchId);
    }
}

if (! function_exists('cannot')) {
    function cannot(string $expression, ?int $branchId = null): bool
    {
        return ! can($expression, $branchId);
    }
}

if (! function_exists('can_any')) {
    /**
     * @param list<string>|string $expressions
     */
    function can_any(array|string $expressions, ?int $branchId = null): bool
    {
        /** @var AuthorizationService $authz */
        $authz = service('authz');

        return $authz->canAny($expressions, $branchId);
    }
}

if (! function_exists('can_all')) {
    /**
     * @param list<string>|string $expressions
     */
    function can_all(array|string $expressions, ?int $branchId = null): bool
    {
        /** @var AuthorizationService $authz */
        $authz = service('authz');

        return $authz->canAll($expressions, $branchId);
    }
}

if (! function_exists('authorize')) {
    function authorize(string $expression, ?int $branchId = null): void
    {
        /** @var AuthorizationService $authz */
        $authz = service('authz');

        $authz->authorize($expression, $branchId);
    }
}
if (! function_exists('is_authenticated')) { function is_authenticated(): bool { return auth_user() !== null; } }
if (! function_exists('is_platform_scope')) { function is_platform_scope(): bool { return \Config\Services::context()->isPlatformScope(); } }
if (! function_exists('group_role')) { function group_role(): string { return (string) auth_value(auth_user(), 'group_role', ''); } }
if (! function_exists('is_super_admin')) { function is_super_admin(): bool { return tenant_id() === null && group_role() === 'super_admin' && (bool) auth_value(auth_user(), 'is_root', false); } }
if (! function_exists('is_root')) { function is_root(): bool { return is_super_admin(); } }
if (! function_exists('is_platform_admin')) { function is_platform_admin(): bool { return tenant_id() === null && group_role() === 'admin' && ! (bool) auth_value(auth_user(), 'is_root', false); } }
if (! function_exists('is_tenant_owner')) { function is_tenant_owner(): bool { return tenant_id() !== null && group_role() === 'owner'; } }
if (! function_exists('permitted_branch_ids')) { function permitted_branch_ids(): array { return \Config\Services::context()->permittedBranchIds(); } }
if (! function_exists('has_branch')) { function has_branch(): bool { return \Config\Services::context()->hasBranch(); } }
if (! function_exists('has_tenant')) { function has_tenant(): bool { return \Config\Services::context()->hasTenant(); } }
if (! function_exists('current_user_email')) { function current_user_email(): ?string { $email = auth_value(auth_user(), 'email'); if (! is_string($email) || trim($email) === '') return null; return strtolower(trim($email)); } }

if (! function_exists('mark_known_device')) {
    function mark_known_device(): void
    {
        setcookie('repire_last_auth', '1', [
            'expires'  => time() + 31536000,
            'path'     => '/',
            'secure'   => service('request')->isSecure(),
            'httponly' => false,
            'samesite' => 'Lax',
        ]);
    }
}

if (! function_exists('clear_known_device')) {
    function clear_known_device(): void
    {
        setcookie('repire_last_auth', '', [
            'expires'  => time() - 3600,
            'path'     => '/',
            'secure'   => service('request')->isSecure(),
            'httponly' => false,
            'samesite' => 'Lax',
        ]);
    }
}
