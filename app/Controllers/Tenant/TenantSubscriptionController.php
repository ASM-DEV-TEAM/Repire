<?php
declare(strict_types=1);
namespace App\Controllers\Tenant;

use App\Controllers\BaseController;
use Config\Services;

class TenantSubscriptionController extends BaseController
{
    public function index()
    {
        authorize('settings.view');
        $tenantId = Services::context()->requireTenantId();
        $sub = Services::subscription()->activeSubscription($tenantId);
        return view('tenant/subscription', array_merge($this->adminContextData(), [
            'pageTitle' => 'Subscription & Usage',
            'subscription' => $sub,
            'branchLimit' => Services::subscription()->branchLimit($tenantId),
            'staffLimit' => Services::subscription()->staffLimit($tenantId),
            'modules' => Services::subscription()->enabledModules($tenantId),
            'expired' => Services::subscription()->isExpired($tenantId),
        ]));
    }
}