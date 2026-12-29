<?php
declare(strict_types=1);
namespace App\Controllers\Platform;

use App\Controllers\BaseController;
use App\Models\SubscriptionPlanModel;
use Config\Services;

class PlatformPlanController extends BaseController
{
    public function index()
    {
        authorize('platform.plan.view');
        $plans = (new SubscriptionPlanModel())->orderBy('id', 'ASC')->findAll();
        return view('platform/plans', array_merge($this->adminContextData(), [
            'pageTitle' => 'Subscription Plans',
            'plans' => $plans,
        ]));
    }

    public function create()
    {
        authorize('platform.plan.create');
        (new SubscriptionPlanModel())->insert([
            'code' => (string) $this->request->getPost('code'),
            'name' => (string) $this->request->getPost('name'),
            'description' => (string) $this->request->getPost('description'),
            'branch_limit' => (int) $this->request->getPost('branch_limit'),
            'staff_limit' => (int) $this->request->getPost('staff_limit'),
            'enabled_modules' => (array) $this->request->getPost('modules'),
            'price_cents' => (int) $this->request->getPost('price_cents'),
            'billing_period_days' => (int) $this->request->getPost('billing_period_days'),
            'is_active' => 1,
        ]);
        return redirect()->to(site_url('plans'))->with('success', 'Plan created.');
    }

    public function update(int $id)
    {
        authorize('platform.plan.update');
        (new SubscriptionPlanModel())->update($id, [
            'name' => (string) $this->request->getPost('name'),
            'description' => (string) $this->request->getPost('description'),
            'branch_limit' => (int) $this->request->getPost('branch_limit'),
            'staff_limit' => (int) $this->request->getPost('staff_limit'),
            'enabled_modules' => (array) $this->request->getPost('modules'),
            'price_cents' => (int) $this->request->getPost('price_cents'),
            'billing_period_days' => (int) $this->request->getPost('billing_period_days'),
            'is_active' => $this->request->getPost('is_active') ? 1 : 0,
        ]);
        return redirect()->to(site_url('plans'))->with('success', 'Plan updated.');
    }

    public function delete(int $id)
    {
        authorize('platform.plan.delete');
        (new SubscriptionPlanModel())->delete($id);
        return redirect()->to(site_url('plans'))->with('success', 'Plan deleted.');
    }
}