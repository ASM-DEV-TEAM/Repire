<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Models\BranchModel;
use Config\Services;

class BranchController extends BaseController
{
    public function index()
    {
        authorize('branch.shop.view');
        $tenantId = Services::context()->requireTenantId();
        $branches = (new BranchModel())->forTenant($tenantId)->orderBy('is_main', 'DESC')->orderBy('name', 'ASC')->findAll();
        return view('branches/index', array_merge($this->adminContextData(), [
            'pageTitle' => 'Branches',
            'branches' => $branches,
        ]));
    }

    public function create()
    {
        authorize('branch.shop.create');
        $tenantId = Services::context()->requireTenantId();
        if (! Services::subscription()->canAddBranch($tenantId)) {
            return redirect()->to(site_url('app/branches'))->with('error', 'Branch limit reached for your plan.');
        }
        (new BranchModel())->forTenant($tenantId)->insert([
            'code' => (string) $this->request->getPost('code'),
            'name' => (string) $this->request->getPost('name'),
            'phone' => (string) $this->request->getPost('phone'),
            'address' => (string) $this->request->getPost('address'),
            'is_main' => 0,
            'is_active' => 1,
        ]);
        return redirect()->to(site_url('app/branches'))->with('success', 'Branch created.');
    }
}
