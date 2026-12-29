<?php
declare(strict_types=1);
namespace App\Database\Seeds;
use App\Services\PlatformBootstrapService;
use App\Services\TenantRegistrationService;
use CodeIgniter\Database\Seeder;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $bootstrap = new PlatformBootstrapService();
        try {
            $bootstrap->createRootSuperAdmin('Root Admin', 'root@repire.test', 'Secret123!');
        } catch (\Throwable $e) {
            // already exists
        }

        $this->call('App\\Database\\Seeds\\SubscriptionPlanSeeder');

        $tenant = new TenantRegistrationService();
        $result = $tenant->register([
            'shop_name' => 'Demo Repair Shop',
            'owner_name' => 'Demo Owner',
            'email' => 'owner@demo.test',
            'password' => 'Secret123!',
            'password_confirm' => 'Secret123!',
        ]);

        $tenantId = (int) $result['tenant']['id'];
        (new \App\Models\TenantSubscriptionModel())->forTenant($tenantId)->insert([
            'tenant_id' => $tenantId,
            'plan_code' => 'pro',
            'status' => 'active',
            'starts_at' => date('Y-m-d H:i:s'),
            'expires_at' => date('Y-m-d H:i:s', strtotime('+30 days')),
            'branch_limit' => 5,
            'staff_limit' => 25,
            'enabled_modules' => ['pos', 'inventory', 'repair', 'accounting'],
        ]);
    }
}
