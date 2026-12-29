<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Models\SupplierModel;
use Config\Services;

class SupplierController extends BaseController
{
    public function index()
    {
        authorize('people.supplier.view');
        $tenantId = Services::context()->requireTenantId();
        $suppliers = (new SupplierModel())->forTenant($tenantId)->orderBy('name', 'ASC')->findAll();
        return view('suppliers/index', array_merge($this->adminContextData(), [
            'pageTitle' => 'Suppliers',
            'suppliers' => $suppliers,
        ]));
    }

    public function create()
    {
        authorize('people.supplier.create');
        $tenantId = Services::context()->requireTenantId();
        (new SupplierModel())->forTenant($tenantId)->insert([
            'code' => 'S-' . uniqid(),
            'company_name' => (string) $this->request->getPost('name'),
            'phone' => (string) $this->request->getPost('phone'),
            'email' => (string) $this->request->getPost('email'),
            'tax_id' => (string) $this->request->getPost('tax_id'),
        ]);
        return redirect()->to(site_url('app/suppliers'))->with('success', 'Supplier created.');
    }
}