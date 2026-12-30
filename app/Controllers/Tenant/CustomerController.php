<?php

declare(strict_types=1);

namespace App\Controllers\Tenant;

use App\Controllers\BaseController;
use App\Models\PartnerModel;
use App\Models\PersonModel;
use Config\Database;
use Config\Services;

final class CustomerController extends BaseController
{
    protected ?string $permissionPrefix = 'customers';

    public function index()
    {
        authorize('customers.view');
        $tenantId = Services::context()->requireTenantId();
        $q        = trim((string) $this->request->getGet('q'));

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
                ->orLike('people.email', $q)
                ->orLike('partners.company_name', $q)
            ->groupEnd();
        }

        $customers = $builder->orderBy('people.first_name', 'ASC')->orderBy('people.last_name', 'ASC')->get()->getResultArray();
        foreach ($customers as $i => $row) {
            $customers[$i]['full_name'] = PersonModel::displayName($row);
        }

        return view('customers/index', array_merge($this->adminContextData(), [
            'pageTitle' => 'Customers',
            'customers' => $customers,
            'q'         => $q,
        ]));
    }

    public function create()
    {
        authorize('customers.create');
        return view('customers/form', array_merge($this->adminContextData(), [
            'pageTitle' => 'New Customer',
            'customer'  => null,
        ]));
    }

    public function store()
    {
        authorize('customers.create');
        $tenantId = Services::context()->requireTenantId();
        $payload  = $this->payload();
        if ($payload['first_name'] === '') {
            return redirect()->back()->withInput()->with('error', 'Name is required.');
        }

        $db = Database::connect();
        $db->transException(true)->transStart();
        try {
            $personId = $this->createPerson($tenantId, $payload);
            (new PartnerModel())->forTenant($tenantId)->insert([
                'person_id'    => $personId,
                'type'         => 'customer',
                'code'         => $payload['code'],
                'company_name' => $payload['company_name'],
                'is_walk_in'   => $payload['is_walk_in'],
                'is_active'    => 1,
            ]);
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
        $row = $this->findRow(Services::context()->requireTenantId(), $id);
        if ($row === null) {
            return redirect()->to(site_url('customers'))->with('error', lang('Customers.messages.not_found'));
        }
        return view('customers/form', array_merge($this->adminContextData(), [
            'pageTitle' => 'Edit Customer',
            'customer'  => $row,
        ]));
    }

    public function update(int $id)
    {
        authorize('customers.update');
        $tenantId = Services::context()->requireTenantId();
        $row      = $this->findRow($tenantId, $id);
        if ($row === null) {
            return redirect()->to(site_url('customers'))->with('error', lang('Customers.messages.not_found'));
        }
        $payload = $this->payload();
        $db      = Database::connect();
        $db->transException(true)->transStart();
        $this->updatePerson((int) $row['person_id'], $payload);
        (new PartnerModel())->forTenant($tenantId)->update($id, [
            'code'         => $payload['code'],
            'company_name' => $payload['company_name'],
            'is_walk_in'   => $payload['is_walk_in'],
        ]);
        $db->transComplete();

        return redirect()->to(site_url('customers'))->with('success', lang('Customers.messages.updated'));
    }

    public function delete(int $id)
    {
        authorize('customers.delete');
        $tenantId = Services::context()->requireTenantId();
        $row      = $this->findRow($tenantId, $id);
        if ($row === null) {
            return redirect()->to(site_url('customers'))->with('error', lang('Customers.messages.not_found'));
        }

        $db = Database::connect();
        $db->transException(true)->transStart();
        try {
            (new PartnerModel())->forTenant($tenantId)->delete($id);
            $db->table('people')->where('tenant_id', $tenantId)->where('id', (int) $row['person_id'])->delete();
            $db->transComplete();
        } catch (\Throwable $e) {
            $db->transRollback();
            return redirect()->to(site_url('customers'))->with('error', 'Unable to delete customer.');
        }

        return redirect()->to(site_url('customers'))->with('success', lang('Customers.messages.deleted'));
    }

    /** @return array<string,mixed> */
    private function payload(): array
    {
        $fullName = trim((string) $this->request->getPost('full_name'));
        $firstName = trim((string) $this->request->getPost('first_name'));
        $lastName  = trim((string) $this->request->getPost('last_name'));
        if ($firstName === '' && $fullName !== '') {
            [$firstName, $lastName] = PersonModel::splitName($fullName);
        }

        return [
            'first_name'   => $firstName,
            'last_name'    => $lastName,
            'phone'        => trim((string) $this->request->getPost('phone')),
            'email'        => trim((string) $this->request->getPost('email')),
            'tax_id'       => trim((string) $this->request->getPost('tax_id')),
            'address'      => trim((string) $this->request->getPost('address')),
            'notes'        => trim((string) $this->request->getPost('notes')),
            'code'         => trim((string) $this->request->getPost('code')) ?: null,
            'company_name' => trim((string) $this->request->getPost('company_name')) ?: null,
            'is_walk_in'   => $this->request->getPost('is_walk_in') === '1' ? 1 : 0,
        ];
    }

    private function createPerson(int $tenantId, array $payload): int
    {
        $id = (new PersonModel())->insert([
            'tenant_id' => $tenantId,
            'type'      => 'customer',
            'first_name'=> $payload['first_name'],
            'last_name' => $payload['last_name'] !== '' ? $payload['last_name'] : null,
            'phone'     => $payload['phone'] !== '' ? $payload['phone'] : null,
            'email'     => $payload['email'] !== '' ? $payload['email'] : null,
            'tax_id'    => $payload['tax_id'] !== '' ? $payload['tax_id'] : null,
            'address'   => $payload['address'] !== '' ? $payload['address'] : null,
            'notes'     => $payload['notes'] !== '' ? $payload['notes'] : null,
        ], true);

        return (int) $id;
    }

    private function updatePerson(int $personId, array $payload): void
    {
        (new PersonModel())->update($personId, [
            'first_name' => $payload['first_name'],
            'last_name'  => $payload['last_name'] !== '' ? $payload['last_name'] : null,
            'phone'      => $payload['phone'] !== '' ? $payload['phone'] : null,
            'email'      => $payload['email'] !== '' ? $payload['email'] : null,
            'tax_id'     => $payload['tax_id'] !== '' ? $payload['tax_id'] : null,
            'address'    => $payload['address'] !== '' ? $payload['address'] : null,
            'notes'      => $payload['notes'] !== '' ? $payload['notes'] : null,
        ]);
    }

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

        return is_array($row) ? $row : null;
    }
}
