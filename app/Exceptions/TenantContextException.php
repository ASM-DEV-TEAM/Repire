<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * Thrown when a tenant/branch-scoped operation runs without valid scope
 * or attempts to cross tenant/branch boundaries.
 */
final class TenantContextException extends RuntimeException
{
    public static function missingTenantContext(string $subject): self
    {
        return new self(sprintf('Tenant context is required for %s.', $subject));
    }

    public static function missingBranchContext(string $subject): self
    {
        return new self(sprintf('Branch context is required for %s.', $subject));
    }

    public static function tenantMismatch(string $subject, int $expected, int $given): self
    {
        return new self(sprintf(
            'Tenant mismatch for %s: expected tenant #%d, got #%d.',
            $subject,
            $expected,
            $given
        ));
    }

    public static function branchMismatch(string $subject, int $expected, int $given): self
    {
        return new self(sprintf(
            'Branch mismatch for %s: expected branch #%d, got #%d.',
            $subject,
            $expected,
            $given
        ));
    }

    public static function invalidTenantId(string $subject, int $tenantId): self
    {
        return new self(sprintf('Invalid tenant id #%d for %s.', $tenantId, $subject));
    }

    public static function invalidBranchId(string $subject, int $branchId): self
    {
        return new self(sprintf('Invalid branch id #%d for %s.', $branchId, $subject));
    }
}
