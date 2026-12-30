<?php
declare(strict_types=1);

namespace App\Controllers\Tenant;

use App\Controllers\BaseController;
use App\Models\PartnerModel;
use App\Models\PersonModel;
use Config\Database;
use Config\Services;

class SupplierController extends BaseController
{
    protected ?string $permissionPrefix = 'suppliers';

    public function index()
    {
        authorize('suppliers.view');
        $tenantId = Services::context()->requireTenantId();
        $rows = $this->rows($tenantId);
        if ($this->wantsJson()) {
            return $this->response->setJSON(['ok' => true, 'data' => $rows]);
        }
        return view('partner/index', array_merge($this->adminContextData(), [
            'pageTitle' => lang('Suppliers.title'),
            'entity'    => 'supplier',
            'suppliers' => $rows,
        ]));
    }

    public function show(int $id)
    {
        authorize('suppliers.view');
        $tenantId = Services::context()->requireTenantId();
        $row = $this->findRow($tenantId, $id);
        if ($row === null) {
            return $this->response->setStatusCode(404)->setJSON(['ok' => false, 'message' => lang('Suppliers.messages.not_found')]);
        }
        return $this->response->setJSON(['ok' => true, 'data' => $row]);
    }

    public function create()
    {
        authorize('suppliers.create');
        return view('partner/form', array_merge($this->adminContextData(), [
            'pageTitle' => lang('Suppliers.create'),
            'entity'    => 'supplier',
            'supplier'  => null,
        ]));
    }

    public function store()
    {
        authorize('suppliers.create');
        $tenantId = Services::context()->requireTenantId();
        $company = trim((string) $this->request->getPost('company_name'));
        if ($company === '' || strlen($company) > 150) {
            return $this->failValidation(['company_name' => 'Company name is required (max 150 chars).']);
        }
        [$firstName, $lastName] = $this->nameParts();

        $db = Database::connect();
        $db->transException(true)->transStart();
        try {
            $personId = (new PersonModel())->forTenant($tenantId)->insert($this->personPayload($firstName, $lastName));
            if (! is_int($personId) || $personId <= 0) throw new \RuntimeException('person');
            $supplierId = (new PartnerModel())->forTenant($tenantId)->insert([
                'person_id' => $personId, 'type' => 'supplier', 'company_name' => $company, 'is_active' => 1, 'is_walk_in' => 0,
            ]);
            if (! is_int($supplierId) || $supplierId <= 0) throw new \RuntimeException('partner');
            $db->transComplete();
        } catch (\Throwable $e) {
            $db->transRollback();
            return $this->failServer('Unable to create supplier.');
        }

        $row = $this->findRow($tenantId, (int) $supplierId);
        if ($this->wantsJson()) return $this->response->setJSON(['ok' => true, 'message' => lang('Suppliers.messages.created'), 'data' => $row]);
        return redirect()->to(site_url('suppliers'))->with('success', lang('Suppliers.messages.created'));
    }

    public function edit(int $id)
    {
        authorize('suppliers.update');
        $tenantId = Services::context()->requireTenantId();
        $supplier = $this->findRow($tenantId, $id);
        if ($supplier === null) return redirect()->to(site_url('suppliers'))->with('error', lang('Suppliers.messages.not_found'));
        return view('partner/form', array_merge($this->adminContextData(), [
            'pageTitle' => lang('Suppliers.edit'),
            'entity'    => 'supplier',
            'supplier'  => $supplier,
        ]));
    }

    public function update(int $id)
    {
        authorize('suppliers.update');
        $tenantId = Services::context()->requireTenantId();
        $supplier = $this->findRow($tenantId, $id);
        if ($supplier === null) return $this->failNotFound(lang('Suppliers.messages.not_found'));
        $company = trim((string) $this->request->getPost('company_name'));
        if ($company === '' || strlen($company) > 150) return $this->failValidation(['company_name' => 'Company name is required (max 150 chars).']);
        [$firstName, $lastName] = $this->nameParts();

        $db = Database::connect();
        $db->transException(true)->transStart();
        try {
            (new PersonModel())->forTenant($tenantId)->update((int) $supplier['person_id'], $this->personPayload($firstName, $lastName));
            (new PartnerModel())->forTenant($tenantId)->update($id, ['company_name' => $company]);
            $db->transComplete();
        } catch (\Throwable $e) {
            $db->transRollback();
            return $this->failServer('Unable to update supplier.');
        }
        $row = $this->findRow($tenantId, $id);
        if ($this->wantsJson()) return $this->response->setJSON(['ok' => true, 'message' => lang('Suppliers.messages.updated'), 'data' => $row]);
        return redirect()->to(site_url('suppliers'))->with('success', lang('Suppliers.messages.updated'));
    }

    public function delete(int $id)
    {
        authorize('suppliers.delete');
        $tenantId = Services::context()->requireTenantId();
        $supplier = $this->findRow($tenantId, $id);
        if ($supplier === null) return $this->failNotFound(lang('Suppliers.messages.not_found'));

        $db = Database::connect();
        $db->transException(true)->transStart();
        try {
            (new PartnerModel())->forTenant($tenantId)->delete($id);
            (new PersonModel())->forTenant($tenantId)->delete((int) $supplier['person_id']);
            $db->transComplete();
        } catch (\Throwable $e) {
            $db->transRollback();
            return $this->failServer('Unable to delete supplier.');
        }
        if ($this->wantsJson()) return $this->response->setJSON(['ok' => true, 'message' => lang('Suppliers.messages.deleted'), 'id' => $id]);
        return redirect()->to(site_url('suppliers'))->with('success', lang('Suppliers.messages.deleted'));
    }

    /** @return list<array<string,mixed>> */
    private function rows(int $tenantId): array
    {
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
        foreach ($suppliers as $i => $row) { $suppliers[$i]['contact_name'] = PersonModel::displayName($row); }
        return $suppliers;
    }

    private function wantsJson(): bool
    {
        return $this->request->isAJAX() || str_contains((string) $this->request->getHeaderLine('Accept'), 'application/json');
    }
    /** @param array<string,string> $errors */
    private function failValidation(array $errors) { return $this->wantsJson() ? $this->response->setStatusCode(422)->setJSON(['ok'=>false,'message'=>'Validation failed.','errors'=>$errors]) : redirect()->back()->withInput()->with('errors',$errors); }
    private function failNotFound(string $message) { return $this->wantsJson() ? $this->response->setStatusCode(404)->setJSON(['ok'=>false,'message'=>$message]) : redirect()->to(site_url('suppliers'))->with('error',$message); }
    private function failServer(string $message) { return $this->wantsJson() ? $this->response->setStatusCode(500)->setJSON(['ok'=>false,'message'=>$message]) : redirect()->back()->withInput()->with('error',$message); }

    /** @return array{0:string,1:string} */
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
        if (strlen($first) > 100 || strlen($last) > 100) return ['', ''];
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
        ];
    }

    /** @return array<string,mixed>|null */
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
        if (! is_array($row)) return null;
        $row['contact_name'] = PersonModel::displayName($row);
        return $row;
    }
}