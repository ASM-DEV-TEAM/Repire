<?php

declare(strict_types=1);

/**
 * Core permission catalog (core-owned).
 * Same structure as module fragments: app/Modules/<Module>/Config/Permissions.php
 *
 * Collected by Config\Auth at runtime together with module-owned fragments.
 *
 * @return list<string>
 */
return [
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

    // Tenant / core settings & organization
    'settings.view',
    'settings.update',
    'branches.view',
    'branches.create',
    'branches.update',
    'employee.view',
    'employee.create',
    'employee.invite',
    'employee.update',
    'employee.suspend',
    'employee.delete',
    'customers.view',
    'customers.create',
    'customers.update',
    'customers.delete',
    'suppliers.view',
    'suppliers.create',
    'suppliers.update',
    'suppliers.delete',

    // Accounting (core hub)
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
];
