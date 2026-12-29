<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Matches wildcard permission patterns against concrete permission abilities.
 *
 * Supported shapes:
 *  - `*`
 *  - `module.*`            (trailing segment wildcard)
 *  - `module.action.*`     (trailing segment wildcard)
 *  - `*.view`              (leading wildcard)
 *  - `module.*.view`       (middle segment wildcard)
 */
final class PermissionMatcher
{
    public static function matches(string $pattern, string $ability): bool
    {
        $pattern = strtolower(trim($pattern));
        $ability = strtolower(trim($ability));

        if ($pattern === '' || $ability === '') {
            return false;
        }

        if ($pattern === '*' || $pattern === $ability) {
            return true;
        }

        if (! str_contains($pattern, '*')) {
            return false;
        }

        $segments = explode('.', $pattern);
        $count    = count($segments);
        $parts    = [];

        foreach ($segments as $index => $segment) {
            if ($segment === '*') {
                if ($count === 1) {
                    return true;
                }

                if ($index === 0 || $index === $count - 1) {
                    $parts[] = '(.+)';
                } else {
                    $parts[] = '([^.]+)';
                }

                continue;
            }

            $parts[] = preg_quote($segment, '#');
        }

        $regex = '#^' . implode('\.', $parts) . '$#';

        return preg_match($regex, $ability) === 1;
    }

    /**
     * @param list<string> $patterns
     */
    public static function matchesAny(array $patterns, string $ability): bool
    {
        foreach ($patterns as $pattern) {
            if (self::matches($pattern, $ability)) {
                return true;
            }
        }

        return false;
    }
}
