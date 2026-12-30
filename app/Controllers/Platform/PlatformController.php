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
        if (! is_array($tenant)) {
            return redirect()->back()->with('error', 'Tenant not found.');
        }

        $requested = trim((string) $this->request->getPost('status'));
        $current   = (string) ($tenant['status'] ?? '');

        if ($requested !== '') {
            if (! in_array($requested, ['active', 'suspended'], true)) {
                return redirect()->back()->with('error', 'Invalid tenant status.');
            }
            $new = $requested;
        } else {
            // Backward-compatible toggle: pending/suspended -> active, active -> suspended.
            $new = $current === 'active' ? 'suspended' : 'active';
        }

        (new TenantModel())->update($id, ['status' => $new]);

        if ($new === 'active') {
            Services::subscription()->startTrial($id);
        }

        $message = match ($new) {
            'active'    => $current === 'pending' ? 'Tenant registration approved.' : 'Tenant activated.',
            'suspended' => 'Tenant suspended.',
            default     => "Tenant status set to {$new}.",
        };

        return redirect()->back()->with('success', $message);
    }

    public function setPlan(int $id)
    {
        authorize('platform.tenant.update');
        $tenant = (new TenantModel())->find($id);
        if (!$tenant) {
            return redirect()->back()->with('error', 'Tenant not found.');
        }
        $planCode = strtolower(trim((string) $this->request->getPost('plan_code')));
        $branchLimit = (int) $this->request->getPost('branch_limit');
        $staffLimit = (int) $this->request->getPost('staff_limit');
        $expires = trim((string) $this->request->getPost('expires_at'));
        $modules = (array) $this->request->getPost('modules');

        $catalog = $planCode !== '' ? Services::subscription()->findPlanByCode($planCode) : null;
        $days = is_array($catalog) ? max(1, (int) ($catalog['billing_period_days'] ?? 30)) : 30;

        (new \App\Models\TenantSubscriptionModel())->forTenant($id)->insert([
            'tenant_id' => $id,
            'plan_code' => $planCode !== '' ? $planCode : 'basic',
            'status' => 'active',
            'starts_at' => date('Y-m-d H:i:s'),
            'expires_at' => $expires !== '' ? $expires : date('Y-m-d H:i:s', strtotime('+' . $days . ' days')),
            'branch_limit' => $branchLimit > 0 ? $branchLimit : (int) ($catalog['branch_limit'] ?? 1),
            'staff_limit' => $staffLimit > 0 ? $staffLimit : (int) ($catalog['staff_limit'] ?? 5),
            'enabled_modules' => $modules !== [] ? $modules : (is_array($catalog['enabled_modules'] ?? null) ? $catalog['enabled_modules'] : ['inventory', 'accounting', 'repair', 'pos']),
        ]);

        return redirect()->back()->with('success', 'Plan updated.');
    }

    public function createBillingOrder(int $id)
    {
        authorize('platform.tenant.update');
        $tenant = (new TenantModel())->find($id);
        if (! is_array($tenant)) {
            return redirect()->back()->with('error', 'Tenant not found.');
        }

        $planCode = (string) $this->request->getPost('plan_code');
        $intent = (string) $this->request->getPost('intent');
        $reviewerId = (int) (session('auth_user_id') ?? 0);

        try {
            $order = Services::subscription()->createCheckoutOrder($id, $planCode, $reviewerId, $intent !== '' ? $intent : 'renew');
            $token = (string) ($order['_payment_token'] ?? '');
            $url = $token !== '' ? Services::subscription()->publicPayUrl($order, $token) : null;
        } catch (\App\Exceptions\DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->to(site_url('billing'))->with('success', 'Billing order created. Secure pay link: ' . ($url ?? ''));
    }
}