<?php

declare(strict_types=1);

use App\Exceptions\TenantContextException;
use App\Models\BranchModel;
use App\Models\TenantModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use Config\Services;

/**
 * @internal
 */
final class Phase1SequenceServiceTest extends CIUnitTestCase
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

    public function testSequencesAreUniqueAndScopedByBranchDocTypeAndPeriod(): void
    {
        $tenantId  = $this->createTenant();
        $mainId    = $this->createBranch($tenantId, 'HQ', 'Head Office', true);
        $branchId  = $this->createBranch($tenantId, 'bkk01', 'Bangkok');
        $date      = new DateTimeImmutable('2026-12-29 10:00:00');
        $nextMonth = new DateTimeImmutable('2027-01-02 10:00:00');

        Services::context()->setContext(null, $tenantId, $mainId);
        $sequence = Services::sequence();

        $this->assertSame('HQ-REPAIR-202612-0001', $sequence->next('repair', null, null, $date));
        $this->assertSame('HQ-REPAIR-202612-0002', $sequence->next('repair', null, null, $date));
        $this->assertSame('HQ-POS-202612-0001', $sequence->next('pos', null, null, $date));
        $this->assertSame('HQ-REPAIR-202701-0001', $sequence->next('repair', null, null, $nextMonth));

        Services::context()->setContext(null, $tenantId, $branchId);
        $this->assertSame('BKK01-REPAIR-202612-0001', Services::sequence()->next('repair', null, null, $date));
    }

    public function testConsecutiveAllocationsRemainCollisionFree(): void
    {
        $tenantId = $this->createTenant();
        $branchId = $this->createBranch($tenantId, 'HQ', 'Head Office', true);
        $date     = new DateTimeImmutable('2026-12-29 10:00:00');

        Services::context()->setContext(null, $tenantId, $branchId);

        $numbers = [];
        for ($i = 0; $i < 60; $i++) {
            $numbers[] = Services::sequence()->next('repair', null, null, $date);
        }

        $this->assertCount(60, array_unique($numbers));
        $this->assertSame('HQ-REPAIR-202612-0001', $numbers[0]);
        $this->assertSame('HQ-REPAIR-202612-0060', $numbers[59]);

        $row = $this->db->table('branch_sequences')
            ->where('tenant_id', $tenantId)
            ->where('branch_id', $branchId)
            ->where('doc_type', 'repair')
            ->where('period_key', '202612')
            ->get()
            ->getRowArray();

        $this->assertSame(60, (int) $row['last_seq']);
    }

    public function testSequenceAllocationRollsBackWithOuterTransaction(): void
    {
        $tenantId = $this->createTenant();
        $branchId = $this->createBranch($tenantId, 'HQ', 'Head Office', true);
        $date     = new DateTimeImmutable('2026-12-29 10:00:00');
        Services::context()->setContext(null, $tenantId, $branchId);

        $this->assertSame('HQ-REPAIR-202612-0001', Services::sequence()->next('repair', null, null, $date));

        $db = db_connect();
        $db->transException(true)->transStart();
        $this->assertSame('HQ-REPAIR-202612-0002', Services::sequence()->next('repair', null, null, $date));
        $db->transRollback();

        $this->assertSame('HQ-REPAIR-202612-0002', Services::sequence()->next('repair', null, null, $date));
    }

    public function testSequenceRejectsBranchFromAnotherTenant(): void
    {
        $tenantA = $this->createTenant('alpha');
        $tenantB = $this->createTenant('beta');
        $branchB = $this->createBranch($tenantB, 'B1', 'B Branch', true);

        Services::context()->setContext(null, $tenantA, $branchB);

        $this->expectException(TenantContextException::class);
        Services::sequence()->next('repair');
    }

    private function createTenant(string $slug = 'acme'): int
    {
        $id = (new TenantModel())->insert([
            'name'   => ucfirst($slug) . ' Shop',
            'slug'   => $slug,
            'status' => 'active',
        ]);
        $this->assertIsInt($id);

        return $id;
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
}
