<?php

declare(strict_types=1);

use App\Exceptions\TenantContextException;
use App\Services\ContextService;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class Phase1ContextServiceTest extends CIUnitTestCase
{
    public function testContextHoldsUserTenantBranchAndPlatformFlags(): void
    {
        $context = new ContextService();
        $context->setContext(
            ['id' => 9, 'email' => 'owner@example.test'],
            12,
            34,
            false,
            [34, '35', 0, 'bad']
        );

        $this->assertSame(9, $context->userId());
        $this->assertSame(12, $context->requireTenantId());
        $this->assertSame(34, $context->requireBranchId());
        $this->assertFalse($context->isPlatformScope());
        $this->assertSame([34, 35], $context->permittedBranchIds());

        $context->setPlatformScope(true)->clear();
        $this->assertNull($context->tenantId());
        $this->assertNull($context->branchId());
        $this->assertNull($context->user());
        $this->assertFalse($context->isPlatformScope());
        $this->assertSame([], $context->permittedBranchIds());
    }

    public function testRequiringMissingContextThrows(): void
    {
        $context = new ContextService();

        try {
            $context->requireTenantId();
            $this->fail('Expected missing tenant context to throw.');
        } catch (TenantContextException $e) {
            $this->assertStringContainsString('Tenant context', $e->getMessage());
        }

        try {
            $context->requireBranchId();
            $this->fail('Expected missing branch context to throw.');
        } catch (TenantContextException $e) {
            $this->assertStringContainsString('Branch context', $e->getMessage());
        }
    }
}
