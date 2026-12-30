<?php

declare(strict_types=1);

namespace App\Controllers\Platform;

use App\Controllers\BaseController;
use App\Exceptions\DomainException;
use Config\Services;

class PlatformBillingController extends BaseController
{
    public function index()
    {
        authorize('platform.plan.view');

        return view('platform/billing', array_merge($this->adminContextData(), [
            'pageTitle' => 'Subscription Billing',
            'orders' => Services::subscription()->listPendingOrders(),
        ]));
    }

    public function confirm(int $id)
    {
        authorize('platform.plan.update');
        $reviewerId = (int) (session('auth_user_id') ?? 0);

        try {
            Services::subscription()->confirmOrder($id, $reviewerId);
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->to(site_url('billing'))->with('success', 'Order confirmed and subscription activated.');
    }

    public function reject(int $id)
    {
        authorize('platform.plan.update');
        $reviewerId = (int) (session('auth_user_id') ?? 0);
        $note = (string) $this->request->getPost('note');

        try {
            Services::subscription()->rejectOrder($id, $reviewerId, $note !== '' ? $note : null);
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->to(site_url('billing'))->with('success', 'Order rejected.');
    }

    public function link(int $id)
    {
        authorize('platform.plan.update');

        try {
            $result = Services::subscription()->rotatePaymentToken($id);
            $url = Services::subscription()->publicPayUrl($result['order'], $result['token']);
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->to(site_url('billing'))->with('success', 'Secure payment link: ' . ($url ?? ''));
    }
}
