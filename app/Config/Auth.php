<?php

declare(strict_types=1);

namespace Config;

use CodeIgniter\Config\BaseConfig;
use RuntimeException;

/**
 * Authentication settings and core role presets.
 *
 * Permission catalog is runtime-composed:
 * - Core permissions: app/Config/Permissions.php
 * - Module permissions: app/Modules/<Module>/Config/Permissions.php
 *
 * groupRoles[].permissions[] are core defaults and may reference any pattern
 * present in the composed catalog.
 */
class Auth extends BaseConfig
{
    /** Maximum failed attempts per email + IP bucket. */
    public int $loginMaxAttempts = 5;

    /** Rolling token-bucket window in seconds for login throttling. */
    public int $loginLockoutSeconds = 60;

    /** Default invite link lifetime in hours. */
    public int $inviteTtlHours = 72;

    /** Session keys used by AuthService. */
    public string $sessionUserKey = 'auth_user_id';
    public string $sessionBranchKey = 'active_branch_id';

    /**
     * Full permission catalog (lowercase dot notation).
     * Populated from core + module-owned fragments.
     *
     * @var list<string>
     */
    public array $permissions = [];

    /**
     * Base role presets.
     *
     * @var array<string, array{scope: string, label: string, permissions: list<string>}>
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
            'permissions' => ['*'],
        ],
        'manager' => [
            'scope'       => 'tenant',
            'label'       => 'Branch Manager',
            'permissions' => [
                'people.*', 'inventory.*', 'repair.*', 'pos.*',
                'accounting.account.view', 'accounting.shift.*',
                'accounting.payment.*', 'accounting.expense.*', 'accounting.ledger.view',
                'employee.view', 'employee.invite',
            ],
        ],
        'technician' => [
            'scope'       => 'tenant',
            'label'       => 'Repair Technician',
            'permissions' => [
                'customers.view',
                'repair.device.*', 'repair.ticket.view', 'repair.ticket.update',
                'repair.diagnostic.*', 'repair.part.*', 'repair.status.transition',
                'inventory.item.view', 'inventory.stock.view', 'inventory.stock.consume',
            ],
        ],
        'receptionist' => [
            'scope'       => 'tenant',
            'label'       => 'Front Desk / Receptionist',
            'permissions' => [
                'customers.*',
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
            'permissions' => [
                'customers.*',
                'pos.sale.view', 'pos.sale.create', 'pos.sale.suspend', 'pos.discount.apply',
                'repair.ticket.view',
                'accounting.shift.open', 'accounting.shift.close', 'accounting.payment.collect',
                'inventory.item.view', 'inventory.stock.view',
            ],
        ],
    ];

    public function __construct()
    {
        parent::__construct();

        $this->permissions = $this->collectPermissions();
    }

    /** @return list<string> */
    public function platformPermissions(): array
    {
        return array_values(array_filter(
            $this->permissions,
            static fn (string $permission): bool => str_starts_with($permission, 'platform.')
        ));
    }

    /** @return list<string> */
    public function tenantPermissions(): array
    {
        return array_values(array_filter(
            $this->permissions,
            static fn (string $permission): bool => ! str_starts_with($permission, 'platform.')
        ));
    }

    /**
     * Tenant staff role slugs (excludes owner and platform roles).
     *
     * @return list<string>
     */
    public function employeeRoles(): array
    {
        $roles = [];

        foreach ($this->groupRoles as $slug => $definition) {
            if (($definition['scope'] ?? '') === 'tenant' && $slug !== 'owner') {
                $roles[] = $slug;
            }
        }

        return $roles;
    }

    /**
     * Normalizes legacy role slugs to canonical slugs.
     */
    public function normalizeGroupRole(string $role): string
    {
        $role = strtolower(trim($role));

        return match ($role) {
            'branch_manager' => 'manager',
            default => $role,
        };
    }

    /** @return list<string> */
    private function collectPermissions(): array
    {
        $catalog = [];
        $seen    = [];

        $this->appendPermissionFile($catalog, $seen, APPPATH . 'Config/Permissions.php');

        foreach ($this->discoverModulePermissionFiles() as $module => $file) {
            $this->appendPermissionFile($catalog, $seen, $file, strtolower($module));
        }

        return $catalog;
    }

    /**
     * @param list<string>          $catalog
     * @param array<string, string> $seen
     */
    private function appendPermissionFile(array &$catalog, array &$seen, string $file, ?string $moduleSlug = null): void
    {
        $permissions = require $file;
        if (! is_array($permissions)) {
            throw new RuntimeException(sprintf('Permission file must return an array: %s', $file));
        }

        foreach ($permissions as $permission) {
            $this->assertPermission($permission, $file);
            $this->assertUniquePermission($permission, $file, $seen);

            if ($moduleSlug !== null) {
                $this->assertModulePermissionOwnership($permission, $moduleSlug, $file);
            }

            $seen[$permission] = $file;
            $catalog[]         = $permission;
        }
    }

    /** @return array<string, string> module name => file path */
    private function discoverModulePermissionFiles(): array
    {
        $files = glob(APPPATH . 'Modules/*/Config/Permissions.php') ?: [];
        sort($files, SORT_STRING);

        $discovered = [];
        foreach ($files as $file) {
            $module = basename(dirname($file, 2));
            if ($module !== '' && $module !== '.' && $module !== '..') {
                $discovered[$module] = $file;
            }
        }

        return $discovered;
    }

    /** @param array<string, string> $seen */
    private function assertUniquePermission(string $permission, string $source, array $seen): void
    {
        if (isset($seen[$permission])) {
            throw new RuntimeException(sprintf(
                'Duplicate permission "%s" in %s (already defined in %s).',
                $permission,
                $source,
                $seen[$permission]
            ));
        }
    }

    private function assertPermission(mixed $permission, string $source): void
    {
        if (! is_string($permission) || preg_match('/^[a-z][a-z0-9_]*(\.[a-z][a-z0-9_]*){1,2}$/', $permission) !== 1) {
            $label = is_string($permission) ? $permission : get_debug_type($permission);

            throw new RuntimeException(sprintf(
                'Invalid permission "%s" in %s. Expected lowercase dot notation (module.action or module.resource.action).',
                $label,
                $source
            ));
        }
    }

    private function assertModulePermissionOwnership(string $permission, string $moduleSlug, string $source): void
    {
        $prefix = $moduleSlug . '.';
        if (str_starts_with($permission, $prefix)) {
            return;
        }

        throw new RuntimeException(sprintf(
            'Module permission "%s" in %s must start with "%s".',
            $permission,
            $source,
            $prefix
        ));
    }
}
