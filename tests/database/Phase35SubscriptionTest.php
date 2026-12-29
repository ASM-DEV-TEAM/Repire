<?php
declare(strict_types=1);
use App\Models\TenantSubscriptionModel;
use App\Services\SubscriptionService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use Config\Services;

final class Phase35SubscriptionTest extends CIUnitTestCase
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

    public function testExpiredSubscriptionDetected(): void
    {
        $tenantId = $this->createTenant();
        (new TenantSubscriptionModel())->forTenant($tenantId)->insert([
            'tenant_id' => $tenantId,
            'plan_code' => 'basic',
            'status' => 'active',
            'starts_at' => date('Y-m-d H:i:s', strtotime('-10 days')),
            'expires_at' => date('Y-m-d H:i:s', strtotime('-1 day')),
            'branch_limit' => 1,
            'staff_limit' => 2,
            'enabled_modules' => ['pos'],
        ]);
        Services::context()->setContext(null, $tenantId, 1);
        $svc = new SubscriptionService();
        $this->assertTrue($svc->isExpired($tenantId));
        $this->assertFalse($svc->featureEnabled('repair', $tenantId));
        $this->assertTrue($svc->featureEnabled('pos', $tenantId));
    }

    public function testLimitsEnforced(): void
    {
        $tenantId = $this->createTenant();
        (new TenantSubscriptionModel())->forTenant($tenantId)->insert([
            'tenant_id' => $tenantId,
            'plan_code' => 'basic',
            'status' => 'active',
            'starts_at' => date('Y-m-d H:i:s'),
            'expires_at' => date('Y-m-d H:i:s', strtotime('+30 days')),
            'branch_limit' => 1,
            'staff_limit' => 2,
            'enabled_modules' => ['pos'],
        ]);
        Services::context()->setContext(null, $tenantId, 1);
        $svc = new SubscriptionService();
        $this->assertSame(1, $svc->branchLimit($tenantId));
        $this->assertSame(2, $svc->staffLimit($tenantId));
    }

    private function createTenant(): int
    {
        $id = (new \App\Models\TenantModel())->insert([
            'name' => 'Sub Shop',
            'slug' => 'sub-' . uniqid(),
            'status' => 'active',
        ]);
        return (int) $id;
    }
}