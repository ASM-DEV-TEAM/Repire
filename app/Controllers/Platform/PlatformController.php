<?php
declare(strict_types=1);
namespace App\Controllers\Platform;

use App\Controllers\BaseController;
use App\Models\TenantModel;
use Config\Services;

class PlatformController extends BaseController
{
    public function index()
    {
        authorize('platform.tenant.view');
        $tenants = (new TenantModel())->orderBy('name', 'ASC')->findAll();
        return view('platform/tenants', array_merge($this->adminContextData(), [
            'pageTitle' => 'Platform Tenants',
            'tenants' => $tenants,
        ]));
    }

    public function toggleStatus(int $id)
    {
        authorize('platform.tenant.update');
        $tenant = (new TenantModel())->find($id);
        if (!$tenant) {
            return redirect()->back()->with('error', 'Tenant not found.');
        }
        $new = ($tenant['status'] === 'active') ? 'suspended' : 'active';
        (new TenantModel())->update($id, ['status' => $new]);
        return redirect()->back()->with('success', "Tenant status set to {$new}.");
    }

    public function setPlan(int $id)
    {
        authorize('platform.tenant.update');
        $tenant = (new TenantModel())->find($id);
        if (!$tenant) {
            return redirect()->back()->with('error', 'Tenant not found.');
        }
        $planCode = (string) $this->request->getPost('plan_code');
        $branchLimit = (int) $this->request->getPost('branch_limit');
        $staffLimit = (int) $this->request->getPost('staff_limit');
        $expires = (string) $this->request->getPost('expires_at');
        $modules = (array) $this->request->getPost('modules');

        (new \App\Models\TenantSubscriptionModel())->forTenant($id)->insert([
            'tenant_id' => $id,
            'plan_code' => $planCode !== '' ? $planCode : 'basic',
            'status' => 'active',
            'starts_at' => date('Y-m-d H:i:s'),
            'expires_at' => $expires !== '' ? $expires : date('Y-m-d H:i:s', strtotime('+30 days')),
            'branch_limit' => $branchLimit > 0 ? $branchLimit : 1,
            'staff_limit' => $staffLimit > 0 ? $staffLimit : 5,
            'enabled_modules' => $modules ?: ['inventory', 'accounting', 'repair', 'pos'],
        ]);

        return redirect()->back()->with('success', 'Plan updated.');
    }
}