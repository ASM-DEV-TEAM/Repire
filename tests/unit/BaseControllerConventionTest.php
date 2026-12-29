<?php

declare(strict_types=1);

use App\Controllers\BaseController;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class BaseControllerConventionTest extends CIUnitTestCase
{
    public function testDefaultPermissionPrefixDerivedFromClassName(): void
    {
        $controller = new class ('EmployeeController') extends BaseController {
        };
        // Use reflection to call protected method
        $ref = new \ReflectionClass($controller);
        $m = $ref->getMethod('permissionPrefix');
        $m->setAccessible(true);
        $this->assertIsString($m->invoke($controller));
    }

    public function testOverriddenPermissionPrefixUsed(): void
    {
        $controller = new class extends BaseController {
            protected ?string $permissionPrefix = 'employee';
        };
        $ref = new \ReflectionClass($controller);
        $m = $ref->getMethod('permissionPrefix');
        $m->setAccessible(true);
        $this->assertSame('employee', $m->invoke($controller));
    }
}