<?php

declare(strict_types=1);

use App\Models\BranchModel;
use App\Models\TenantModel;
use App\Models\UserModel;
use App\Services\AuthService;
use App\Services\ContextService;
use App\Services\PermissionCompiler;
use App\Services\PlatformBootstrapService;
use App\Services\StaffOnboardingService;
use App\Services\TenantRegistrationService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use Config\Services;

final class Phase2AuthOnboardingTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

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

    public function testSingletonRootSuperAdminIsHardBlocked(): void
    {
        $bootstrap = new PlatformBootstrapService();
        $user = $bootstrap->createRootSuperAdmin('Root', 'root@repire.test', 'Secret123!');
        $this->assertSame('super_admin', $user['group_role']);
        $this->assertSame(1, (int) $user['is_root']);

        $this->expectException(\App\Exceptions\DomainException::class);
        $bootstrap->createRootSuperAdmin('Second', 'second@repire.test', 'Secret123!');
    }

    public function testTenantRegistrationCreatesAllDefaults(): void
    {
        $result = Services::tenantRegistration()->register([
            'shop_name'    => 'Alpha Shop',
            'owner_name'   => 'Alice Owner',
            'email'        => 'alice@alpha.test',
            'password'     => 'Secret123!',
            'password_confirm' => 'Secret123!',
        ]);

        $this->assertNotEmpty($result['tenant']);
        $this->assertNotEmpty($result['branch']);
        $this->assertNotEmpty($result['user']);
        $this->assertNotEmpty($result['customer']);
        $this->assertNotEmpty($result['account']);

        $tenantId = (int) $result['tenant']['id'];
        $branchId = (int) $result['branch']['id'];
        $userId   = (int) $result['user']['id'];

        $this->assertSame('owner', $result['user']['group_role']);
        $this->assertSame(1, (int) $result['user']['is_tenant_owner']);
        $this->assertSame('WALKIN', $result['customer']['code']);
        $this->assertSame('CASH', $result['account']['code']);

        $auth = Services::auth();
        $auth->loginUser($result['user']);
        $this->assertSame($tenantId, Services::context()->tenantId());
        $this->assertSame($branchId, Services::context()->branchId());
        $this->assertTrue(can('inventory.*'));
    }

    public function testInviteAcceptanceCreatesUserBranchesAndStampsInvite(): void
    {
        $tenant = $this->seedTenant('alpha');
        $tenantId = $tenant['tenant_id'];
        $branchId = $tenant['branch_id'];
        $ownerId = $this->createOwner($tenantId);

        $invite = Services::staffOnboarding()->createInvite($tenantId, $ownerId, [
            'group_role' => 'cashier',
            'branch_assignments' => [
                ['branch_id' => $branchId, 'permission_deltas' => ['+pos.sale.void', '-pos.discount.apply']],
            ],
        ]);

        $pending = Services::staffOnboarding()->findPendingInvite($invite['token']);
        $this->assertNotNull($pending);

        $accepted = Services::staffOnboarding()->acceptInvite($invite['token'], 'cashier@alpha.test', 'Secret123!');
        $this->assertSame('cashier@alpha.test', $accepted['user']['email']);

        $inviteRow = (new \App\Models\StaffInviteModel())->forTenant($tenantId)->find((int) $pending['invite']['id']);
        $this->assertNotNull($inviteRow['accepted_at']);

        $compiler = new PermissionCompiler();
        $effective = $compiler->compileForBranch($accepted['user'], $branchId);
        $this->assertArrayHasKey('pos.sale.void', $effective);
        $this->assertArrayNotHasKey('pos.discount.apply', $effective);
    }

    public function testDirectStaffCreation(): void
    {
        $tenant = $this->seedTenant('beta');
        $tenantId = $tenant['tenant_id'];
        $branchId = $tenant['branch_id'];
        $ownerId = $this->createOwner($tenantId);

        $result = Services::staffOnboarding()->createStaff($tenantId, $ownerId, [
            'full_name' => 'Tech One',
            'email'     => 'tech@beta.test',
            'password'  => 'Secret123!',
            'group_role'=> 'technician',
            'branch_assignments' => [
                ['branch_id' => $branchId, 'permission_deltas' => []],
            ],
        ]);

        $this->assertSame('technician', $result['user']['group_role']);
        $this->assertSame('Tech One', $result['user']['full_name']);
    }

    public function testBranchDeltaMinusOverridesPlus(): void
    {
        $tenant = $this->seedTenant('gamma');
        $tenantId = $tenant['tenant_id'];
        $branchId = $tenant['branch_id'];
        $ownerId = $this->createOwner($tenantId);

        Services::staffOnboarding()->createStaff($tenantId, $ownerId, [
            'email'     => 'manager@gamma.test',
            'password'  => 'Secret123!',
            'group_role'=> 'branch_manager',
            'branch_assignments' => [
                ['branch_id' => $branchId, 'permission_deltas' => ['+pos.sale.void', '-pos.sale.void']],
            ],
        ]);

        $user = (new UserModel())->findByEmail('manager@gamma.test');
        $compiler = new PermissionCompiler();
        $effective = $compiler->compileForBranch($user, $branchId);
        $this->assertArrayNotHasKey('pos.sale.void', $effective);
    }

    private function seedTenant(string $slug): array
    {
        $tenantId = (new TenantModel())->insert([
            'name'            => ucfirst($slug) . ' Shop',
            'slug'            => $slug . '-' . uniqid(),
            'status'          => 'active',
            'currency_code'   => 'THB',
            'tax_rate_bps'    => 700,
            'enabled_modules' => ['inventory', 'accounting', 'repair', 'pos'],
        ]);

        $branchId = (new BranchModel())->forTenant($tenantId)->insert([
            'code'    => 'HQ',
            'name'    => 'Main Branch',
            'is_main' => 1,
            'is_active' => 1,
        ]);

        return ['tenant_id' => (int) $tenantId, 'branch_id' => (int) $branchId];
    }

    private function createOwner(int $tenantId): int
    {
        $now = date('Y-m-d H:i:s');
        (new UserModel())->insert([
            'tenant_id'       => $tenantId,
            'email'           => 'owner-' . uniqid() . '@test.com',
            'password_hash'   => password_hash('Secret123!', PASSWORD_DEFAULT),
            'full_name'       => 'Owner',
            'group_role'      => 'owner',
            'is_root'         => 0,
            'is_tenant_owner' => 1,
            'status'          => 'active',
            'created_at'      => $now,
            'updated_at'      => $now,
        ]);

        $row = (new UserModel())->where('tenant_id', $tenantId)->where('group_role', 'owner')->first();

        return (int) $row['id'];
    }
}
