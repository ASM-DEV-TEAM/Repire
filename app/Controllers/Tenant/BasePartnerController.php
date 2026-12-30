<?php

declare(strict_types=1);

namespace App\Controllers\Tenant;

use App\Controllers\BaseController;
use App\Models\PartnerModel;
use App\Models\PersonModel;
use Config\Database;
use Config\Services;

abstract class BasePartnerController extends BaseController
{
    abstract protected function entity(): string; // customer|supplier
    abstract protected function role(): string;   // customer|supplier
    abstract protected function routeBase(): string; // customers|suppliers
    abstract protected function langPrefix(): string; // Customers|Suppliers

    /** @return list<string> */
    protected function selectPersonColumns(): array
    {
        return ['people.first_name', 'people.last_name', 'people.phone', 'people.email', 'people.tax_id', 'people.address', 'people.notes'];
    }

    protected function nameFallbackField(): string
    {
        return 'full_name';
    }

    /** @param array<string,mixed> $row */
    protected function decorateRow(array $row): array
    {
        $row['full_name'] = PersonModel::displayName($row);
        return $row;
    }

    /** @param \CodeIgniter\Database\BaseBuilder $builder */
    protected function applySearch($builder, string $q): void
    {
        if ($q === '') {
            return;
        }
        $builder->groupStart()
            ->like('people.first_name', $q)
            ->orLike('people.last_name', $q)
            ->orLike('people.phone', $q)
            ->orLike('people.tax_id', $q)
            ->orLike('people.email', $q)
            ->orLike('partners.company_name', $q)
        ->groupEnd();
    }

    /** @param \CodeIgniter\Database\BaseBuilder $builder */
    protected function applyOrder($builder): void
    {
        $builder->orderBy('people.first_name', 'ASC')->orderBy('people.last_name', 'ASC');
    }

    /** @return array<string,string> */
    protected function validateStoreInput(): array
    {
        [$firstName] = $this->nameParts();
        if ($firstName === '') {
            return ['first_name' => 'First name is required (max 100 chars).'];
        }
        return [];
    }

    /** @return array<string,string> */
    protected function validateUpdateInput(array $existing): array
    {
        return $this->validateStoreInput();
    }

    /** @return array<string,mixed> */
    protected function partnerInsertData(int $personId): array
    {
        return [
            'person_id'  => $personId,
            'type'       => $this->role(),
            'is_walk_in' => 0,
            'is_active'  => 1,
        ];
    }

    /** @return array<string,mixed> */
    protected function partnerUpdateData(array $existing): array
    {
        return [];
    }

    /** @return array<string,mixed> */
    protected function personExtraFields(): array
    {
        return [];
    }

    public function index()
    {
        authorize($this->routeBase() . '.view');
        $tenantId = Services::context()->requireTenantId();
        $q = trim((string) $this->request->getGet('q'));
        $rows = $this->rows($tenantId, $q);

        if ($this->wantsJson()) {
            return $this->response->setJSON(['ok' => true, 'data' => $rows]);
        }

        return view('partner/index', array_merge($this->adminContextData(), [
            'pageTitle' => lang($this->langPrefix() . '.title'),
            'entity'    => $this->entity(),
            'rows'      => $rows,
            'q'         => $q,
        ]));
    }

    public function show(int $id)
    {
        authorize($this->routeBase() . '.view');
        $tenantId = Services::context()->requireTenantId();
        $row = $this->findRow($tenantId, $id);
        if ($row === null) {
            return $this->response->setStatusCode(404)->setJSON(['ok' => false, 'message' => lang($this->langPrefix() . '.messages.not_found')]);
        }
        return $this->response->setJSON(['ok' => true, 'data' => $row]);
    }

    public function create()
    {
        authorize($this->routeBase() . '.create');
        return view('partner/form', array_merge($this->adminContextData(), [
            'pageTitle' => lang($this->langPrefix() . '.create'),
            'entity'    => $this->entity(),
            $this->entity() => null,
        ]));
    }

    public function store()
    {
        authorize($this->routeBase() . '.create');
        $tenantId = Services::context()->requireTenantId();
        $errors = $this->validateStoreInput();
        if ($errors !== []) {
            return $this->failValidation($errors);
        }
        [$firstName, $lastName] = $this->nameParts();

        $db = Database::connect();
        $db->transException(true)->transStart();
        try {
            $personId = (new PersonModel())->forTenant($tenantId)->insert($this->personPayload($firstName, $lastName));
            if (! is_int($personId) || $personId <= 0) {
                throw new \RuntimeException('person');
            }
            $partnerId = (new PartnerModel())->forTenant($tenantId)->insert($this->partnerInsertData($personId));
            if (! is_int($partnerId) || $partnerId <= 0) {
                throw new \RuntimeException('partner');
            }
            $db->transComplete();
        } catch (\Throwable $e) {
            $db->transRollback();
            return $this->failServer('Unable to create ' . $this->entity() . '.');
        }

        $row = $this->findRow($tenantId, (int) $partnerId);
        if ($this->wantsJson()) {
            return $this->response->setJSON(['ok' => true, 'message' => lang($this->langPrefix() . '.messages.created'), 'data' => $row]);
        }
        return redirect()->to(site_url($this->routeBase()))->with('success', lang($this->langPrefix() . '.messages.created'));
    }

    public function edit(int $id)
    {
        authorize($this->routeBase() . '.update');
        $tenantId = Services::context()->requireTenantId();
        $row = $this->findRow($tenantId, $id);
        if ($row === null) {
            return redirect()->to(site_url($this->routeBase()))->with('error', lang($this->langPrefix() . '.messages.not_found'));
        }
        return view('partner/form', array_merge($this->adminContextData(), [
            'pageTitle' => lang($this->langPrefix() . '.edit'),
            'entity'    => $this->entity(),
            $this->entity() => $row,
        ]));
    }

