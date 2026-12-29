<?php
declare(strict_types=1);
namespace App\Controllers;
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
}