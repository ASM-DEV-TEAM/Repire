<?php
declare(strict_types=1);

namespace App\Controllers\Tenant;

use App\Controllers\BaseController;
use App\Models\PartnerModel;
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
        $q = trim((string) $this->request->getGet('q'));
        $rows = $this->rows($tenantId, $q);

        if ($this->wantsJson()) {
            return $this->response->setJSON(['ok' => true, 'data' => $rows]);
        }

        return view('partner/index', array_merge($this->adminContextData(), [
            'pageTitle' => lang('Customers.title'),
            'entity'    => 'customer',
            'customers' => $rows,
            'q' => $q,
        ]));
    }

    public function show(int $id)
    {
        authorize('customers.view');
        $tenantId = Services::context()->requireTenantId();
        $customer = $this->findRow($tenantId, $id);
        if ($customer === null) {
            return $this->response->setStatusCode(404)->setJSON(['ok' => false, 'message' => lang('Customers.messages.not_found')]);
        }
        return $this->response->setJSON(['ok' => true, 'data' => $customer]);
    }

    public function create()
    {
        authorize('customers.create');
        return view('partner/form', array_merge($this->adminContextData(), [
            'pageTitle' => lang('Customers.create'),
            'entity'    => 'customer',
            'customer'  => null,
        ]));
    }

    public function store()
    {
        authorize('customers.create');
        $tenantId = Services::context()->requireTenantId();
        [$firstName, $lastName] = $this->nameParts();
        if ($firstName === '') {
            return $this->failValidation(['first_name' => 'First name is required (max 100 chars).']);
        }

        $db = Database::connect();
        $db->transException(true)->transStart();
        try {
            $personId = (new PersonModel())->forTenant($tenantId)->insert($this->personPayload($firstName, $lastName));
            if (! is_int($personId) || $personId <= 0) {
                throw new \RuntimeException('person');
            }
            $partnerId = (new PartnerModel())->forTenant($tenantId)->insert([
                'person_id'  => $personId,
                'type'       => 'customer',
                'code'       => 'C-' . uniqid(),
                'is_walk_in' => 0,
                'is_active'  => 1,
            ]);
            if (! is_int($partnerId) || $partnerId <= 0) {
                throw new \RuntimeException('partner');
            }
            $db->transComplete();
        } catch (\Throwable $e) {
            $db->transRollback();
            return $this->failServer('Unable to create customer.');
        }

        $row = $this->findRow($tenantId, (int) $partnerId);
        if ($this->wantsJson()) {
            return $this->response->setJSON(['ok' => true, 'message' => lang('Customers.messages.created'), 'data' => $row]);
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
        return view('partner/form', array_merge($this->adminContextData(), [
            'pageTitle' => lang('Customers.edit'),
            'entity'    => 'customer',
            'customer'  => $customer,
        ]));
    }

    public function update(int $id)
    {
        authorize('customers.update');
        $tenantId = Services::context()->requireTenantId();
        $customer = $this->findRow($tenantId, $id);
        if ($customer === null) {
            return $this->failNotFound(lang('Customers.messages.not_found'));
        }
        [$firstName, $lastName] = $this->nameParts();
        if ($firstName === '') {
            return $this->failValidation(['first_name' => 'First name is required (max 100 chars).']);
        }

        (new PersonModel())->forTenant($tenantId)->update((int) $customer['person_id'], $this->personPayload($firstName, $lastName));
        $row = $this->findRow($tenantId, $id);
        if ($this->wantsJson()) {
            return $this->response->setJSON(['ok' => true, 'message' => lang('Customers.messages.updated'), 'data' => $row]);
        }
        return redirect()->to(site_url('customers'))->with('success', lang('Customers.messages.updated'));
    }

    public function delete(int $id)
    {
        authorize('customers.delete');
        $tenantId = Services::context()->requireTenantId();
        $customer = $this->findRow($tenantId, $id);
        if ($customer === null) {
            return $this->failNotFound(lang('Customers.messages.not_found'));
        }

        $db = Database::connect();
        $db->transException(true)->transStart();
        try {
            (new PartnerModel())->forTenant($tenantId)->delete($id);
            (new PersonModel())->forTenant($tenantId)->delete((int) $customer['person_id']);
            $db->transComplete();
        } catch (\Throwable $e) {
            $db->transRollback();
            return $this->failServer('Unable to delete customer.');
        }

        if ($this->wantsJson()) {
            return $this->response->setJSON(['ok' => true, 'message' => lang('Customers.messages.deleted'), 'id' => $id]);
        }
        return redirect()->to(site_url('customers'))->with('success', lang('Customers.messages.deleted'));
    }

    /** @return list<array<string,mixed>> */
    private function rows(int $tenantId, string $q = ''): array
    {
        $builder = Database::connect()->table('partners')
            ->select('partners.*, people.first_name, people.last_name, people.phone, people.email, people.tax_id, people.address, people.notes')
            ->join('people', 'people.id = partners.person_id', 'left')
            ->where('partners.tenant_id', $tenantId)
            ->groupStart()
                ->where('partners.type', 'customer')
                ->orWhere('partners.type', 'both')
            ->groupEnd();

        if ($q !== '') {
            $builder->groupStart()
                ->like('people.first_name', $q)
                ->orLike('people.last_name', $q)
                ->orLike('people.phone', $q)
                ->orLike('people.tax_id', $q)
                ->orLike('people.email', $q)
                ->orLike('partners.company_name', $q)
            ->groupEnd();
        }

        $customers = $builder->orderBy('people.first_name', 'ASC')->orderBy('people.last_name', 'ASC')->get()->getResultArray();
        foreach ($customers as $i => $row) {
            $customers[$i]['full_name'] = PersonModel::displayName($row);
        }
        return $customers;
    }

    private function wantsJson(): bool
    {
        return $this->request->isAJAX() || str_contains((string) $this->request->getHeaderLine('Accept'), 'application/json');
    }

    /** @param array<string,string> $errors */
    private function failValidation(array $errors)
    {
        if ($this->wantsJson()) {
            return $this->response->setStatusCode(422)->setJSON(['ok' => false, 'message' => 'Validation failed.', 'errors' => $errors]);
        }
        return redirect()->back()->withInput()->with('errors', $errors);
    }

    private function failNotFound(string $message)
    {
        if ($this->wantsJson()) {
            return $this->response->setStatusCode(404)->setJSON(['ok' => false, 'message' => $message]);
        }
        return redirect()->to(site_url('customers'))->with('error', $message);
    }

    private function failServer(string $message)
    {
        if ($this->wantsJson()) {
            return $this->response->setStatusCode(500)->setJSON(['ok' => false, 'message' => $message]);
        }
        return redirect()->back()->withInput()->with('error', $message);
    }

    /** @return array{0:string,1:string} */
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

    /** @return array<string,mixed> */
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

    /** @return array<string,mixed>|null */
    private function findRow(int $tenantId, int $id): ?array
    {
        $row = Database::connect()->table('partners')
            ->select('partners.*, people.first_name, people.last_name, people.phone, people.email, people.tax_id, people.address, people.notes')
            ->join('people', 'people.id = partners.person_id', 'left')
            ->where('partners.tenant_id', $tenantId)
            ->where('partners.id', $id)
            ->groupStart()
                ->where('partners.type', 'customer')
                ->orWhere('partners.type', 'both')
            ->groupEnd()
            ->get()->getRowArray();
        if (! is_array($row)) {
            return null;
        }
        $row['full_name'] = PersonModel::displayName($row);
        return $row;
    }
}