    public function update(int $id)
    {
        authorize($this->routeBase() . '.update');
        $tenantId = Services::context()->requireTenantId();
        $existing = $this->findRow($tenantId, $id);
        if ($existing === null) {
            return $this->failNotFound(lang($this->langPrefix() . '.messages.not_found'));
        }
        $errors = $this->validateUpdateInput($existing);
        if ($errors !== []) {
            return $this->failValidation($errors);
        }
        [$firstName, $lastName] = $this->nameParts();

        $db = Database::connect();
        $db->transException(true)->transStart();
        try {
            (new PersonModel())->forTenant($tenantId)->update((int) $existing['person_id'], $this->personPayload($firstName, $lastName));
            $partnerData = $this->partnerUpdateData($existing);
            if ($partnerData !== []) {
                (new PartnerModel())->forTenant($tenantId)->update($id, $partnerData);
            }
            $db->transComplete();
        } catch (\Throwable $e) {
            $db->transRollback();
            return $this->failServer('Unable to update ' . $this->entity() . '.');
        }

        $row = $this->findRow($tenantId, $id);
        if ($this->wantsJson()) {
            return $this->response->setJSON(['ok' => true, 'message' => lang($this->langPrefix() . '.messages.updated'), 'data' => $row]);
        }
        return redirect()->to(site_url($this->routeBase()))->with('success', lang($this->langPrefix() . '.messages.updated'));
    }

    public function delete(int $id)
    {
        authorize($this->routeBase() . '.delete');
        $tenantId = Services::context()->requireTenantId();
        $row = $this->findRow($tenantId, $id);
        if ($row === null) {
            return $this->failNotFound(lang($this->langPrefix() . '.messages.not_found'));
        }

        $db = Database::connect();
        $db->transException(true)->transStart();
        try {
            (new PartnerModel())->forTenant($tenantId)->delete($id);
            (new PersonModel())->forTenant($tenantId)->delete((int) $row['person_id']);
            $db->transComplete();
        } catch (\Throwable $e) {
            $db->transRollback();
            return $this->failServer('Unable to delete ' . $this->entity() . '.');
        }

        if ($this->wantsJson()) {
            return $this->response->setJSON(['ok' => true, 'message' => lang($this->langPrefix() . '.messages.deleted'), 'id' => $id]);
        }
        return redirect()->to(site_url($this->routeBase()))->with('success', lang($this->langPrefix() . '.messages.deleted'));
    }

    /** @return list<array<string,mixed>> */
    protected function rows(int $tenantId, string $q = ''): array
    {
        $builder = Database::connect()->table('partners')
            ->select('partners.*, ' . implode(', ', $this->selectPersonColumns()))
            ->join('people', 'people.id = partners.person_id', 'left')
            ->where('partners.tenant_id', $tenantId)
            ->groupStart()
                ->where('partners.type', $this->role())
                ->orWhere('partners.type', 'both')
            ->groupEnd();

        $this->applySearch($builder, $q);
        $this->applyOrder($builder);

        $rows = $builder->get()->getResultArray();
        foreach ($rows as $i => $row) {
            $rows[$i] = $this->decorateRow($row);
        }
        return $rows;
    }

    protected function wantsJson(): bool
    {
        return $this->request->isAJAX() || str_contains((string) $this->request->getHeaderLine('Accept'), 'application/json');
    }

    /** @param array<string,string> $errors */
    protected function failValidation(array $errors)
    {
        if ($this->wantsJson()) {
            return $this->response->setStatusCode(422)->setJSON(['ok' => false, 'message' => 'Validation failed.', 'errors' => $errors]);
        }
        return redirect()->back()->withInput()->with('errors', $errors);
    }

    protected function failNotFound(string $message)
    {
        if ($this->wantsJson()) {
            return $this->response->setStatusCode(404)->setJSON(['ok' => false, 'message' => $message]);
        }
        return redirect()->to(site_url($this->routeBase()))->with('error', $message);
    }

    protected function failServer(string $message)
    {
        if ($this->wantsJson()) {
            return $this->response->setStatusCode(500)->setJSON(['ok' => false, 'message' => $message]);
        }
        return redirect()->back()->withInput()->with('error', $message);
    }

    /** @return array{0:string,1:string} */
    protected function nameParts(): array
    {
        $first = trim((string) $this->request->getPost('first_name'));
        $last  = trim((string) $this->request->getPost('last_name'));
        $full  = trim((string) $this->request->getPost($this->nameFallbackField()));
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
    protected function personPayload(string $firstName, string $lastName): array
    {
        return array_merge([
            'first_name' => $firstName,
            'last_name'  => $lastName,
            'phone'      => trim((string) $this->request->getPost('phone')) ?: null,
            'email'      => trim((string) $this->request->getPost('email')) ?: null,
            'tax_id'     => trim((string) $this->request->getPost('tax_id')) ?: null,
            'address'    => trim((string) $this->request->getPost('address')) ?: null,
        ], $this->personExtraFields());
    }

    /** @return array<string,mixed>|null */
    protected function findRow(int $tenantId, int $id): ?array
    {
        $row = Database::connect()->table('partners')
            ->select('partners.*, ' . implode(', ', $this->selectPersonColumns()))
            ->join('people', 'people.id = partners.person_id', 'left')
            ->where('partners.tenant_id', $tenantId)
            ->where('partners.id', $id)
            ->groupStart()
                ->where('partners.type', $this->role())
                ->orWhere('partners.type', 'both')
            ->groupEnd()
            ->get()->getRowArray();
        if (! is_array($row)) {
            return null;
        }
        return $this->decorateRow($row);
    }
}
