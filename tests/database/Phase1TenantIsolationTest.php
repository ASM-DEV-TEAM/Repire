<?php

declare(strict_types=1);

use App\Exceptions\TenantContextException;
use App\Models\BranchModel;
use App\Models\PartnerModel;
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

        $personA  = $this->createPerson($tenantA, 'Alice', 'Alpha');
        $partners = new PartnerModel();
        $idA      = $partners->insert([
            'person_id' => $personA,
            'type'      => 'customer',
            'code'      => 'C-A1',
        ]);

        $this->assertIsInt($idA);
        $rowA = $partners->find($idA);
        $this->assertSame($tenantA, $rowA['tenant_id']);
        $this->assertSame($personA, (int) $rowA['person_id']);
        $this->assertSame('customer', $rowA['type']);

        try {
            $personBForeign = $this->createPerson($tenantB, 'Injected', 'B');
            $partners->insert([
                'tenant_id' => $tenantB,
                'person_id' => $personBForeign,
                'type'      => 'customer',
            ]);
            $this->fail('Expected tenant mismatch exception.');
        } catch (TenantContextException $e) {
            $this->assertStringContainsString('Tenant mismatch', $e->getMessage());
        }

        Services::context()->setContext(null, $tenantB, $branchB);
        $personB = $this->createPerson($tenantB, 'Bob', 'Beta');
        $idB = (new PartnerModel())->insert([
            'person_id' => $personB,
            'type'      => 'customer',
            'code'      => 'C-B1',
        ]);

        Services::context()->setContext(null, $tenantA, $branchA);
        $visible = (new PartnerModel())->findAll();
        $this->assertCount(1, $visible);
        $this->assertSame($personA, (int) $visible[0]['person_id']);

        $model = new PartnerModel();
        $model->update($idB, ['code' => 'HACK']);
        $model->delete($idB);

        $rawB = $this->db->table('partners')->where('id', $idB)->get()->getRowArray();
        $this->assertSame('C-B1', $rawB['code']);
        $this->assertSame($tenantB, (int) $rawB['tenant_id']);

        $this->assertSame('C-B1', (new PartnerModel())->forTenant($tenantB)->find($idB)['code']);

        $model->update($idA, ['code' => 'C-A1X', 'tenant_id' => $tenantB]);
        $rawA = $this->db->table('partners')->where('id', $idA)->get()->getRowArray();
        $this->assertSame('C-A1X', $rawA['code']);
        $this->assertSame($tenantA, (int) $rawA['tenant_id']);
    }

    public function testTenantModelThrowsWhenContextIsMissing(): void
    {
        $this->expectException(TenantContextException::class);
        (new PartnerModel())->findAll();
    }

    public function testTenantModelInsertThrowsWhenTenantMismatch(): void
    {
        [$tenantA, $branchA] = $this->seedTenant('alpha', 'ALPHA');
        [$tenantB]           = $this->seedTenant('beta', 'BETA');
        Services::context()->setContext(null, $tenantA, $branchA);

        $personB = $this->createPerson($tenantB, 'Wrong', 'Tenant');
        $this->expectException(TenantContextException::class);
        (new PartnerModel())->insert([
            'tenant_id' => $tenantB,
            'person_id' => $personB,
            'type'      => 'customer',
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

        $model = new EmployeeBranchModel();
        $model->update($row1, ['permission_deltas' => ['-everything']]);
        $model->delete($row1);

        $unchanged = $this->db->table('employee_branches')->where('id', $row1)->get()->getRowArray();
        $this->assertSame('["+pos.sale.return"]', $unchanged['permission_deltas']);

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

        $this->db->table('people')->insert([
            'tenant_id'  => $tenantId,
            'first_name' => 'Staff',
            'last_name'  => 'User',
            'email'      => strtolower($email),
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $personId = (int) $this->db->insertID();

        $this->db->table('users')->insert([
            'tenant_id'       => $tenantId,
            'person_id'       => $personId,
            'email'           => strtolower($email),
            'password_hash'   => password_hash('Secret123!', PASSWORD_DEFAULT),
            'full_name'       => 'Staff User',
            'group_role'      => 'cashier',
            'is_root'         => 0,
            'status'          => 'active',
            'created_at'      => $now,
            'updated_at'      => $now,
        ]);

        $userId = (int) $this->db->insertID();

        $this->db->table('employees')->insert([
            'tenant_id'   => $tenantId,
            'person_id'   => $personId,
            'user_id'     => $userId,
            'group_role'  => 'cashier',
            'status'      => 'active',
            'created_at'  => $now,
            'updated_at'  => $now,
        ]);

        $employeeId = (int) $this->db->insertID();
        $this->employeeIds[$userId] = $employeeId;

        return $userId;
    }

    private function createPerson(int $tenantId, string $firstName, string $lastName): int
    {
        $now = date('Y-m-d H:i:s');
        $this->db->table('people')->insert([
            'tenant_id'  => $tenantId,
            'first_name' => $firstName,
            'last_name'  => $lastName,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return (int) $this->db->insertID();
    }
}
