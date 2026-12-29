<?php

declare(strict_types=1);

use App\Exceptions\TenantContextException;
use App\Models\BranchModel;
use App\Models\CustomerModel;
use App\Models\TenantModel;
use App\Models\EmployeeBranchModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use Config\Services;

/**
 * @internal
 */
final class Phase1TenantIsolationTest extends CIUnitTestCase
{
    /** @var array<int,int> */
    protected array $employeeIds = [];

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

    public function testTenantModelScopesSelectsAndInjectsTenantOnWrites(): void
    {
        [$tenantA, $branchA] = $this->seedTenant('alpha', 'ALPHA');
        [$tenantB, $branchB] = $this->seedTenant('beta', 'BETA');

        Services::context()->setContext(null, $tenantA, $branchA);

        $customers = new CustomerModel();
        $idA       = $customers->insert([
            'full_name' => 'Alice Alpha',
            'phone'     => '0800000001',
        ]);

        $this->assertIsInt($idA);
        $rowA = $customers->find($idA);
        $this->assertSame($tenantA, $rowA['tenant_id']);
        $this->assertSame('Alice Alpha', $rowA['full_name']);

        try {
            $customers->insert([
                'tenant_id' => $tenantB,
                'full_name' => 'Injected B',
            ]);
            $this->fail('Expected tenant mismatch exception.');
        } catch (TenantContextException $e) {
            $this->assertStringContainsString('Tenant mismatch', $e->getMessage());
        }

        Services::context()->setContext(null, $tenantB, $branchB);
        $idB = (new CustomerModel())->insert([
            'full_name' => 'Bob Beta',
            'phone'     => '0800000002',
        ]);

        Services::context()->setContext(null, $tenantA, $branchA);
        $visible = (new CustomerModel())->findAll();
        $this->assertCount(1, $visible);
        $this->assertSame('Alice Alpha', $visible[0]['full_name']);

        // Cross-tenant update/delete by ID must be no-ops.
        $model = new CustomerModel();
        $model->update($idB, ['full_name' => 'Hacked']);
        $model->delete($idB);

        $rawB = $this->db->table('customers')->where('id', $idB)->get()->getRowArray();
        $this->assertSame('Bob Beta', $rawB['full_name']);
        $this->assertSame($tenantB, (int) $rawB['tenant_id']);

        // ForTenant clone enables explicit platform/support scoping.
        $this->assertSame('Bob Beta', (new CustomerModel())->forTenant($tenantB)->find($idB)['full_name']);

        // Scope fields cannot be changed through update().
        $model->update($idA, ['full_name' => 'Alice Updated', 'tenant_id' => $tenantB]);
        $rawA = $this->db->table('customers')->where('id', $idA)->get()->getRowArray();
        $this->assertSame('Alice Updated', $rawA['full_name']);
        $this->assertSame($tenantA, (int) $rawA['tenant_id']);
    }

    public function testTenantModelThrowsWhenContextIsMissing(): void
    {
        $this->expectException(TenantContextException::class);
        (new CustomerModel())->findAll();
    }

    public function testTenantModelInsertThrowsWhenTenantMismatch(): void
    {
        [$tenantA, $branchA] = $this->seedTenant('alpha', 'ALPHA');
        [$tenantB]            = $this->seedTenant('beta', 'BETA');
        Services::context()->setContext(null, $tenantA, $branchA);

        $this->expectException(TenantContextException::class);
        (new CustomerModel())->insert([
            'tenant_id' => $tenantB,
            'full_name' => 'Wrong Tenant',
        ]);
    }

    public function testBranchModelScopesByActiveBranchAndSupportsMultiBranchQueries(): void
    {
        [$tenantA, $branchA1] = $this->seedTenant('alpha', 'A1', 1);
        $branchA2             = $this->createBranch($tenantA, 'A2', 'Branch A2');
        $userId               = $this->createUser($tenantA, 'staff@alpha.test');

        Services::context()->setContext(null, $tenantA, $branchA1);
        $branchModel = new EmployeeBranchModel();
        $row1        = $branchModel->insert([
            'employee_id'       => $this->employeeIds[$userId],
            'permission_deltas' => ['+pos.sale.return'],
        ]);
        $this->assertIsInt($row1);
        $stored = $branchModel->find($row1);
        $this->assertSame($tenantA, $stored['tenant_id']);
        $this->assertSame($branchA1, $stored['branch_id']);
        $this->assertSame(['+pos.sale.return'], $stored['permission_deltas']);

        Services::context()->setContext(null, $tenantA, $branchA2);
        $row2 = (new EmployeeBranchModel())->insert([
            'employee_id'       => $this->employeeIds[$userId],
            'permission_deltas' => ['-repair.part.return'],
        ]);
        $this->assertIsInt($row2);

        $branchOneRows = (new EmployeeBranchModel())->findAll();
        $this->assertCount(1, $branchOneRows);
        $this->assertSame($branchA2, (int) $branchOneRows[0]['branch_id']);

        $allRows = (new EmployeeBranchModel())->forPermittedBranches()->findAll();
        $this->assertCount(2, $allRows);

        $explicitRows = (new EmployeeBranchModel())->forBranches([$branchA1])->findAll();
        $this->assertCount(1, $explicitRows);
        $this->assertSame($branchA1, (int) $explicitRows[0]['branch_id']);

        $otherBranch = (new EmployeeBranchModel())->forBranch($branchA1)->find($row1);
        $this->assertSame($row1, (int) $otherBranch['id']);

        // Cross-branch update/delete cannot touch another branch's row.
        $model = new EmployeeBranchModel();
        $model->update($row1, ['permission_deltas' => ['-everything']]);
        $model->delete($row1);

        $unchanged = $this->db->table('employee_branches')->where('id', $row1)->get()->getRowArray();
        $this->assertSame('["+pos.sale.return"]', $unchanged['permission_deltas']);

        // Branch and tenant scope fields are stripped from updates.
        $model->update($row2, ['permission_deltas' => ['+pos.sale.void'], 'branch_id' => $branchA1]);
        $updated = $this->db->table('employee_branches')->where('id', $row2)->get()->getRowArray();
        $this->assertSame('["+pos.sale.void"]', $updated['permission_deltas']);
        $this->assertSame($branchA2, (int) $updated['branch_id']);
    }

