<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\PlatformBootstrapService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Services;

/**
 * Verifies the `Controllers\Guest\*` fail-closed authentication folder convention.
 *
 * @internal
 */
final class GuestControllerAuthTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $namespace = null;

    protected function setUp(): void
    {
        parent::setUp();
        Services::context()->clear();
    }

    protected function tearDown(): void
    {
        Services::context()->clear();
        parent::tearDown();
    }

    public function testAnonymousCanAccessCoreGuestControllers(): void
    {
        $this->get('/')->assertStatus(200);
        $this->get('login')->assertStatus(200);
        $this->get('register')->assertStatus(200);
        $this->get('invite/non-existent-token')->assertStatus(404);
    }

    public function testAnonymousBlockedFromNonGuestControllerAndStoresIntendedUrlOnGet(): void
    {
        $result = $this->get('dashboard');

        $result->assertRedirectTo(site_url('login'));
        $this->assertSame('/dashboard', session()->get('intended_url'));
    }

    public function testBlockedPostDoesNotPolluteIntendedUrl(): void
    {
        $routes = Services::routes();
        $routes->post('test-protected-post', 'DashboardController::index');

        $result = $this->withBodyFormat('urlencoded')->post('test-protected-post', [
            csrf_token() => csrf_hash(),
        ]);

        // Even if CSRF or Auth intercepts, intended_url must never store a POST endpoint
        $this->assertNotSame('/test-protected-post', session()->get('intended_url'));
    }

    public function testAuthenticatedUserVisitingGuestLoginIsPassivelyHydratedAndRedirected(): void
    {
        $bootstrap = new PlatformBootstrapService();
        $user      = $bootstrap->createRootSuperAdmin('Root', 'root-guest-test@repire.test', 'Secret123!');

        $loginResult = $this->withSession(['auth_user_id' => $user['id']])->get('login');
        $loginResult->assertRedirectTo(site_url('dashboard'));

        Services::context()->clear();

        $registerResult = $this->withSession(['auth_user_id' => $user['id']])->get('register');
        $registerResult->assertRedirectTo(site_url('dashboard'));
    }

    public function testAuthenticatedUserVisitingLoginHonorsIntendedUrl(): void
    {
        $bootstrap = new PlatformBootstrapService();
        $user      = $bootstrap->createRootSuperAdmin('Root', 'root-intended@repire.test', 'Secret123!');

        $result = $this->withSession([
            'auth_user_id' => $user['id'],
            'intended_url' => '/tenants',
        ])->get('login');

        $result->assertRedirectTo('/tenants');
    }

    public function testStaleSessionOnGuestPageClearsSessionWithoutRedirectLoop(): void
    {
        $result = $this->withSession(['auth_user_id' => 999999])->get('login');

        $result->assertStatus(200);
        $result->assertSee('Sign In');
    }

    public function testLookalikeClassOutsideGuestFolderStillRequiresAuth(): void
    {
        if (! class_exists(\App\Controllers\GuestLookalikeController::class, false)) {
            eval('namespace App\Controllers; class GuestLookalikeController extends BaseController { public function index(): string { return "leaked"; } }');
        }

        $routes = Services::routes();
        $routes->get('test-guest-lookalike', 'GuestLookalikeController::index');

        $result = $this->call('get', 'test-guest-lookalike');
        $result->assertRedirectTo(site_url('login'));
    }

    public function testModuleGuestControllerIsAccessibleWithoutAuth(): void
    {
        if (! class_exists(\Modules\Repair\Controllers\Guest\TestPortalController::class, false)) {
            eval('namespace Modules\Repair\Controllers\Guest; use App\Controllers\BaseController; class TestPortalController extends BaseController { public function show(): string { return "repair-portal-ok"; } }');
        }

        $routes = Services::routes();
        $routes->get('test-module-guest-portal', '\Modules\Repair\Controllers\Guest\TestPortalController::show');

        $result = $this->call('get', 'test-module-guest-portal');
        $result->assertStatus(200);
        $result->assertSee('repair-portal-ok');
    }
}
