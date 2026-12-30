<?php

declare(strict_types=1);

use App\Models\TenantModel;
use App\Models\UserModel;
use App\Services\PlatformBootstrapService;
use App\Services\TenantRegistrationService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Services;

final class RegistrationFlowTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $namespace = null;

    protected function setUp(): void
    {
        parent::setUp();
        Services::context()->clear();
        config('Registration')->requireTenantApproval = false;
    }

    protected function tearDown(): void
    {
        config('Registration')->requireTenantApproval = false;
        Services::context()->clear();
        parent::tearDown();
    }

    public function testHomePageShowsLoginLink(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('Sign In');
        $response->assertSee(site_url('login'));
    }

    public function testRegisterPageShowsSimpleForm(): void
    {
        $response = $this->get('register');

        $response->assertStatus(200);
        $response->assertSee('Shop / Organization Name');
        $response->assertSee('name="email"');
        $response->assertSee('name="password"');
        $response->assertDontSee('name="owner_name"');
        $response->assertDontSee('name="password_confirm"');
    }

    public function testSimpleRegistrationCreatesActiveTenantAndLogsIn(): void
    {
        $this->disableCsrfForTest();

        $response = $this->post('register', [
            'shop_name' => 'Quick Shop',
            'email'     => 'quick-owner@example.test',
            'password'  => 'Secret123!',
        ]);

        $response->assertRedirectTo(site_url('dashboard'));

        $user = (new UserModel())->findByEmail('quick-owner@example.test');
        $this->assertIsArray($user);
        $this->assertSame('owner', $user['group_role']);

        $tenant = (new TenantModel())->find((int) $user['tenant_id']);
        $this->assertIsArray($tenant);
        $this->assertSame('active', $tenant['status']);
        $this->assertSame(session('auth_user_id'), (int) $user['id']);
    }

    public function testApprovalRequiredRegistrationCreatesPendingTenant(): void
    {
        config('Registration')->requireTenantApproval = true;
        $this->disableCsrfForTest();

        $response = $this->post('register', [
            'shop_name' => 'Pending Shop',
            'email'     => 'pending-owner@example.test',
            'password'  => 'Secret123!',
        ]);

        $response->assertRedirectTo(site_url('login'));
        $this->assertNull(session('auth_user_id'));

        $user = (new UserModel())->findByEmail('pending-owner@example.test');
        $this->assertIsArray($user);

        $tenant = (new TenantModel())->find((int) $user['tenant_id']);
        $this->assertIsArray($tenant);
        $this->assertSame('pending', $tenant['status']);
    }

    public function testPendingTenantCannotLoginUntilApproved(): void
    {
        config('Registration')->requireTenantApproval = true;

        $result = (new TenantRegistrationService())->register([
            'shop_name' => 'Approve Shop',
            'email'     => 'approve-owner@example.test',
            'password'  => 'Secret123!',
        ]);

        $tenantId = (int) $result['tenant']['id'];
        $this->assertSame('pending', $result['tenant']['status']);

        $attempt = Services::auth()->attempt('approve-owner@example.test', 'Secret123!', '127.0.0.1');
        $this->assertFalse($attempt['success']);
        $this->assertStringContainsString('pending admin approval', strtolower($attempt['message']));

        // Platform admin approves.
        $bootstrap = new PlatformBootstrapService();
        $admin = $bootstrap->createRootSuperAdmin('Root', 'root-approve@example.test', 'Secret123!');
        (new TenantModel())->update($tenantId, ['status' => 'active']);

        $attemptAfter = Services::auth()->attempt('approve-owner@example.test', 'Secret123!', '127.0.0.1');
        $this->assertTrue($attemptAfter['success']);
        $this->assertIsArray($attemptAfter['user']);
        $this->assertNotSame('', (string) ($admin['email'] ?? ''));
    }

    private function disableCsrfForTest(): void
    {
        $filters = config('Filters');
        $before  = $filters->globals['before'] ?? [];

        if (is_array($before)) {
            $filters->globals['before'] = array_values(array_filter(
                $before,
                static fn (mixed $filter): bool => $filter !== 'csrf'
            ));
        }
    }
}
