<?php

declare(strict_types=1);

namespace App\Database\Seeds;

use App\Models\EmployeeModel;
use App\Models\PersonModel;
use App\Models\SubscriptionPlanModel;
use App\Models\TenantSubscriptionModel;
use App\Models\UserModel;
use App\Services\PlatformBootstrapService;
use App\Services\TenantRegistrationService;
use CodeIgniter\Database\Seeder;
use Throwable;

/**
 * Dev seed (2026-12): plans + root admin + demo tenant.
 * Run: php spark db:seed DevSeeder
 */
final class DevSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedPlans();
        $this->seedRootAdmin();
        $tenantId = $this->seedDemoTenant();
        if ($tenantId !== null) {
            $this->seedTenantSubscription($tenantId, 'pro');
        }
        $this->backfillEmployees();
    }

    private function seedPlans(): void
    {
        $model = new SubscriptionPlanModel();
        $plans = [
            [
                'code' => 'free',
                'name' => 'Free Trial',
                'description' => 'Same as Starter for 14-day trial',
                'branch_limit' => 1,
                'staff_limit' => 5,
                'enabled_modules' => ['pos', 'inventory'],
                'price_cents' => 0,
                'billing_period_days' => 14,
                'is_active' => 1,
            ],
            [
                'code' => 'starter',
                'name' => 'Starter',
                'description' => '1 branch, basic POS + Inventory',
                'branch_limit' => 1,
                'staff_limit' => 5,
                'enabled_modules' => ['pos', 'inventory'],
                'price_cents' => 49900,
                'billing_period_days' => 30,
                'is_active' => 1,
            ],
            [
                'code' => 'pro',
                'name' => 'Pro',
                'description' => 'Multi-branch, Repair + Accounting',
                'branch_limit' => 5,
                'staff_limit' => 25,
                'enabled_modules' => ['pos', 'inventory', 'repair', 'accounting'],
                'price_cents' => 199900,
                'billing_period_days' => 30,
                'is_active' => 1,
            ],
            [
                'code' => 'enterprise',
                'name' => 'Enterprise',
                'description' => 'Unlimited branches/staff, all modules',
                'branch_limit' => 999,
                'staff_limit' => 999,
                'enabled_modules' => ['pos', 'inventory', 'repair', 'accounting'],
                'price_cents' => 499900,
                'billing_period_days' => 30,
                'is_active' => 1,
            ],
        ];

        foreach ($plans as $plan) {
            $existing = $model->where('code', $plan['code'])->first();
            if ($existing === null) {
                $model->insert($plan);
            }
        }
    }

    private function seedRootAdmin(): void
    {
        $bootstrap = new PlatformBootstrapService();
        if ($bootstrap->rootExists()) {
            return;
        }

        try {
            $bootstrap->createRootSuperAdmin('Root Admin', 'root@repire.test', 'Secret123!');
        } catch (Throwable) {
            // Keep seeder idempotent when another root/admin seed already exists.
        }
    }

    private function seedDemoTenant(): ?int
    {
        $email = 'owner@demo.test';
        $existing = (new UserModel())->findByEmail($email);
        if (is_array($existing) && isset($existing['tenant_id'])) {
            return (int) $existing['tenant_id'];
        }

        try {
            $result = (new TenantRegistrationService())->register([
                'shop_name' => 'Demo Repair Shop',
                'owner_name' => 'Demo Owner',
                'email' => $email,
                'password' => 'Secret123!',
                'password_confirm' => 'Secret123!',
            ]);
        } catch (Throwable) {
            $user = (new UserModel())->findByEmail($email);
            return is_array($user) && isset($user['tenant_id']) ? (int) $user['tenant_id'] : null;
        }

        $tenantId = (int) ($result['tenant']['id'] ?? 0);
        return $tenantId > 0 ? $tenantId : null;
    }

    private function seedTenantSubscription(int $tenantId, string $planCode): void
    {
        $subModel = new TenantSubscriptionModel();
        $existing = $subModel->forTenant($tenantId)->first();
        if (is_array($existing)) {
            return;
        }

        $plan = (new SubscriptionPlanModel())->where('code', $planCode)->first();
        $now = date('Y-m-d H:i:s');
        $days = is_array($plan) ? max(1, (int) ($plan['billing_period_days'] ?? 30)) : 30;

        $subModel->forTenant($tenantId)->insert([
            'tenant_id' => $tenantId,
            'plan_code' => $planCode,
            'status' => 'active',
            'starts_at' => $now,
            'expires_at' => date('Y-m-d H:i:s', strtotime('+' . $days . ' days')),
            'branch_limit' => is_array($plan) ? (int) ($plan['branch_limit'] ?? 1) : 1,
            'staff_limit' => is_array($plan) ? (int) ($plan['staff_limit'] ?? 5) : 5,
            'enabled_modules' => is_array($plan) ? ($plan['enabled_modules'] ?? []) : [],
        ]);
    }

    private function backfillEmployees(): void
    {
        $tenantUsers = $this->db->table('users')
            ->where('tenant_id IS NOT NULL', null, false)
            ->get()->getResultArray();

        foreach ($tenantUsers as $u) {
            $tenantId = (int) ($u['tenant_id'] ?? 0);
            $userId = (int) ($u['id'] ?? 0);
            if ($tenantId <= 0 || $userId <= 0) {
                continue;
            }

            $existing = $this->db->table('employees')->where('user_id', $userId)->get()->getRowArray();
            if (is_array($existing)) {
                continue;
            }

            $personId = (int) ($u['person_id'] ?? 0);
            if ($personId <= 0) {
                $name = trim((string) ($u['full_name'] ?? ''));
                $parts = preg_split('/\s+/', $name, 2) ?: [];
                $first = trim((string) ($parts[0] ?? 'User'));
                $last = trim((string) ($parts[1] ?? ''));
                $personId = (new PersonModel())->forTenant($tenantId)->insert([
                    'first_name' => $first !== '' ? $first : 'User',
                    'last_name' => $last,
                    'phone' => $u['phone'] ?? null,
                    'email' => $u['email'] ?? null,
                ]);
                if (! is_int($personId) || $personId <= 0) {
                    continue;
                }
                $this->db->table('users')->where('id', $userId)->update(['person_id' => $personId]);
            }

            (new EmployeeModel())->forTenant($tenantId)->insert([
                'person_id' => $personId,
                'user_id' => $userId,
                'group_role' => (string) ($u['group_role'] ?? 'staff'),
                'status' => (string) ($u['status'] ?? 'active'),
            ]);
        }
    }
}
