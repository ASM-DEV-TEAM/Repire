<?php

declare(strict_types=1);

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Autoload;
use Config\Database;

/**
 * Phase 0 Smoke & Integration Tests:
 *  - Dual-DB SQLite/MySQL configuration and WAL bootstrap
 *  - Pragmatic Hybrid PSR-4 `Modules\` mapping + route/event auto-discovery
 *  - Separated AdminLTE 4 backoffice layout (`header`, `navbar`, `sidebar`, `content`, `footer`)
 *  - Public & Print layouts
 *
 * @internal
 */
final class Phase0FoundationTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    public function testDatabaseDefaultsUseSqlite3WithForeignKeys(): void
    {
        $config = config(Database::class);

        $this->assertSame('SQLite3', $config->default['DBDriver']);
        $this->assertTrue($config->default['foreignKeys']);
        $this->assertStringEndsWith('repire_dev.sqlite', (string) $config->default['database']);

        $this->assertSame('SQLite3', $config->tests['DBDriver']);
        $this->assertSame(':memory:', $config->tests['database']);
        $this->assertTrue($config->tests['foreignKeys']);
    }

    public function testSqliteConnectionHasForeignKeysEnabled(): void
    {
        $db  = db_connect();
        $row = $db->query('PRAGMA foreign_keys')->getRowArray();

        $this->assertSame('SQLite3', $db->DBDriver);
        $this->assertSame(1, (int) ($row['foreign_keys'] ?? 0));
    }

    public function testSqliteWalBootstrapActivatesWalMode(): void
    {
        $tempDb = WRITEPATH . 'database/phase0_wal_test_' . uniqid('', true) . '.sqlite';

        try {
            $mode = Database::bootstrapSqliteWal([
                'DBDriver'    => 'SQLite3',
                'database'    => $tempDb,
                'busyTimeout' => 1000,
            ]);

            $this->assertSame('wal', $mode);
            $this->assertFileExists($tempDb);
        } finally {
            foreach ([$tempDb, $tempDb . '-wal', $tempDb . '-shm', $tempDb . '-journal'] as $file) {
                if (is_file($file)) {
                    @unlink($file);
                }
            }
        }
    }

    public function testSqliteWalBootstrapIsNoOpForMemoryOrMysql(): void
    {
        $this->assertNull(Database::bootstrapSqliteWal([
            'DBDriver' => 'SQLite3',
            'database' => ':memory:',
        ]));

        $this->assertNull(Database::bootstrapSqliteWal([
            'DBDriver' => 'MySQLi',
            'database' => 'repire_prod',
        ]));
    }

    public function testModulesNamespaceAndAutoDiscoveryAreConfigured(): void
    {
        $autoload = new Autoload();
        $this->assertSame(APPPATH . 'Modules', $autoload->psr4['Modules']);

        $moduleRouteFiles = glob(APPPATH . 'Modules/*/Config/Routes.php') ?: [];
        sort($moduleRouteFiles, SORT_STRING);

        $this->assertCount(4, $moduleRouteFiles);

        $modules = array_map(
            static fn (string $path): string => basename(dirname($path, 2)),
            $moduleRouteFiles
        );

        $this->assertSame(['Accounting', 'Inventory', 'POS', 'Repair'], $modules);

        $moduleEventFiles = glob(APPPATH . 'Modules/*/Config/Events.php') ?: [];
        $this->assertCount(3, $moduleEventFiles);
    }

    public function testAdminlteLayoutComposesFiveSeparatedPartials(): void
    {
        $layoutSource = (string) file_get_contents(APPPATH . 'Views/layouts/admin.php');

        foreach (['partials/admin/header', 'partials/admin/sidebar', 'partials/admin/content', 'partials/admin/footer'] as $partial) {
            $this->assertStringContainsString($partial, $layoutSource);
        }

        $this->assertFileExists(APPPATH . 'Views/partials/admin/header.php');
        $this->assertFileExists(APPPATH . 'Views/partials/admin/navbar.php');
        $this->assertFileExists(APPPATH . 'Views/partials/admin/sidebar.php');
        $this->assertFileExists(APPPATH . 'Views/partials/ui/page-header.php');
        $this->assertFileExists(APPPATH . 'Views/partials/admin/content.php');
        $this->assertFileExists(APPPATH . 'Views/partials/admin/footer.php');
        $this->assertFileExists(APPPATH . 'Views/partials/ui/flash.php');
    }

    public function testAdminlteLayoutRendersSeparatedRegions(): void
    {
        $data = [
            'pageTitle'         => 'Foundation Check',
            'pageSubtitle'      => 'Phase 0 verification',
            'breadcrumbs'       => [
                ['label' => 'Home', 'url' => site_url('/')],
                ['label' => 'Foundation Check'],
            ],
            'pageActions'       => [
                ['label' => 'New Ticket', 'url' => site_url('app/repairs/create'), 'class' => 'btn-primary', 'icon' => 'bi-plus-lg'],
            ],
            'tenantName'        => 'Repire Demo Shop',
            'isPlatformScope'   => false,
            'permittedBranches' => [
                ['id' => 1, 'code' => 'HQ', 'name' => 'Main Branch'],
                ['id' => 2, 'code' => 'BKK01', 'name' => 'Bangkok Branch'],
            ],
            'activeBranch'      => ['id' => 1, 'code' => 'HQ', 'name' => 'Main Branch'],
            'currentUser'       => (object) [
                'full_name'  => 'Somchai Owner',
                'email'      => 'owner@repire.test',
                'group_role' => 'owner',
            ],
        ];

        $output = view('layouts/admin', $data, ['saveData' => false]) ?: '';

        $this->assertStringContainsString('<header class="app-header', $output);
        $this->assertStringContainsString('<nav class="navbar-nav ms-auto', $output);
        $this->assertStringContainsString('<aside class="app-sidebar', $output);
        $this->assertStringContainsString('<main class="app-main">', $output);
        $this->assertStringContainsString('app-content-header', $output);
        $this->assertStringContainsString('<footer class="app-footer', $output);

        $this->assertStringContainsString('Foundation Check', $output);
        $this->assertStringContainsString('name="csrf-header"', $output);
        $this->assertStringContainsString('name="csrf-token"', $output);
        $this->assertStringContainsString('Main Branch', $output);
        $this->assertStringContainsString('Somchai Owner', $output);
        $this->assertStringContainsString('New Ticket', $output);
        $this->assertStringContainsString('assets/adminlte/css/adminlte.min.css', html_entity_decode($output, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $this->assertStringContainsString('assets/adminlte/js/bootstrap.bundle.min.js', html_entity_decode($output, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $this->assertStringContainsString('assets/adminlte/js/adminlte.min.js', html_entity_decode($output, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $this->assertStringNotContainsString('role="menu"', $output);
    }

    public function testAdminlteLayoutPlatformScopeRendersPlatformMenu(): void
    {
        $data = [
            'pageTitle'         => 'Platform Console',
            'tenantName'        => 'Platform',
            'isPlatformScope'   => true,
            'permittedBranches' => [],
            'activeBranch'      => null,
            'currentUser'       => (object) [
                'full_name'  => 'Root Super Admin',
                'email'      => 'root@repire.test',
                'group_role' => 'super_admin',
            ],
        ];

        $output = view('layouts/admin', $data, ['saveData' => false]) ?: '';

        $this->assertStringContainsString('Platform Console', $output);
        $this->assertStringContainsString('Platform Dashboard', $output);
        $this->assertStringContainsString('Tenants', $output);
        $this->assertStringContainsString('Platform Admins', $output);
    }

    public function testPublicAndPrintLayoutsRenderProperly(): void
    {
        helper('app');

        $publicHtml = view('layouts/public', [
            'pageTitle' => 'Home',
            'brandName' => 'Repire Demo Shop',
        ], ['saveData' => false]) ?: '';

        $this->assertStringContainsString('repire-public-page', $publicHtml);
        $this->assertStringContainsString('Repire Demo Shop', $publicHtml);
        $this->assertStringContainsString('Home — Repire', $publicHtml);
        $this->assertStringNotContainsString('csrf-token', $publicHtml);
        $this->assertStringContainsString('theme.css?v=', $publicHtml);
        $this->assertStringContainsString('repire.js?v=', $publicHtml);

        $authHtml = view('layouts/auth', [
            'pageTitle' => 'Staff Invite',
            'cardSize'  => 'md',
            'brandName' => 'Repire Demo Shop',
        ], ['saveData' => false]) ?: '';

        $this->assertStringContainsString('login-page', $authHtml);
        $this->assertStringContainsString('login-box', $authHtml);
        $this->assertStringContainsString('card-outline card-primary', $authHtml);
        $this->assertStringContainsString('repire-public-box--md', $authHtml);
        $this->assertStringContainsString('Repire Demo Shop', $authHtml);
        $this->assertStringContainsString('csrf-token', $authHtml);

        $printHtml = view('layouts/print', [
            'pageTitle'   => 'Thermal Receipt',
            'paperFormat' => '58mm',
            'backUrl'     => site_url('/'),
        ], ['saveData' => false]) ?: '';

        $this->assertStringContainsString('print-sheet--58mm', $printHtml);
        $this->assertStringContainsString('window.print()', $printHtml);

        $a4Html = view('layouts/print', [
            'pageTitle'   => 'A4 Invoice',
            'paperFormat' => 'a4',
        ], ['saveData' => false]) ?: '';

        $this->assertStringContainsString('print-sheet--a4', $a4Html);
    }

    public function testRootRouteReturnsOk(): void
    {
        $result = $this->get('/');

        $result->assertOK();
        $result->assertSee('Run your repair business among the stars');
        $result->assertSee('Choose the plan that fits your orbit');
    }
}

