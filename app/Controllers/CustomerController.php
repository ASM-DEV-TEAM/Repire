<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Models\CustomerModel;
use Config\Services;

class CustomerController extends BaseController
{
    public function index()
    {
        authorize('people.customer.view');
        $tenantId = Services::context()->requireTenantId();
        $q = (string) $this->request->getGet('q');
        $model = (new CustomerModel())->forTenant($tenantId);
        if ($q !== '') {
            $model->groupStart()->like('name', $q)->orLike('phone', $q)->orLike('tax_id', $q)->groupEnd();
        }
        $customers = $model->orderBy('name', 'ASC')->findAll();
        return view('customers/index', array_merge($this->adminContextData(), [
            'pageTitle' => 'Customers',
            'customers' => $customers,
            'q' => $q,
        ]));
    }

    public function create()
    {
        authorize('people.customer.create');
        $tenantId = Services::context()->requireTenantId();
        (new CustomerModel())->forTenant($tenantId)->insert([
            'code' => 'C-' . uniqid(),
            'full_name' => (string) $this->request->getPost('name'),
            'phone' => (string) $this->request->getPost('phone'),
            'email' => (string) $this->request->getPost('email'),
            'tax_id' => (string) $this->request->getPost('tax_id'),
        ]);
        return redirect()->to(site_url('app/customers'))->with('success', 'Customer created.');
    }
}