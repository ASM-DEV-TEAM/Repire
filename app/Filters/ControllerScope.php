<?php

declare(strict_types=1);

namespace App\Filters;

use Config\Services;

/**
 * Classifies the routed controller by folder/namespace convention so global filters
 * self-activate without cluttering `Config/Routes.php` with per-route filter arrays.
 */
final class ControllerScope
{
    public static function current(): ?string
    {
        $controller = Services::router()->controllerName();
        if (! is_string($controller) || $controller === '') {
            return null;
        }

        return ltrim($controller, '\\');
    }

    public static function isGuest(): bool
    {
        $c = self::current();
        if ($c === null) {
            return false;
        }

        return str_starts_with($c, 'App\\Controllers\\Guest\\')
            || (bool) preg_match('#^Modules\\\\[^\\\\]+\\\\Controllers\\\\Guest\\\\#', $c);
    }

    public static function isAuth(): bool
    {
        $c = self::current();

        return $c !== null && str_starts_with($c, 'App\\Controllers\\Auth\\');
    }

    public static function isUnauthenticatedAllowed(): bool
    {
        return self::isGuest() || self::isAuth();
    }

    public static function isPlatform(): bool
    {
        $c = self::current();

        return $c !== null && str_starts_with($c, 'App\\Controllers\\Platform\\');
    }

    public static function isTenantCore(): bool
    {
        $c = self::current();

        return $c !== null && str_starts_with($c, 'App\\Controllers\\Tenant\\');
    }

    public static function isTenantModule(): bool
    {
        return self::moduleSlug() !== null;
    }

    public static function isTenant(): bool
    {
        return self::isTenantCore() || self::isTenantModule();
    }

    /**
     * Returns the lowercased business module slug (`inventory`, `accounting`, `repair`, `pos`)
     * when the controller is a non-Guest module controller (`Modules\<Mod>\Controllers\*`).
     */
    public static function moduleSlug(): ?string
    {
        $c = self::current();
        if ($c === null || self::isGuest()) {
            return null;
        }

        if (preg_match('#^Modules\\\\([^\\\\]+)\\\\Controllers\\\\#', $c, $matches) === 1) {
            return strtolower($matches[1]);
        }

        return null;
    }
}
