<?php
declare(strict_types=1);

namespace App\Controllers\Tenant;

use App\Controllers\BaseController;
use App\Models\PersonModel;
use App\Models\SupplierModel;
use Config\Database;
use Config\Services;

class SupplierController extends BaseController
{
    protected ?string $permissionPrefix = 'suppliers';

    public function index()
    {
        authorize('suppliers.view');
        $tenantId = Services::context()->requireTenantId();

        $suppliers = Database::connect()->table('suppliers')
            ->select('suppliers.*, people.first_name, people.last_name, people.phone, people.email, people.tax_id, people.address')
            ->join('people', 'people.id = suppliers.person_id', 'left')
            ->where('suppliers.tenant_id', $tenantId)
            ->orderBy('suppliers.company_name', 'ASC')
            ->get()->getResultArray();

        foreach ($suppliers as $i => $row) {
            $suppliers[$i]['contact_name'] = PersonModel::displayName($row);
        }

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
        $company = trim((string) $this->request->getPost('company_name'));
        if ($company === '' || strlen($company) > 150) {
            return redirect()->back()->withInput()->with('error', 'Company name is required (max 150 chars).');
        }
        [$firstName, $lastName] = $this->nameParts();

        $db = Database::connect();
        $db->transException(true)->transStart();
        try {
            $personId = (new PersonModel())->forTenant($tenantId)->insert($this->personPayload($firstName, $lastName));
            if (! is_int($personId) || $personId <= 0) {
                throw new \RuntimeException('person');
            }
            $supplierId = (new SupplierModel())->forTenant($tenantId)->insert([
                'person_id'    => $personId,
                'company_name' => $company,
                'is_active'    => 1,
            ]);
            if (! is_int($supplierId) || $supplierId <= 0) {
                throw new \RuntimeException('supplier');
            }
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
        $tenantId = Services::context()->requireTenantId();
        $supplier = $this->findRow($tenantId, $id);
        if ($supplier === null) {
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
        $supplier = $this->findRow($tenantId, $id);
        if ($supplier === null) {
            return redirect()->to(site_url('suppliers'))->with('error', lang('Suppliers.messages.not_found'));
        }
        $company = trim((string) $this->request->getPost('company_name'));
        if ($company === '' || strlen($company) > 150) {
            return redirect()->back()->withInput()->with('error', 'Company name is required (max 150 chars).');
        }
        [$firstName, $lastName] = $this->nameParts();

        $db = Database::connect();
        $db->transException(true)->transStart();
        try {
            (new PersonModel())->forTenant($tenantId)->update((int) $supplier['person_id'], $this->personPayload($firstName, $lastName));
            (new SupplierModel())->forTenant($tenantId)->update($id, [
                'company_name' => $company,
            ]);
            $db->transComplete();
        } catch (\Throwable $e) {
            $db->transRollback();
            return redirect()->back()->withInput()->with('error', 'Unable to update supplier.');
        }

        return redirect()->to(site_url('suppliers'))->with('success', lang('Suppliers.messages.updated'));
    }

    public function delete(int $id)
    {
        authorize('suppliers.delete');
        $tenantId = Services::context()->requireTenantId();
        $supplier = $this->findRow($tenantId, $id);
        if ($supplier === null) {
            return redirect()->to(site_url('suppliers'))->with('error', lang('Suppliers.messages.not_found'));
        }

        $db = Database::connect();
        $db->transException(true)->transStart();
        try {
            (new SupplierModel())->forTenant($tenantId)->delete($id);
            (new PersonModel())->forTenant($tenantId)->delete((int) $supplier['person_id']);
            $db->transComplete();
        } catch (\Throwable $e) {
            $db->transRollback();
            return redirect()->to(site_url('suppliers'))->with('error', 'Unable to delete supplier.');
        }

        return redirect()->to(site_url('suppliers'))->with('success', lang('Suppliers.messages.deleted'));
    }

    /**
     * @return array{0:string,1:string}
     */
    private function nameParts(): array
    {
        $first = trim((string) $this->request->getPost('first_name'));
        $last  = trim((string) $this->request->getPost('last_name'));
        $contact = trim((string) $this->request->getPost('contact_name'));
        if ($first === '' && $contact !== '') {
            $parts = preg_split('/\s+/', $contact, 2) ?: [];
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
        ];
    }

    /**
     * @return array<string,mixed>|null
     */
    private function findRow(int $tenantId, int $id): ?array
    {
        $row = Database::connect()->table('suppliers')
            ->select('suppliers.*, people.first_name, people.last_name, people.phone, people.email, people.tax_id, people.address')
            ->join('people', 'people.id = suppliers.person_id', 'left')
            ->where('suppliers.tenant_id', $tenantId)
            ->where('suppliers.id', $id)
            ->get()->getRowArray();
        if (! is_array($row)) {
            return null;
        }
        $row['contact_name'] = PersonModel::displayName($row);
        return $row;
    }
}
