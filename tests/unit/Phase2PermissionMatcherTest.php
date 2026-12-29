<?php

declare(strict_types=1);

use App\Services\PermissionMatcher;
use CodeIgniter\Test\CIUnitTestCase;

final class Phase2PermissionMatcherTest extends CIUnitTestCase
{
    public function testWildcardPatterns(): void
    {
        $this->assertTrue(PermissionMatcher::matches('*', 'repair.ticket.view'));
        $this->assertTrue(PermissionMatcher::matches('repair.*', 'repair.ticket.view'));
        $this->assertTrue(PermissionMatcher::matches('repair.ticket.*', 'repair.ticket.view'));
        $this->assertTrue(PermissionMatcher::matches('*.view', 'repair.ticket.view'));
        $this->assertTrue(PermissionMatcher::matches('repair.*.view', 'repair.ticket.view'));
        $this->assertFalse(PermissionMatcher::matches('repair.ticket.*', 'inventory.item.view'));
    }
}
