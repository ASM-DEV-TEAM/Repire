<?php

declare(strict_types=1);

namespace App\Controllers\Tenant;

use App\Controllers\BaseController;
use App\Exceptions\DomainException;
use Config\Services;

class TenantSubscriptionController extends BaseController
{
    public function index()
    {
        authorize('settings.view');
        $tenantId = Services::context()->requireTenantId();
        $subscriptionService = Services::subscription();
        $sub = $subscriptionService->activeSubscription($tenantId);

        return view('tenant/subscription', array_merge($this->adminContextData(), [
            'pageTitle'    => 'Subscription & Usage',
            'subscription' => $sub,
            'latest'       => $subscriptionService->latestSubscription($tenantId),
            'branchLimit'  => $subscriptionService->branchLimit($tenantId),
            'staffLimit'   => $subscriptionService->staffLimit($tenantId),
            'features'     => $subscriptionService->enabledFeatures($tenantId),
            'expired'      => $subscriptionService->isExpired($tenantId),
            'isTrial'      => $subscriptionService->isTrial($tenantId),
            'daysRemaining'=> $subscriptionService->daysRemaining($tenantId),
            'gracePeriod'  => $subscriptionService->isGracePeriod($tenantId),
            'readOnly'     => $subscriptionService->isReadOnly($tenantId),
            'plans'        => $subscriptionService->availablePlans(true),
            'orders'       => $subscriptionService->listOrdersForTenant($tenantId, 10),
        ]));
    }

    public function checkout()
    {
        authorize('settings.update');
        $tenantId = Services::context()->requireTenantId();
        $userId = (int) (session('auth_user_id') ?? 0);
        $planCode = (string) $this->request->getPost('plan_code');
        $intent = (string) $this->request->getPost('intent');

        try {
            $order = Services::subscription()->createCheckoutOrder($tenantId, $planCode, $userId, $intent);
        } catch (DomainException $e) {
            return redirect()->to(site_url('subscription'))->with('error', $e->getMessage());
        }

        return redirect()->to(site_url('subscription/orders/' . $order['id']))
            ->with('success', 'Order created. Please complete payment.')
            ->with('payment_token', (string) ($order['_payment_token'] ?? ''));
    }

    public function order(int $id)
    {
        authorize('settings.view');
        $tenantId = Services::context()->requireTenantId();
        $order = Services::subscription()->findOrderForTenant($tenantId, $id);
        if ($order === null) {
            return redirect()->to(site_url('subscription'))->with('error', 'Order not found.');
        }

        $token = session('payment_token');
        $payUrl = is_string($token) && $token !== '' ? Services::subscription()->publicPayUrl($order, $token) : null;

        return view('tenant/subscription_order', array_merge($this->adminContextData(), [
            'pageTitle' => 'Subscription Order',
            'order' => $order,
            'payUrl' => $payUrl,
        ]));
    }

    public function submitPayment(int $id)
    {
        authorize('settings.update');
        $tenantId = Services::context()->requireTenantId();
        $reference = (string) $this->request->getPost('reference');
        $note = (string) $this->request->getPost('note');

        try {
            Services::subscription()->submitManualPayment($tenantId, $id, $reference, $note !== '' ? $note : null);
        } catch (DomainException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->to(site_url('subscription/orders/' . $id))->with('success', 'Payment submitted for review.');
    }
}
