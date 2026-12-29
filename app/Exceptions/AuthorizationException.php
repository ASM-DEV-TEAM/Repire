<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * Thrown when an authenticated actor lacks permission for an action.
 */
final class AuthorizationException extends RuntimeException
{
    public static function forPermission(string $expression): self
    {
        return new self(sprintf('You are not authorized to perform "%s".', $expression), 403);
    }

    public static function forRole(string $roles): self
    {
        return new self(sprintf('You do not have the required role (%s).', $roles), 403);
    }

    public static function forbidden(string $message = 'Forbidden.'): self
    {
        return new self($message, 403);
    }
}
