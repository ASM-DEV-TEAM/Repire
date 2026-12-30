<?php

declare(strict_types=1);

namespace App\Controllers\Tenant;

final class CustomerController extends BasePartnerController
{
    protected ?string $permissionPrefix = 'customers';

    protected function entity(): string
    {
        return 'customer';
    }

    protected function role(): string
    {
        return 'customer';
    }

    protected function routeBase(): string
    {
        return 'customers';
    }

    protected function langPrefix(): string
    {
        return 'Customers';
    }

    /** @return array<string,mixed> */
    protected function personExtraFields(): array
    {
        return [
            'notes' => trim((string) $this->request->getPost('notes')) ?: null,
        ];
    }

    /** @return array<string,mixed> */
    protected function partnerInsertData(int $personId): array
    {
        return array_merge(parent::partnerInsertData($personId), [
            'code' => 'C-' . uniqid(),
        ]);
    }
}
