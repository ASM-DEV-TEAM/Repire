<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\SubscriptionOrderModel;
use App\Models\SubscriptionPlanModel;
use App\Models\TenantSubscriptionModel;
use App\Services\PlatformBootstrapService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Services;

/**
 * @internal
 */
final class SubscriptionFlowTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $namespace = null;

    protected function setUp(): void
    {
        parent::setUp();
        Services::context()->clear();
        $this->seedPlans();
    }

    protected function tearDown(): void
    {
        Services::context()->clear();
        parent::tearDown();
    }

    public function testRegistrationCreatesTrialSubscription(): void
    {
        $result = Services::tenantRegistration()->register([
            'shop_name' => 'Trial Shop',
            'owner_name' => 'Owner Trial',
            'email' => 'trial-owner@repire.test',
            'password' => 'Secret123!',
            'password_confirm' => 'Secret123!',
        ]);

        $tenantId = (int) $result['tenant']['id'];
        $sub = (new TenantSubscriptionModel())->forTenant($tenantId)->orderBy('id', 'DESC')->first();

        $this->assertIsArray($sub);
        $this->assertSame('free', $sub['plan_code']);
        $this->assertSame('trialing', $sub['status']);
        $this->assertNotEmpty($sub['expires_at']);
        $this->assertTrue(Services::subscription()->isTrial($tenantId));
        $this->assertFalse(Services::subscription()->isReadOnly($tenantId));
    }

    public function testExpiredTenantCanStillPostSubscriptionCheckout(): void
    {
        $ownerId = $this->registerOwner('Expired Shop', 'expired-owner@repire.test');
        $user = (new \App\Models\UserModel())->find($ownerId);
        $tenantId = (int) $user['tenant_id'];

        // Force-expire subscription.
        $sub = (new TenantSubscriptionModel())->forTenant($tenantId)->orderBy('id', 'DESC')->first();
        $this->assertIsArray($sub);
        (new TenantSubscriptionModel())->forTenant($tenantId)->update((int) $sub['id'], [
            'expires_at' => date('Y-m-d H:i:s', strtotime('-10 days')),
        ]);

        $this->assertTrue(Services::subscription()->isReadOnly($tenantId));

        $result = $this->withSession(['auth_user_id' => $ownerId])
            ->post('subscription/checkout', [
                csrf_token() => csrf_hash(),
                'plan_code' => 'starter',
                'intent' => 'renew',
            ]);

        $result->assertRedirect();
        $order = (new SubscriptionOrderModel())->forTenant($tenantId)->orderBy('id', 'DESC')->first();
        $this->assertIsArray($order);
        $this->assertSame('starter', $order['plan_code']);
        $this->assertSame('pending_payment', $order['status']);
    }

    public function testManualPaymentConfirmActivatesSubscription(): void
    {
        $ownerId = $this->registerOwner('Paid Shop', 'paid-owner@repire.test');
        $user = (new \App\Models\UserModel())->find($ownerId);
        $tenantId = (int) $user['tenant_id'];

        $order = Services::subscription()->createCheckoutOrder($tenantId, 'pro', $ownerId, 'upgrade');
        $this->assertSame('pending_payment', $order['status']);

        Services::subscription()->submitManualPayment($tenantId, (int) $order['id'], 'TXN123', 'bank transfer');

        $root = (new PlatformBootstrapService())->createRootSuperAdmin('Root', 'root-billing@repire.test', 'Secret123!');
        Services::subscription()->confirmOrder((int) $order['id'], (int) $root['id']);

        $active = Services::subscription()->activeSubscription($tenantId);
        $this->assertIsArray($active);
        $this->assertSame('pro', $active['plan_code']);
        $this->assertSame('active', $active['status']);
        $this->assertSame(5, (int) $active['branch_limit']);
        $this->assertSame(25, (int) $active['staff_limit']);

        $confirmedOrder = (new SubscriptionOrderModel())->forTenant($tenantId)->find((int) $order['id']);
        $this->assertIsArray($confirmedOrder);
        $this->assertSame('paid', $confirmedOrder['status']);
    }

    public function testPublicPayTokenFindsOrder(): void
    {
        $ownerId = $this->registerOwner('Token Shop', 'token-owner@repire.test');
        $user = (new \App\Models\UserModel())->find($ownerId);
        $tenantId = (int) $user['tenant_id'];

        $order = Services::subscription()->createCheckoutOrder($tenantId, 'starter', $ownerId, 'renew');
        $token = (string) ($order['_payment_token'] ?? '');
        $this->assertNotSame('', $token);

        $found = Services::subscription()->findOrderByToken($token);
        $this->assertIsArray($found);
        $this->assertSame((int) $order['id'], (int) $found['id']);
    }

    private function registerOwner(string $shopName, string $email): int
    {
        $result = Services::tenantRegistration()->register([
            'shop_name' => $shopName,
            'owner_name' => 'Owner',
            'email' => $email,
            'password' => 'Secret123!',
            'password_confirm' => 'Secret123!',
        ]);

        return (int) $result['user']['id'];
    }

    private function seedPlans(): void
    {
        $model = new SubscriptionPlanModel();
        foreach ([
            ['code' => 'free', 'name' => 'Free Trial', 'description' => 'Trial', 'branch_limit' => 1, 'staff_limit' => 5, 'enabled_modules' => ['pos', 'inventory'], 'price_cents' => 0, 'billing_period_days' => 14, 'is_active' => 1],
            ['code' => 'starter', 'name' => 'Starter', 'description' => 'Starter', 'branch_limit' => 1, 'staff_limit' => 5, 'enabled_modules' => ['pos', 'inventory'], 'price_cents' => 49900, 'billing_period_days' => 30, 'is_active' => 1],
            ['code' => 'pro', 'name' => 'Pro', 'description' => 'Pro', 'branch_limit' => 5, 'staff_limit' => 25, 'enabled_modules' => ['pos', 'inventory', 'repair', 'accounting'], 'price_cents' => 199900, 'billing_period_days' => 30, 'is_active' => 1],
        ] as $plan) {
            if ($model->where('code', $plan['code'])->first() === null) {
                $model->insert($plan);
            }
        }
    }
}
