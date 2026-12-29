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

        $tenant = new TenantRegistrationService();
        $tenant->register([
            'shop_name' => 'Demo Repair Shop',
            'owner_name' => 'Demo Owner',
            'email' => 'owner@demo.test',
            'password' => 'Secret123!',
            'password_confirm' => 'Secret123!',
        ]);
    }
}