<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\UserModel;
use App\Services\PlatformBootstrapService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Services;

/**
 * Verifies folder-driven global filter scopes and clean root URLs.
 *
 * @internal
 */
final class ControllerScopeFilterTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $namespace = null;

    protected function setUp(): void
    {
        parent::setUp();
        Services::context()->clear();

        if (! class_exists(\Modules\Repair\Controllers\TestScopeModuleController::class, false)) {
            eval('namespace Modules\Repair\Controllers; use App\Controllers\BaseController; class TestScopeModuleController extends BaseController { public function index(): string { return "module-scope-ok"; } }');
        }

        Services::routes()->get('test-scope-repair-module', '\Modules\Repair\Controllers\TestScopeModuleController::index');
    }

    protected function tearDown(): void
    {
        Services::context()->clear();
        parent::tearDown();
    }

    public function testAnonymousCanReachGuestAndAuthPagesButNotAnyAuthenticatedScope(): void
    {
        $this->get('/')->assertStatus(200);
        $this->get('login')->assertStatus(200);
        $this->get('register')->assertStatus(200);
        // Invite controller runs (returns 404 for unknown token) instead of redirecting to login.
        $this->get('invite/non-existent-token')->assertStatus(404);

        foreach (['dashboard', 'tenants', 'plans', 'billing', 'settings', 'subscription', 'employee', 'branches', 'customers', 'suppliers'] as $path) {
            $this->get($path)->assertRedirectTo(site_url('login'));
        }
    }

    public function testPlatformUserIsBlockedFromTenantCoreAndModuleControllers(): void
    {
        $bootstrap = new PlatformBootstrapService();
        $root      = $bootstrap->createRootSuperAdmin('Root', 'root-scope@repire.test', 'Secret123!');
        $session   = ['auth_user_id' => $root['id']];

        $this->withSession($session)->get('dashboard')->assertStatus(200);
        $this->withSession($session)->get('tenants')->assertStatus(200);
        $this->withSession($session)->get('plans')->assertStatus(200);
        $this->withSession($session)->get('billing')->assertStatus(200);

        foreach (['settings', 'subscription', 'employee', 'branches', 'customers', 'suppliers'] as $path) {
            $this->withSession($session)->get($path)->assertStatus(403);
        }

        $this->withSession($session)->get('test-scope-repair-module')->assertStatus(403);
    }

    public function testTenantOwnerIsBlockedFromPlatformControllers(): void
    {
        $ownerId = $this->registerTenant('Scope Shop', 'owner-scope@repire.test');

        $session = ['auth_user_id' => $ownerId];
        $this->withSession($session)->get('dashboard')->assertStatus(200);
        $this->withSession($session)->get('settings')->assertStatus(200);
        $this->withSession($session)->get('subscription')->assertStatus(200);
        $this->withSession($session)->get('employee')->assertStatus(200);
        $this->withSession($session)->get('test-scope-repair-module')->assertStatus(200);

        $this->withSession($session)->get('tenants')->assertStatus(403);
        $this->withSession($session)->get('plans')->assertStatus(403);
        $this->withSession($session)->get('billing')->assertStatus(403);
    }

    public function testModuleGateDeniesUserWithoutModulePermission(): void
    {
        $registration = Services::tenantRegistration()->register([
            'shop_name'       => 'Gate Shop',
            'owner_name'      => 'Owner Gate',
            'email'           => 'owner-gate@repire.test',
            'password'        => 'Secret123!',
            'password_confirm' => 'Secret123!',
        ]);

        Services::staffOnboarding()->createStaff((int) $registration['tenant']['id'], (int) $registration['user']['id'], [
            'full_name'           => 'Cashier Gate',
            'email'               => 'cashier-gate@repire.test',
            'password'            => 'Secret123!',
            'group_role'          => 'cashier',
            'branch_assignments'  => [
                [
                    'branch_id'         => (int) $registration['branch']['id'],
                    'permission_deltas' => ['-repair.*'],
                ],
            ],
        ]);

        $cashier = (new UserModel())->findByEmail('cashier-gate@repire.test');
        $session = ['auth_user_id' => (int) $cashier['id']];

        $this->withSession($session)->get('dashboard')->assertStatus(200);
        $this->withSession($session)->get('test-scope-repair-module')->assertStatus(403);
    }

    public function testRouteConfigHasNoRouteFiltersAndOnlyCleanRootUrls(): void
    {
        $routeFiles = [APPPATH . 'Config/Routes.php'];
        foreach (glob(APPPATH . 'Modules/*/Config/Routes.php') ?: [] as $file) {
            $routeFiles[] = $file;
        }

        foreach ($routeFiles as $file) {
            $contents = (string) file_get_contents($file);
            $this->assertDoesNotMatchRegularExpression("/'filter'\s*=>/", $contents, $file . ' must not declare route filters');
            $this->assertDoesNotMatchRegularExpression("#[\"'](?:app|tenant|platform)/#", $contents, $file . ' must use clean root URLs');
        }

        $viewFiles = [];
        $iterator  = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(APPPATH . 'Views'));
        foreach ($iterator as $fileInfo) {
            if ($fileInfo->isFile() && str_ends_with($fileInfo->getFilename(), '.php')) {
                $viewFiles[] = $fileInfo->getPathname();
            }
        }

        $this->assertNotEmpty($viewFiles);
        foreach ($viewFiles as $file) {
            $contents = (string) file_get_contents($file);
            $this->assertDoesNotMatchRegularExpression(
                "#(?:site_url|menu_active)\(\s*['\"](?:app|tenant|platform)/#",
                $contents,
                $file . ' must link to clean root URLs'
            );
        }
    }

    public function testEmployeeInviteRouteUsesCleanRootUrl(): void
    {
        $routes     = Services::routes();
        $postRoutes = $routes->loadRoutes()->getRoutes('POST');
        $this->assertSame('\App\Controllers\Tenant\EmployeeController::invite', $postRoutes['employee/invites'] ?? null);
        $this->assertArrayNotHasKey('staff/invites', $postRoutes);
    }

    private function registerTenant(string $shopName, string $email): int
    {
        $result = Services::tenantRegistration()->register([
            'shop_name'       => $shopName,
            'owner_name'      => 'Owner Scope',
            'email'           => $email,
            'password'        => 'Secret123!',
            'password_confirm' => 'Secret123!',
        ]);

        return (int) $result['user']['id'];
    }
}
