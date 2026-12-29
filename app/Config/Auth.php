<?php

declare(strict_types=1);

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Single source of truth for authentication settings, the permission catalog
 * and infra role presets.
 */
class Auth extends BaseConfig
{
    /**
     * Maximum failed attempts per email + IP bucket.
     */
    public int $loginMaxAttempts = 5;

    /**
     * Rolling token-bucket window in seconds for login throttling.
     */
    public int $loginLockoutSeconds = 60;

    /**
     * Default invite link lifetime in hours.
     */
    public int $inviteTtlHours = 72;

    /**
     * Session keys used by AuthService.
     */
    public string $sessionUserKey = 'auth_user_id';
    public string $sessionBranchKey = 'active_branch_id';

    /**
     * Full 3-level permission catalog (`module.resource.action`).
     *
     * @var list<string>
     */
    public array $permissions = [
        // Platform scope (tenant_id IS NULL)
        'platform.tenant.view',
        'platform.tenant.create',
        'platform.tenant.suspend',
        'platform.tenant.support',
        'platform.plan.view',
        'platform.plan.create',
        'platform.plan.update',
        'platform.plan.delete',
        'platform.admin.view',
        'platform.admin.create',
        'platform.admin.update',
        'platform.admin.suspend',

        // Tenant, branch, staff, people
        'tenant.setting.view',
        'tenant.setting.update',
        'branch.shop.view',
        'branch.shop.create',
        'branch.shop.update',
        'staff.member.view',
        'staff.member.create',
        'staff.member.invite',
        'staff.member.update',
        'staff.member.suspend',
        'people.customer.view',
        'people.customer.create',
        'people.customer.update',
        'people.supplier.view',
        'people.supplier.create',
        'people.supplier.update',

        // Inventory hub
        'inventory.item.view',
        'inventory.item.create',
        'inventory.item.update',
        'inventory.item.cost_view',
        'inventory.kit.manage',
        'inventory.stock.view',
        'inventory.stock.consume',
        'inventory.stock.adjust',
        'inventory.receiving.create',
        'inventory.transfer.create',
        'inventory.transfer.receive',
        'inventory.ledger.view',

        // Accounting hub
        'accounting.account.view',
        'accounting.account.manage',
        'accounting.shift.open',
        'accounting.shift.close',
        'accounting.shift.audit',
        'accounting.payment.collect',
        'accounting.payment.refund',
        'accounting.expense.create',
        'accounting.expense.approve',
        'accounting.ledger.view',
        'accounting.report.profit',

        // Repair module
        'repair.device.view',
        'repair.device.manage',
        'repair.ticket.view',
        'repair.ticket.create',
        'repair.ticket.update',
        'repair.ticket.assign',
        'repair.ticket.delete',
        'repair.diagnostic.view',
        'repair.diagnostic.record',
        'repair.part.requisition',
        'repair.part.return',
        'repair.status.transition',
        'repair.status.cancel',
        'repair.price.override',
        'repair.warranty.claim',

        // POS module
        'pos.sale.view',
        'pos.sale.create',
        'pos.sale.suspend',
        'pos.sale.return',
        'pos.sale.void',
        'pos.discount.apply',
        'pos.price.override',
    ];

    /**
     * Base role presets.
     *
     * @var array<string, array{scope: string, label: string, allBranches?: bool, permissions: list<string>}>
     */
    public array $groupRoles = [
        'super_admin' => [
            'scope'       => 'platform',
            'label'       => 'Root Super Admin',
            'permissions' => ['platform.*'],
        ],
        'admin' => [
            'scope'       => 'platform',
            'label'       => 'Platform Admin',
            'permissions' => ['platform.tenant.*', 'platform.plan.*'],
        ],
        'owner' => [
            'scope'       => 'tenant',
            'label'       => 'Organization Owner',
            'allBranches' => true,
            'permissions' => ['*'],
        ],
        'branch_manager' => [
            'scope'       => 'tenant',
            'label'       => 'Branch Manager',
            'allBranches' => false,
            'permissions' => [
                'people.*', 'inventory.*', 'repair.*', 'pos.*',
                'accounting.account.view', 'accounting.shift.*',
                'accounting.payment.*', 'accounting.expense.*', 'accounting.ledger.view',
                'staff.member.view', 'staff.member.invite',
            ],
        ],
        'technician' => [
            'scope'       => 'tenant',
            'label'       => 'Repair Technician',
            'allBranches' => false,
            'permissions' => [
                'people.customer.view',
                'repair.device.*', 'repair.ticket.view', 'repair.ticket.update',
                'repair.diagnostic.*', 'repair.part.*', 'repair.status.transition',
                'inventory.item.view', 'inventory.stock.view', 'inventory.stock.consume',
            ],
        ],
        'receptionist' => [
            'scope'       => 'tenant',
            'label'       => 'Front Desk / Receptionist',
            'allBranches' => false,
            'permissions' => [
                'people.customer.*',
                'repair.device.*', 'repair.ticket.view', 'repair.ticket.create',
                'repair.ticket.update', 'repair.status.transition', 'repair.warranty.claim',
                'pos.sale.view', 'pos.sale.create', 'pos.sale.suspend',
                'accounting.shift.open', 'accounting.shift.close', 'accounting.payment.collect',
                'inventory.item.view', 'inventory.stock.view',
            ],
        ],
        'cashier' => [
            'scope'       => 'tenant',
            'label'       => 'POS Cashier',
            'allBranches' => false,
            'permissions' => [
                'people.customer.*',
                'pos.sale.view', 'pos.sale.create', 'pos.sale.suspend', 'pos.discount.apply',
                'repair.ticket.view',
                'accounting.shift.open', 'accounting.shift.close', 'accounting.payment.collect',
                'inventory.item.view', 'inventory.stock.view',
            ],
        ],
    ];

    /**
     * @return list<string>
     */
    public function platformPermissions(): array
    {
        return array_values(array_filter(
            $this->permissions,
            static fn (string $permission): bool => str_starts_with($permission, 'platform.')
        ));
    }

    /**
     * @return list<string>
     */
    public function tenantPermissions(): array
    {
        return array_values(array_filter(
            $this->permissions,
            static fn (string $permission): bool => ! str_starts_with($permission, 'platform.')
        ));
    }

    /**
     * Returns tenant staff role slugs (excludes owner and platform roles).
     *
     * @return list<string>
     */
    public function staffRoles(): array
    {
        $roles = [];

        foreach ($this->groupRoles as $slug => $definition) {
            if (($definition['scope'] ?? '') === 'tenant' && $slug !== 'owner') {
                $roles[] = $slug;
            }
        }

        return $roles;
    }
}
