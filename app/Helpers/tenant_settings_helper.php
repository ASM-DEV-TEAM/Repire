<?php

declare(strict_types=1);

if (! function_exists('tenant_settings_context')) {
    function tenant_settings_context(?int $tenantId = null): string
    {
        $tenantId ??= function_exists('tenant_id') ? tenant_id() : null;
        if ($tenantId === null) {
            throw new RuntimeException('Tenant context is required for tenant settings.');
        }

        return 'tenant:' . $tenantId;
    }
}

if (! function_exists('tenant_setting')) {
    function tenant_setting(string $key, mixed $default = null, ?int $tenantId = null): mixed
    {
        try {
            $context = tenant_settings_context($tenantId);
        } catch (Throwable) {
            return $default;
        }

        $value = service('settings')->get($key, $context);

        return $value ?? $default;
    }
}

if (! function_exists('tenant_setting_set')) {
    function tenant_setting_set(string $key, mixed $value, ?int $tenantId = null): void
    {
        service('settings')->set($key, $value, tenant_settings_context($tenantId));
    }
}

if (! function_exists('cash_shift_enabled')) {
    function cash_shift_enabled(?int $tenantId = null): bool
    {
        return (bool) tenant_setting('Accounting.cashShiftEnabled', false, $tenantId);
    }
}
