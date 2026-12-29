<?php

declare(strict_types=1);

if (! function_exists('can_menu')) {
    /**
     * Render a sidebar menu item only when the permission passes.
     *
     * @param string|null $permission  Permission expression (null/'' = always visible). Supports '|' (OR) and '&' (AND).
     * @param string      $html       The full AdminLTE 4 markup for the menu item.
     */
    function can_menu(?string $permission, string $html): string
    {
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
     * Render a sidebar section header only when the permission passes.
     */
    function can_header(?string $permission, string $label): string
    {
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