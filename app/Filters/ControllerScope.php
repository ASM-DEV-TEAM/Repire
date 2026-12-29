<?php

declare(strict_types=1);

namespace App\Filters;

use Config\Services;

/**
 * Classifies the routed controller by folder/namespace convention so global filters
 * self-activate without cluttering `Config/Routes.php` with per-route filter arrays.
 *
 * Terminology:
 * - Business HMVC module = app/Modules/<Name> (route/controller namespace).
 * - Permission domain/prefix = first segment of permission code (can()).
 * - Subscription feature toggle = SubscriptionService::featureEnabled() key.
 * These may share names but are different concepts.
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

    /** @deprecated Use isTenantBusinessModule() */
    public static function isTenantModule(): bool
    {
        return self::isTenantBusinessModule();
    }

    public static function isTenantBusinessModule(): bool
    {
        return self::businessModuleSlug() !== null;
    }

    public static function isTenant(): bool
    {
        return self::isTenantCore() || self::isTenantBusinessModule();
    }

    /**
     * @deprecated Use businessModuleSlug()
     */
    public static function moduleSlug(): ?string
    {
        return self::businessModuleSlug();
    }

    /**
     * Returns the lowercased business HMVC module slug (e.g. `inventory`, `repair`, `pos`)
     * when the controller is a non-Guest module controller (`Modules\<Name>\Controllers\*`).
     */
    public static function businessModuleSlug(): ?string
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
