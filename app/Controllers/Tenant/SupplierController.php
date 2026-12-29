<?php
declare(strict_types=1);

namespace App\Controllers\Tenant;

use App\Controllers\BaseController;

use App\Models\SupplierModel;
use Config\Services;

class SupplierController extends BaseController
{
    protected ?string $permissionPrefix = 'suppliers';

    public function index()
    {
        authorize('suppliers.view');
        $tenantId = Services::context()->requireTenantId();
        $suppliers = (new SupplierModel())->forTenant($tenantId)->orderBy('company_name', 'ASC')->findAll();
        return view('suppliers/index', array_merge($this->adminContextData(), [
            'pageTitle' => lang('Suppliers.title'),
            'suppliers' => $suppliers,
        ]));
    }

    public function create()
    {
        authorize('suppliers.create');
        return view('suppliers/form', array_merge($this->adminContextData(), [
            'pageTitle' => lang('Suppliers.create'),
            'supplier'  => null,
        ]));
    }

    public function store()
    {
        authorize('suppliers.create');
        $tenantId = Services::context()->requireTenantId();
        $name = trim((string) $this->request->getPost('company_name'));
        if ($name === '' || strlen($name) > 150) {
            return redirect()->back()->withInput()->with('error', 'Company name is required (max 150 chars).');
        }
        (new SupplierModel())->forTenant($tenantId)->insert([
            'company_name' => $name,
            'contact_name' => (string) $this->request->getPost('contact_name'),
            'phone'        => (string) $this->request->getPost('phone'),
            'email'        => (string) $this->request->getPost('email'),
            'tax_id'       => (string) $this->request->getPost('tax_id'),
            'address'      => (string) $this->request->getPost('address'),
        ]);
        return redirect()->to(site_url('suppliers'))->with('success', lang('Suppliers.messages.created'));
    }

    public function edit(int $id)
    {
        authorize('suppliers.update');
        $tenantId = Services::context()->requireTenantId();
        $supplier = (new SupplierModel())->forTenant($tenantId)->find($id);
        if (! is_array($supplier)) {
            return redirect()->to(site_url('suppliers'))->with('error', lang('Suppliers.messages.not_found'));
        }
        return view('suppliers/form', array_merge($this->adminContextData(), [
            'pageTitle' => lang('Suppliers.edit'),
            'supplier'  => $supplier,
        ]));
    }

    public function update(int $id)
    {
        authorize('suppliers.update');
        $tenantId = Services::context()->requireTenantId();
        $supplier = (new SupplierModel())->forTenant($tenantId)->find($id);
        if (! is_array($supplier)) {
            return redirect()->to(site_url('suppliers'))->with('error', lang('Suppliers.messages.not_found'));
        }
        $name = trim((string) $this->request->getPost('company_name'));
        if ($name === '' || strlen($name) > 150) {
            return redirect()->back()->withInput()->with('error', 'Company name is required (max 150 chars).');
        }
        (new SupplierModel())->forTenant($tenantId)->update($id, [
            'company_name' => $name,
            'contact_name' => (string) $this->request->getPost('contact_name'),
            'phone'        => (string) $this->request->getPost('phone'),
            'email'        => (string) $this->request->getPost('email'),
            'tax_id'       => (string) $this->request->getPost('tax_id'),
            'address'      => (string) $this->request->getPost('address'),
        ]);
        return redirect()->to(site_url('suppliers'))->with('success', lang('Suppliers.messages.updated'));
    }

    public function delete(int $id)
    {
        authorize('suppliers.delete');
        $tenantId = Services::context()->requireTenantId();
        $supplier = (new SupplierModel())->forTenant($tenantId)->find($id);
        if (! is_array($supplier)) {
            return redirect()->to(site_url('suppliers'))->with('error', lang('Suppliers.messages.not_found'));
        }
        (new SupplierModel())->forTenant($tenantId)->delete($id);
        return redirect()->to(site_url('suppliers'))->with('success', lang('Suppliers.messages.deleted'));
    }
}