    public function testBranchModelThrowsWithoutBranchContext(): void
    {
        $this->expectException(TenantContextException::class);
        (new EmployeeBranchModel())->findAll();
    }

    public function testBranchModelRejectsInsertWithAnotherBranchId(): void
    {
        [$tenantA, $branchA1] = $this->seedTenant('alpha', 'A1', 1);
        $branchA2             = $this->createBranch($tenantA, 'A2', 'Branch A2');
        $userId               = $this->createUser($tenantA, 'staff@alpha.test');

        Services::context()->setContext(null, $tenantA, $branchA1);

        try {
            (new EmployeeBranchModel())->insert([
                'employee_id' => $this->employeeIds[$userId],
                'branch_id'   => $branchA2,
            ]);
            $this->fail('Expected branch mismatch exception.');
        } catch (TenantContextException $e) {
            $this->assertStringContainsString('Branch mismatch', $e->getMessage());
        }
    }

    public function testBranchModelDoesNotAllowScopedWritesAcrossMultipleBranches(): void
    {
        [$tenantA, $branchA1] = $this->seedTenant('alpha', 'A1', 1);
        $this->createBranch($tenantA, 'A2', 'Branch A2');
        $userId = $this->createUser($tenantA, 'staff@alpha.test');
        Services::context()->setContext(null, $tenantA, $branchA1);

        $this->expectException(TenantContextException::class);
        (new EmployeeBranchModel())->forAllBranches()->insert(['employee_id' => $this->employeeIds[$userId]]);
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function seedTenant(string $slug, string $branchCode, int $extraBranch = 0): array
    {
        $tenantModel = new TenantModel();
        $tenantId    = $tenantModel->insert([
            'name'            => ucfirst($slug) . ' Shop',
            'slug'            => $slug,
            'status'          => 'active',
            'currency_code'   => 'THB',
            'tax_rate_bps'    => 700,
            'enabled_modules' => ['inventory', 'accounting', 'repair', 'pos'],
        ]);

        $this->assertIsInt($tenantId);

        $branchId = $this->createBranch($tenantId, $branchCode, $slug . ' Main', true);

        for ($i = 0; $i < $extraBranch; $i++) {
            $this->createBranch($tenantId, $branchCode . ($i + 1), $slug . ' Extra ' . $i);
        }

        return [$tenantId, $branchId];
    }

    private function createBranch(int $tenantId, string $code, string $name, bool $isMain = false): int
    {
        $id = (new BranchModel())->forTenant($tenantId)->insert([
            'code'    => $code,
            'name'    => $name,
            'is_main' => $isMain ? 1 : 0,
        ]);

        $this->assertIsInt($id);

        return $id;
    }

    private function createUser(int $tenantId, string $email): int
    {
        $now = date('Y-m-d H:i:s');

        $this->db->table('users')->insert([
            'tenant_id'       => $tenantId,
            'email'           => strtolower($email),
            'password_hash'   => password_hash('Secret123!', PASSWORD_DEFAULT),
            'full_name'       => 'Staff User',
            'group_role'      => 'cashier',
            'is_root'         => 0,
            'is_tenant_owner' => 0,
            'status'          => 'active',
            'created_at'      => $now,
            'updated_at'      => $now,
        ]);

        $userId = (int) $this->db->insertID();

        $this->db->table('employees')->insert([
            'tenant_id'            => $tenantId,
            'user_id'              => $userId,
            'group_role'           => 'cashier',
            'status'               => 'active',
            'must_change_password' => 0,
            'created_at'           => $now,
            'updated_at'           => $now,
        ]);

        $employeeId = (int) $this->db->insertID();
        $this->employeeIds[$userId] = $employeeId;

        return $userId;
    }
}
