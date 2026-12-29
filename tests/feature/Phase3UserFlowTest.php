<?php
declare(strict_types=1);
use App\Models\BranchModel;
use App\Models\TenantModel;
use App\Models\UserModel;
use App\Services\PlatformBootstrapService;
use App\Services\StaffOnboardingService;
use App\Services\TenantRegistrationService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Services;

final class Phase3UserFlowTest extends CIUnitTestCase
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

    public function testSuperAdminCanAccessPlatform(): void
    {
        $bootstrap = new PlatformBootstrapService();
        $user = $bootstrap->createRootSuperAdmin('Root', 'root@repire.test', 'Secret123!');

        $response = $this->withSession(['auth_user_id' => $user['id']])->get('platform/dashboard');
        $response->assertStatus(200);
        $response->assertSee('Platform Console');

        $tenants = $this->withSession(['auth_user_id' => $user['id']])->get('platform/tenants');
        $tenants->assertStatus(200);
    }

    public function testTenantRegistrationFlowPages(): void
    {
        $result = Services::tenantRegistration()->register([
            'shop_name' => 'Flow Shop',
            'owner_name' => 'Owner Flow',
            'email' => 'owner@flow.test',
            'password' => 'Secret123!',
            'password_confirm' => 'Secret123!',
        ]);

        $userId = (int) $result['user']['id'];
        $response = $this->withSession(['auth_user_id' => $userId])->get('app/dashboard');
        $response->assertStatus(200);
        $response->assertSee('Welcome');

        $settings = $this->withSession(['auth_user_id' => $userId])->get('app/settings');
        $settings->assertStatus(200);

        $branches = $this->withSession(['auth_user_id' => $userId])->get('app/branches');
        $branches->assertStatus(200);
    }

    public function testStaffDirectCreateAndPermission(): void
    {
        $result = Services::tenantRegistration()->register([
            'shop_name' => 'Staff Shop',
            'owner_name' => 'Owner Staff',
            'email' => 'owner@staff.test',
            'password' => 'Secret123!',
            'password_confirm' => 'Secret123!',
        ]);
        $tenantId = (int) $result['tenant']['id'];
        $branchId = (int) $result['branch']['id'];
        $ownerId = (int) $result['user']['id'];

        Services::staffOnboarding()->createStaff($tenantId, $ownerId, [
            'full_name' => 'Cashier One',
            'email' => 'cashier@staff.test',
            'password' => 'Secret123!',
            'group_role' => 'cashier',
            'branch_assignments' => [
                ['branch_id' => $branchId, 'permission_deltas' => []],
            ],
        ]);

        $cashier = (new UserModel())->findByEmail('cashier@staff.test');
        $cashierId = (int) $cashier['id'];

        // cashier can view dashboard
        $dash = $this->withSession(['auth_user_id' => $cashierId])->get('app/dashboard');
        $dash->assertStatus(200);

        // cashier cannot access staff management
        try {
            $this->withSession(['auth_user_id' => $cashierId])->get('app/staff');
            $this->fail('Expected authorization exception');
        } catch (\App\Exceptions\AuthorizationException $e) {
            $this->assertTrue(true);
        }
    }
}