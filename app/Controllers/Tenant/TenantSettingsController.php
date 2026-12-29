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
        $tenant = (new TenantModel())->find($tenantId);
        return view('tenant/settings', array_merge($this->adminContextData(), [
            'pageTitle' => 'Shop Settings',
            'tenant' => $tenant,
        ]));
    }

    public function update()
    {
        authorize('settings.update');
        $tenantId = Services::context()->requireTenantId();
        $payload = [
            'name' => (string) $this->request->getPost('name'),
            'currency_code' => (string) $this->request->getPost('currency_code'),
            'tax_rate_bps' => (int) $this->request->getPost('tax_rate_bps'),
            'settings_json' => ['receipt_footer' => (string) $this->request->getPost('receipt_footer')],
        ];
        (new TenantModel())->update($tenantId, $payload);
        return redirect()->to(site_url('settings'))->with('success', 'Settings updated.');
    }
}