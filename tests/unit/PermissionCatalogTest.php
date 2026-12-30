<?php

declare(strict_types=1);

use CodeIgniter\Test\CIUnitTestCase;
use Config\Auth;

final class PermissionCatalogTest extends CIUnitTestCase
{
    public function testCatalogMergesCoreAndModulePermissions(): void
    {
        $config = config(Auth::class);

        $this->assertContains('settings.view', $config->permissions);
        $this->assertContains('platform.tenant.view', $config->permissions);

        $this->assertContains('inventory.item.view', $config->permissions);
        $this->assertContains('accounting.ledger.view', $config->permissions);
        $this->assertContains('repair.ticket.view', $config->permissions);
        $this->assertContains('pos.sale.create', $config->permissions);
    }

    public function testCoreAndModulePermissionFragmentsUseSameStructure(): void
    {
        $coreFile = APPPATH . 'Config/Permissions.php';
        $this->assertFileExists($coreFile);

        $corePermissions = require $coreFile;
        $this->assertIsArray($corePermissions);
        $this->assertContains('settings.view', $corePermissions);
        $this->assertNotContains('inventory.item.view', $corePermissions);
        $this->assertNotContains('accounting.ledger.view', $corePermissions);

        $files = glob(APPPATH . 'Modules/*/Config/Permissions.php') ?: [];
        $this->assertNotEmpty($files);

        $moduleSlugs = [];
        foreach ($files as $file) {
            $moduleSlug  = strtolower(basename(dirname($file, 2)));
            $permissions = require $file;
            $moduleSlugs[] = $moduleSlug;

            $this->assertIsArray($permissions, $file);
            foreach ($permissions as $permission) {
                $this->assertIsString($permission);
                $this->assertStringStartsWith($moduleSlug . '.', $permission, $file);
            }
        }

        $this->assertContains('accounting', $moduleSlugs);
    }

    public function testCatalogHasNoDuplicatesAndIsNormalized(): void
    {
        $config = config(Auth::class);

        $this->assertSame($config->permissions, array_values($config->permissions));
        $this->assertSame(count($config->permissions), count(array_unique($config->permissions)));

        foreach ($config->permissions as $permission) {
            $this->assertMatchesRegularExpression('/^[a-z][a-z0-9_]*(\.[a-z][a-z0-9_]*){1,2}$/', $permission);
        }
    }

    public function testTenantAndPlatformPermissionSetsPartitionCatalog(): void
    {
        $config = config(Auth::class);

        $tenant   = $config->tenantPermissions();
        $platform = $config->platformPermissions();

        $this->assertSame([], array_intersect($tenant, $platform));
        $this->assertSame(count($config->permissions), count($tenant) + count($platform));
    }
}
