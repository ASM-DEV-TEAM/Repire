<?php

declare(strict_types=1);

namespace App\Controllers\Tenant;

use App\Controllers\BaseController;
use App\Models\PartnerModel;
use App\Models\PersonModel;
use Config\Database;
use Config\Services;

final class SupplierController extends BaseController
{
    protected ?string $permissionPrefix = 'suppliers';

    public function index()
    {
        authorize('suppliers.view');
        $tenantId = Services::context()->requireTenantId();

        $suppliers = Database::connect()->table('partners')
            ->select('partners.*, people.first_name, people.last_name, people.phone, people.email, people.tax_id, people.address')
            ->join('people', 'people.id = partners.person_id', 'left')
            ->where('partners.tenant_id', $tenantId)
            ->groupStart()
                ->where('partners.type', 'supplier')
                ->orWhere('partners.type', 'both')
            ->groupEnd()
            ->orderBy('partners.company_name', 'ASC')
            ->get()->getResultArray();

        foreach ($suppliers as $i => $row) {
            $suppliers[$i]['contact_name'] = PersonModel::displayName($row);
        }

        return view('suppliers/index', array_merge($this->adminContextData(), [
            'pageTitle' => 'Suppliers',
            'suppliers' => $suppliers,
        ]));
    }

    public function create()
    {
        authorize('suppliers.create');
        return view('suppliers/form', array_merge($this->adminContextData(), [
            'pageTitle' => 'New Supplier',
            'supplier'  => null,
        ]));
    }

    public function store()
    {
        authorize('suppliers.create');
        $tenantId = Services::context()->requireTenantId();
        $company  = trim((string) $this->request->getPost('company_name'));
        $payload  = $this->payload();
        if ($company === '') {
            return redirect()->back()->withInput()->with('error', 'Company name is required.');
        }

        $db = Database::connect();
        $db->transException(true)->transStart();
        try {
            $personId = $this->createPerson($tenantId, $payload);
            (new PartnerModel())->forTenant($tenantId)->insert([
                'person_id'    => $personId,
                'type'         => 'supplier',
                'code'         => $payload['code'],
                'company_name' => $company,
                'is_walk_in'   => 0,
                'is_active'    => 1,
            ]);
            $db->transComplete();
        } catch (\Throwable $e) {
            $db->transRollback();
            return redirect()->back()->withInput()->with('error', 'Unable to create supplier.');
        }

        return redirect()->to(site_url('suppliers'))->with('success', lang('Suppliers.messages.created'));
    }

    public function edit(int $id)
    {
        authorize('suppliers.update');
        $row = $this->findRow(Services::context()->requireTenantId(), $id);
        if ($row === null) {
            return redirect()->to(site_url('suppliers'))->with('error', lang('Suppliers.messages.not_found'));
        }
        return view('suppliers/form', array_merge($this->adminContextData(), [
            'pageTitle' => 'Edit Supplier',
            'supplier'  => $row,
        ]));
    }

    public function update(int $id)
    {
        authorize('suppliers.update');
        $tenantId = Services::context()->requireTenantId();
        $row      = $this->findRow($tenantId, $id);
        if ($row === null) {
            return redirect()->to(site_url('suppliers'))->with('error', lang('Suppliers.messages.not_found'));
        }
        $company = trim((string) $this->request->getPost('company_name'));
        $payload = $this->payload();
        $db      = Database::connect();
        $db->transException(true)->transStart();
        $this->updatePerson((int) $row['person_id'], $payload);
        (new PartnerModel())->forTenant($tenantId)->update($id, [
            'code'         => $payload['code'],
            'company_name' => $company,
        ]);
        $db->transComplete();

        return redirect()->to(site_url('suppliers'))->with('success', lang('Suppliers.messages.updated'));
    }

    public function delete(int $id)
    {
        authorize('suppliers.delete');
        $tenantId = Services::context()->requireTenantId();
        $row      = $this->findRow($tenantId, $id);
        if ($row === null) {
            return redirect()->to(site_url('suppliers'))->with('error', lang('Suppliers.messages.not_found'));
        }

        $db = Database::connect();
        $db->transException(true)->transStart();
        try {
            (new PartnerModel())->forTenant($tenantId)->delete($id);
            $db->table('people')->where('tenant_id', $tenantId)->where('id', (int) $row['person_id'])->delete();
            $db->transComplete();
        } catch (\Throwable $e) {
            $db->transRollback();
            return redirect()->to(site_url('suppliers'))->with('error', 'Unable to delete supplier.');
        }

        return redirect()->to(site_url('suppliers'))->with('success', lang('Suppliers.messages.deleted'));
    }

    /** @return array<string,mixed> */
    private function payload(): array
    {
        $fullName  = trim((string) $this->request->getPost('contact_name'));
        $firstName = trim((string) $this->request->getPost('first_name'));
        $lastName  = trim((string) $this->request->getPost('last_name'));
        if ($firstName === '' && $fullName !== '') {
            [$firstName, $lastName] = PersonModel::splitName($fullName);
        }

        return [
            'first_name' => $firstName,
            'last_name'  => $lastName,
            'phone'      => trim((string) $this->request->getPost('phone')),
            'email'      => trim((string) $this->request->getPost('email')),
            'tax_id'     => trim((string) $this->request->getPost('tax_id')),
            'address'    => trim((string) $this->request->getPost('address')),
            'code'       => trim((string) $this->request->getPost('code')) ?: null,
        ];
    }

    private function createPerson(int $tenantId, array $payload): int
    {
        $id = (new PersonModel())->insert([
            'tenant_id' => $tenantId,
            'type'      => 'supplier',
            'first_name'=> $payload['first_name'],
            'last_name' => $payload['last_name'] !== '' ? $payload['last_name'] : null,
            'phone'     => $payload['phone'] !== '' ? $payload['phone'] : null,
            'email'     => $payload['email'] !== '' ? $payload['email'] : null,
            'tax_id'    => $payload['tax_id'] !== '' ? $payload['tax_id'] : null,
            'address'   => $payload['address'] !== '' ? $payload['address'] : null,
            'notes'     => null,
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
        ]);
    }

    private function findRow(int $tenantId, int $id): ?array
    {
        $row = Database::connect()->table('partners')
            ->select('partners.*, people.first_name, people.last_name, people.phone, people.email, people.tax_id, people.address')
            ->join('people', 'people.id = partners.person_id', 'left')
            ->where('partners.tenant_id', $tenantId)
            ->where('partners.id', $id)
            ->groupStart()
                ->where('partners.type', 'supplier')
                ->orWhere('partners.type', 'both')
            ->groupEnd()
            ->get()->getRowArray();

        return is_array($row) ? $row : null;
    }
}
