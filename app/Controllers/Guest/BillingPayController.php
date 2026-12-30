<?php

declare(strict_types=1);

namespace App\Controllers\Guest;

use App\Controllers\BaseController;
use App\Exceptions\DomainException;
use Config\Services;

class BillingPayController extends BaseController
{
    public function show(string $token)
    {
        $order = Services::subscription()->findOrderByToken($token);
        if ($order === null) {
            return view('billing/pay', [
                'pageTitle' => 'Payment Link',
                'order' => null,
                'token' => $token,
                'invalid' => true,
            ]);
        }

        return view('billing/pay', [
            'pageTitle' => 'Complete Payment',
            'order' => $order,
            'token' => $token,
            'invalid' => false,
        ]);
    }

    public function submit(string $token)
    {
        $order = Services::subscription()->findOrderByToken($token);
        if ($order === null) {
            return redirect()->to(site_url('pay/' . $token))->with('error', 'Payment link is invalid or expired.');
        }

        $reference = (string) $this->request->getPost('reference');
        $note = (string) $this->request->getPost('note');

        try {
            Services::subscription()->submitManualPayment((int) $order['tenant_id'], (int) $order['id'], $reference, $note !== '' ? $note : null);
        } catch (DomainException $e) {
            return redirect()->to(site_url('pay/' . $token))->withInput()->with('error', $e->getMessage());
        }

        return redirect()->to(site_url('pay/' . $token))->with('success', 'Payment submitted for review. You can close this page.');
    }
}
