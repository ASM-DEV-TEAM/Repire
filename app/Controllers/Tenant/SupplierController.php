<?php

declare(strict_types=1);

namespace App\Controllers\Tenant;

use App\Models\PersonModel;

final class SupplierController extends BasePartnerController
{
    protected ?string $permissionPrefix = 'suppliers';

    protected function entity(): string
    {
        return 'supplier';
    }

    protected function role(): string
    {
        return 'supplier';
    }

    protected function routeBase(): string
    {
        return 'suppliers';
    }

    protected function langPrefix(): string
    {
        return 'Suppliers';
    }

    /** @return list<string> */
    protected function selectPersonColumns(): array
    {
        return ['people.first_name', 'people.last_name', 'people.phone', 'people.email', 'people.tax_id', 'people.address'];
    }

    protected function nameFallbackField(): string
    {
        return 'contact_name';
    }

    /** @param array<string,mixed> $row */
    protected function decorateRow(array $row): array
    {
        $row['contact_name'] = PersonModel::displayName($row);
        return $row;
    }

    /** @param \CodeIgniter\Database\BaseBuilder $builder */
    protected function applySearch($builder, string $q): void
    {
        // Supplier list currently has no search UI/filter.
    }

    /** @param \CodeIgniter\Database\BaseBuilder $builder */
    protected function applyOrder($builder): void
    {
        $builder->orderBy('partners.company_name', 'ASC');
    }

    /** @return array<string,string> */
    protected function validateStoreInput(): array
    {
        $company = trim((string) $this->request->getPost('company_name'));
        if ($company === '' || strlen($company) > 150) {
            return ['company_name' => 'Company name is required (max 150 chars).'];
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
        return array_merge(parent::partnerInsertData($personId), [
            'company_name' => trim((string) $this->request->getPost('company_name')),
        ]);
    }

    /** @return array<string,mixed> */
    protected function partnerUpdateData(array $existing): array
    {
        return [
            'company_name' => trim((string) $this->request->getPost('company_name')),
        ];
    }
}
