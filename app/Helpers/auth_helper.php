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
