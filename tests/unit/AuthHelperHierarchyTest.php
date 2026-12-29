<?php

declare(strict_types=1);

use App\Services\ContextService;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class AuthHelperHierarchyTest extends CIUnitTestCase
{
    protected function tearDown(): void
    {
        service('context')->clear();
        parent::tearDown();
    }

    public function testPlatformScopeAndTenantOwnerHelpers(): void
    {
        $context = service('context');
        $context->setContext(['id' => 1, 'email' => 'Root@Repire.Test', 'group_role' => 'super_admin', 'is_root' => 1], null, null, true, []);
        $this->assertTrue(is_platform_scope());
        $this->assertTrue(is_super_admin());
        $this->assertTrue(is_root());
        $this->assertFalse(is_platform_admin());
        $this->assertFalse(is_tenant_owner());
        $this->assertSame('root@repire.test', current_user_email());
        $this->assertTrue(is_authenticated());

        $context->clear();
        $context->setContext(['id' => 2, 'email' => 'admin@repire.test', 'group_role' => 'admin', 'is_root' => 0], null, null, true, []);
        $this->assertTrue(is_platform_admin());
        $this->assertFalse(is_super_admin());

        $context->clear();
        $context->setContext(['id' => 3, 'email' => 'owner@demo.test', 'group_role' => 'owner', 'is_tenant_owner' => 1], 5, 7, false, [7, 8]);
        $this->assertFalse(is_platform_scope());
        $this->assertTrue(is_tenant_owner());
        $this->assertSame('owner', group_role());
        $this->assertSame([7, 8], permitted_branch_ids());
        $this->assertTrue(has_branch());
        $this->assertTrue(has_tenant());
    }

    public function testUnauthenticatedHelpersReturnFalseOrNull(): void
    {
        service('context')->clear();
        $this->assertFalse(is_authenticated());
        $this->assertFalse(is_super_admin());
        $this->assertFalse(is_platform_admin());
        $this->assertFalse(is_tenant_owner());
        $this->assertNull(current_user_email());
        $this->assertSame('', group_role());
        $this->assertFalse(has_branch());
        $this->assertFalse(has_tenant());
    }
}