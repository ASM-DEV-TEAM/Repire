<?php
declare(strict_types=1);
namespace App\Database\Seeds;
use App\Models\SubscriptionPlanModel;
use CodeIgniter\Database\Seeder;

class SubscriptionPlanSeeder extends Seeder
{
    public function run(): void
    {
        $model = new SubscriptionPlanModel();
        $plans = [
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
}