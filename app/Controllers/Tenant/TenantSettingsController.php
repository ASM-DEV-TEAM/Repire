<?php

declare(strict_types=1);

namespace App\Controllers\Tenant;

use App\Controllers\BaseController;
use App\Models\TenantModel;
use Config\Services;

class TenantSettingsController extends BaseController
{
    public function index()
    {
        authorize('settings.view');
        $tenantId = Services::context()->requireTenantId();
        $tenant   = (new TenantModel())->find($tenantId);

        $legacySettings = is_array($tenant['settings_json'] ?? null) ? $tenant['settings_json'] : [];
        $receiptFooter  = (string) tenant_setting('App.receiptFooter', (string) ($legacySettings['receipt_footer'] ?? ''), $tenantId);

        return view('tenant/settings', array_merge($this->adminContextData(), [
            'pageTitle'        => 'Shop Settings',
            'tenant'           => $tenant,
            'receiptFooter'    => $receiptFooter,
            'cashShiftEnabled' => cash_shift_enabled($tenantId),
        ]));
    }

    public function update()
    {
        authorize('settings.update');
        $tenantId = Services::context()->requireTenantId();

        $payload = [
            'name'          => (string) $this->request->getPost('name'),
            'currency_code' => (string) $this->request->getPost('currency_code'),
            'tax_rate_bps'  => (int) $this->request->getPost('tax_rate_bps'),
        ];
        (new TenantModel())->update($tenantId, $payload);

        tenant_setting_set('App.receiptFooter', (string) $this->request->getPost('receipt_footer'), $tenantId);
        tenant_setting_set('Accounting.cashShiftEnabled', $this->request->getPost('cash_shift_enabled') === '1', $tenantId);

        return redirect()->to(site_url('settings'))->with('success', 'Settings updated.');
    }
}