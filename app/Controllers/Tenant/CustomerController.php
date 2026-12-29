<?php
declare(strict_types=1);

namespace App\Controllers\Tenant;

use App\Controllers\BaseController;

use App\Models\CustomerModel;
use Config\Services;

class CustomerController extends BaseController
{
    protected ?string $permissionPrefix = 'customers';

    public function index()
    {
        authorize('customers.view');
        $tenantId = Services::context()->requireTenantId();
        $q = (string) $this->request->getGet('q');
        $model = (new CustomerModel())->forTenant($tenantId);
        if ($q !== '') {
            $model->groupStart()->like('full_name', $q)->orLike('phone', $q)->orLike('tax_id', $q)->groupEnd();
        }
        $customers = $model->orderBy('full_name', 'ASC')->findAll();
        return view('customers/index', array_merge($this->adminContextData(), [
            'pageTitle' => lang('Customers.title'),
            'customers' => $customers,
            'q' => $q,
        ]));
    }

    public function create()
    {
        authorize('customers.create');
        return view('customers/form', array_merge($this->adminContextData(), [
            'pageTitle' => lang('Customers.create'),
            'customer'  => null,
        ]));
    }

    public function store()
    {
        authorize('customers.create');
        $tenantId = Services::context()->requireTenantId();
        $name = trim((string) $this->request->getPost('full_name'));
        if ($name === '' || strlen($name) > 150) {
            return redirect()->back()->withInput()->with('error', 'Name is required (max 150 chars).');
        }
        (new CustomerModel())->forTenant($tenantId)->insert([
            'code'      => 'C-' . uniqid(),
            'full_name' => $name,
            'phone'     => (string) $this->request->getPost('phone'),
            'email'     => (string) $this->request->getPost('email'),
            'tax_id'    => (string) $this->request->getPost('tax_id'),
            'address'   => (string) $this->request->getPost('address'),
            'notes'     => (string) $this->request->getPost('notes'),
        ]);
        return redirect()->to(site_url('customers'))->with('success', lang('Customers.messages.created'));
    }

    public function edit(int $id)
    {
        authorize('customers.update');
        $tenantId = Services::context()->requireTenantId();
        $customer = (new CustomerModel())->forTenant($tenantId)->find($id);
        if (! is_array($customer)) {
            return redirect()->to(site_url('customers'))->with('error', lang('Customers.messages.not_found'));
        }
        return view('customers/form', array_merge($this->adminContextData(), [
            'pageTitle' => lang('Customers.edit'),
            'customer'  => $customer,
        ]));
    }

    public function update(int $id)
    {
        authorize('customers.update');
        $tenantId = Services::context()->requireTenantId();
        $customer = (new CustomerModel())->forTenant($tenantId)->find($id);
        if (! is_array($customer)) {
            return redirect()->to(site_url('customers'))->with('error', lang('Customers.messages.not_found'));
        }
        $name = trim((string) $this->request->getPost('full_name'));
        if ($name === '' || strlen($name) > 150) {
            return redirect()->back()->withInput()->with('error', 'Name is required (max 150 chars).');
        }
        (new CustomerModel())->forTenant($tenantId)->update($id, [
            'full_name' => $name,
            'phone'     => (string) $this->request->getPost('phone'),
            'email'     => (string) $this->request->getPost('email'),
            'tax_id'    => (string) $this->request->getPost('tax_id'),
            'address'   => (string) $this->request->getPost('address'),
            'notes'     => (string) $this->request->getPost('notes'),
        ]);
        return redirect()->to(site_url('customers'))->with('success', lang('Customers.messages.updated'));
    }

    public function delete(int $id)
    {
        authorize('customers.delete');
        $tenantId = Services::context()->requireTenantId();
        $customer = (new CustomerModel())->forTenant($tenantId)->find($id);
        if (! is_array($customer)) {
            return redirect()->to(site_url('customers'))->with('error', lang('Customers.messages.not_found'));
        }
        (new CustomerModel())->forTenant($tenantId)->delete($id);
        return redirect()->to(site_url('customers'))->with('success', lang('Customers.messages.deleted'));
    }
}