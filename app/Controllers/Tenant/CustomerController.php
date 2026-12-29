<?php
declare(strict_types=1);

namespace App\Controllers\Tenant;

use App\Controllers\BaseController;
use App\Models\CustomerModel;
use App\Models\PersonModel;
use Config\Database;
use Config\Services;

class CustomerController extends BaseController
{
    protected ?string $permissionPrefix = 'customers';

    public function index()
    {
        authorize('customers.view');
        $tenantId = Services::context()->requireTenantId();
        $q = (string) $this->request->getGet('q');

        $builder = Database::connect()->table('customers')
            ->select('customers.*, people.first_name, people.last_name, people.phone, people.email, people.tax_id, people.address, people.notes')
            ->join('people', 'people.id = customers.person_id', 'left')
            ->where('customers.tenant_id', $tenantId);

        if ($q !== '') {
            $builder->groupStart()
                ->like('people.first_name', $q)
                ->orLike('people.last_name', $q)
                ->orLike('people.phone', $q)
                ->orLike('people.tax_id', $q)
                ->orLike('people.email', $q)
                ->groupEnd();
        }

        $customers = $builder->orderBy('people.first_name', 'ASC')->orderBy('people.last_name', 'ASC')->get()->getResultArray();
        foreach ($customers as $i => $row) {
            $customers[$i]['full_name'] = PersonModel::displayName($row);
        }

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
        [$firstName, $lastName] = $this->nameParts();
        if ($firstName === '') {
            return redirect()->back()->withInput()->with('error', 'First name is required (max 100 chars).');
        }

        $db = Database::connect();
        $db->transException(true)->transStart();
        try {
            $personId = (new PersonModel())->forTenant($tenantId)->insert($this->personPayload($firstName, $lastName));
            if (! is_int($personId) || $personId <= 0) {
                throw new \RuntimeException('person');
            }
            $customerId = (new CustomerModel())->forTenant($tenantId)->insert([
                'person_id'  => $personId,
                'code'       => 'C-' . uniqid(),
                'is_walk_in' => 0,
            ]);
            if (! is_int($customerId) || $customerId <= 0) {
                throw new \RuntimeException('customer');
            }
            $db->transComplete();
        } catch (\Throwable $e) {
            $db->transRollback();
            return redirect()->back()->withInput()->with('error', 'Unable to create customer.');
        }

        return redirect()->to(site_url('customers'))->with('success', lang('Customers.messages.created'));
    }

    public function edit(int $id)
    {
        authorize('customers.update');
        $tenantId = Services::context()->requireTenantId();
        $customer = $this->findRow($tenantId, $id);
        if ($customer === null) {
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
        $customer = $this->findRow($tenantId, $id);
        if ($customer === null) {
            return redirect()->to(site_url('customers'))->with('error', lang('Customers.messages.not_found'));
        }
        [$firstName, $lastName] = $this->nameParts();
        if ($firstName === '') {
            return redirect()->back()->withInput()->with('error', 'First name is required (max 100 chars).');
        }

        (new PersonModel())->forTenant($tenantId)->update((int) $customer['person_id'], $this->personPayload($firstName, $lastName));
        return redirect()->to(site_url('customers'))->with('success', lang('Customers.messages.updated'));
    }

    public function delete(int $id)
    {
        authorize('customers.delete');
        $tenantId = Services::context()->requireTenantId();
        $customer = $this->findRow($tenantId, $id);
        if ($customer === null) {
            return redirect()->to(site_url('customers'))->with('error', lang('Customers.messages.not_found'));
        }

        $db = Database::connect();
        $db->transException(true)->transStart();
        try {
            (new CustomerModel())->forTenant($tenantId)->delete($id);
            (new PersonModel())->forTenant($tenantId)->delete((int) $customer['person_id']);
            $db->transComplete();
        } catch (\Throwable $e) {
            $db->transRollback();
            return redirect()->to(site_url('customers'))->with('error', 'Unable to delete customer.');
        }

        return redirect()->to(site_url('customers'))->with('success', lang('Customers.messages.deleted'));
    }

    /**
     * @return array{0:string,1:string}
     */
    private function nameParts(): array
    {
        $first = trim((string) $this->request->getPost('first_name'));
        $last  = trim((string) $this->request->getPost('last_name'));
        $full  = trim((string) $this->request->getPost('full_name'));
        if ($first === '' && $full !== '') {
            $parts = preg_split('/\s+/', $full, 2) ?: [];
            $first = trim((string) ($parts[0] ?? ''));
            $last  = trim((string) ($parts[1] ?? ''));
        }
        if (strlen($first) > 100 || strlen($last) > 100) {
            return ['', ''];
        }
        return [$first, $last];
    }

    /**
     * @return array<string,mixed>
     */
    private function personPayload(string $firstName, string $lastName): array
    {
        return [
            'first_name' => $firstName,
            'last_name'  => $lastName,
            'phone'      => trim((string) $this->request->getPost('phone')) ?: null,
            'email'      => trim((string) $this->request->getPost('email')) ?: null,
            'tax_id'     => trim((string) $this->request->getPost('tax_id')) ?: null,
            'address'    => trim((string) $this->request->getPost('address')) ?: null,
            'notes'      => trim((string) $this->request->getPost('notes')) ?: null,
        ];
    }

    /**
     * @return array<string,mixed>|null
     */
    private function findRow(int $tenantId, int $id): ?array
    {
        $row = Database::connect()->table('customers')
            ->select('customers.*, people.first_name, people.last_name, people.phone, people.email, people.tax_id, people.address, people.notes')
            ->join('people', 'people.id = customers.person_id', 'left')
            ->where('customers.tenant_id', $tenantId)
            ->where('customers.id', $id)
            ->get()->getRowArray();
        if (! is_array($row)) {
            return null;
        }
        $row['full_name'] = PersonModel::displayName($row);
        return $row;
    }
}
