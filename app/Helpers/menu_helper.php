<?php

declare(strict_types=1);

if (! function_exists('tenant_feature_enabled')) {
    /**
     * Checks a subscription feature toggle for the current tenant.
     * Returns true outside tenant context (platform/no tenant) so platform menus are unaffected.
     */
    function tenant_feature_enabled(?string $feature): bool
    {
        if ($feature === null || $feature === '') {
            return true;
        }

        $tenantId = function_exists('tenant_id') ? tenant_id() : null;
        if ($tenantId === null) {
            return true;
        }

        return service('subscription')->featureEnabled($feature, $tenantId);
    }
}

if (! function_exists('can_menu')) {
    /**
     * Render a sidebar menu item only when permission and (optional) subscription feature toggle pass.
     *
     * @param string|null $permission  Permission expression (null/'' = always visible). Supports '|' (OR) and '&' (AND).
     * @param string      $html        The full AdminLTE 4 markup for the menu item.
     * @param string|null $feature     Subscription feature toggle key (e.g. inventory, pos, repair, accounting).
     */
    function can_menu(?string $permission, string $html, ?string $feature = null): string
    {
        if ($feature !== null && $feature !== '' && ! tenant_feature_enabled($feature)) {
            return '';
        }

        if ($permission === null || $permission === '') {
            return $html;
        }

        if (! function_exists('can') || auth_user() === null) {
            return $html;
        }

        return can($permission) ? $html : '';
    }
}

if (! function_exists('can_header')) {
    /**
     * Render a sidebar section header only when permission and (optional) subscription feature toggle pass.
     */
    function can_header(?string $permission, string $label, ?string $feature = null): string
    {
        if ($feature !== null && $feature !== '' && ! tenant_feature_enabled($feature)) {
            return '';
        }

        if ($permission === null || $permission === '') {
            return '<li class="nav-header">' . esc($label) . '</li>';
        }

        if (! function_exists('can') || auth_user() === null) {
            return '<li class="nav-header">' . esc($label) . '</li>';
        }

        return can($permission)
            ? '<li class="nav-header">' . esc($label) . '</li>'
            : '';
    }
}

if (! function_exists('menu_active')) {
    /**
     * Return 'active' when the current URI path starts with the given prefix.
     */
    function menu_active(string $prefix): string
    {
        $uriPath = trim(service('uri')->getPath(), '/');
        $target  = trim($prefix, '/');

        return $target !== '' && str_starts_with($uriPath, $target) ? 'active' : '';
    }
}

if (! function_exists('menu_open')) {
    /**
     * Return 'menu-open' when the current URI path starts with the given prefix.
     */
    function menu_open(string $prefix): string
    {
        $uriPath = trim(service('uri')->getPath(), '/');
        $target  = trim($prefix, '/');

        return $target !== '' && str_starts_with($uriPath, $target) ? 'menu-open' : '';
    }
}