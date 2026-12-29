<?php

declare(strict_types=1);

use App\Models\BranchModel;
use App\Models\TenantModel;
use App\Models\UserModel;
use App\Services\PermissionCompiler;
use App\Services\PlatformBootstrapService;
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
            'shop_name'        => 'Alpha Shop',
            'owner_name'       => 'Alice Owner',
            'email'            => 'alice@alpha.test',
            'password'         => 'Secret123!',
            'password_confirm' => 'Secret123!',
        ]);

        $this->assertNotEmpty($result['tenant']);
        $this->assertNotEmpty($result['branch']);
        $this->assertNotEmpty($result['user']);
        $this->assertNotEmpty($result['account']);
        $this->assertNotEmpty($result['person']);
        $this->assertNotEmpty($result['employee']);

        $tenantId = (int) $result['tenant']['id'];
        $branchId = (int) $result['branch']['id'];

        $this->assertSame('owner', $result['user']['group_role']);
        $this->assertSame('owner', $result['employee']['group_role']);
        $this->assertSame((int) $result['person']['id'], (int) $result['user']['person_id']);
        $this->assertSame((int) $result['person']['id'], (int) $result['employee']['person_id']);
        $this->assertSame((int) $result['user']['id'], (int) $result['employee']['user_id']);
        $this->assertSame('CASH', $result['account']['code']);
        $this->assertSame('Alice', $result['person']['first_name']);
        $this->assertSame('Owner', $result['person']['last_name']);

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

        $inviteRow = (new \App\Models\EmployeeInviteModel())->forTenant($tenantId)->find((int) $pending['invite']['id']);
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
        $this->assertSame('Tech', $result['person']['first_name']);
        $this->assertSame('One', $result['person']['last_name']);
        $this->assertSame((int) $result['person']['id'], (int) $result['employee']['person_id']);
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
            'group_role'=> 'manager',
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
        $this->db->table('people')->insert([
            'tenant_id' => $tenantId,
            'first_name' => 'Owner',
            'last_name' => '',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $personId = (int) $this->db->insertID();
        $this->db->table('users')->insert([
            'tenant_id'       => $tenantId,
            'person_id'       => $personId,
            'email'           => 'owner-' . uniqid() . '@test.com',
            'password_hash'   => password_hash('Secret123!', PASSWORD_DEFAULT),
            'full_name'       => 'Owner',
            'group_role'      => 'owner',
            'is_root'         => 0,
            'status'          => 'active',
            'created_at'      => $now,
            'updated_at'      => $now,
        ]);
        $userId = (int) $this->db->insertID();
        $this->db->table('employees')->insert([
            'tenant_id' => $tenantId,
            'person_id' => $personId,
            'user_id' => $userId,
            'group_role' => 'owner',
            'status' => 'active',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $userId;
    }
}
