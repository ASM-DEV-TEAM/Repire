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
        $subscriptionService = Services::subscription();

        return view('tenant/subscription', array_merge($this->adminContextData(), [
            'pageTitle'    => 'Subscription & Usage',
            'subscription' => $sub,
            'branchLimit'  => $subscriptionService->branchLimit($tenantId),
            'staffLimit'   => $subscriptionService->staffLimit($tenantId),
            'features'     => $subscriptionService->enabledFeatures($tenantId),
            'expired'      => $subscriptionService->isExpired($tenantId),
        ]));
    }
}