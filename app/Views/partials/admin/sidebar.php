<?php
declare(strict_types=1);

/**
 * AdminLTE 4 Permission-Aware Sidebar (`app/Views/partials/sidebar.php`)
 *
 * Uses menu_helper: can_menu(), can_header(), menu_active(), menu_open().
 * Devs arrange menu order directly here; helper gates by permission.
 *
 * @var string|null $tenantName
 * @var string|null $userName
 * @var string|null $userRole
 * @var bool        $isPlatformScope
 */
$brandTitle   = $tenantName ?? 'Repire';
$platformMode = $isPlatformScope ?? false;
?>
<aside class="app-sidebar bg-body-secondary shadow" data-bs-theme="dark">
    <div class="sidebar-brand">
        <a href="<?= esc(site_url('dashboard'), 'attr') ?>" class="brand-link text-decoration-none">
            <span class="brand-badge-icon me-2"><i class="bi bi-tools"></i></span>
            <span class="brand-text fw-semibold"><?= esc($brandTitle) ?></span>
        </a>
    </div>

    <div class="sidebar-wrapper">
        <nav class="mt-2" aria-label="Sidebar navigation">
            <ul class="nav sidebar-menu flex-column" data-lte-toggle="treeview" data-accordion="false">
                <?php if ($platformMode): ?>
                    <?= can_header('platform.tenant.*', 'PLATFORM SAAS') ?>
                    <?= can_menu('platform.tenant.*', '<li class="nav-item"><a href="' . esc(site_url('dashboard'), 'attr') . '" class="nav-link ' . menu_active('dashboard') . '"><i class="nav-icon bi bi-speedometer2"></i><p>Platform Dashboard</p></a></li>') ?>
                    <?= can_menu('platform.tenant.*', '<li class="nav-item"><a href="' . esc(site_url('tenants'), 'attr') . '" class="nav-link ' . menu_active('tenants') . '"><i class="nav-icon bi bi-buildings"></i><p>Tenants</p></a></li>') ?>
                    <?= can_menu('platform.plan.*', '<li class="nav-item"><a href="' . esc(site_url('plans'), 'attr') . '" class="nav-link ' . menu_active('plans') . '"><i class="nav-icon bi bi-card-list"></i><p>Plans</p></a></li>') ?>
                    <?= can_menu('platform.plan.*', '<li class="nav-item"><a href="' . esc(site_url('billing'), 'attr') . '" class="nav-link ' . menu_active('billing') . '"><i class="nav-icon bi bi-cash-stack"></i><p>Billing</p></a></li>') ?>
                    <?= can_menu('platform.admin.*', '<li class="nav-item"><a href="' . esc(site_url('admins'), 'attr') . '" class="nav-link ' . menu_active('admins') . '"><i class="nav-icon bi bi-person-badge"></i><p>Platform Admins</p></a></li>') ?>
                <?php else: ?>
                    <?= can_header(null, 'OPERATIONS') ?>
                    <?= can_menu(null, '<li class="nav-item"><a href="' . esc(site_url('dashboard'), 'attr') . '" class="nav-link ' . menu_active('dashboard') . '"><i class="nav-icon bi bi-speedometer2"></i><p>Dashboard</p></a></li>') ?>
                    <?= can_menu('pos.*', '<li class="nav-item"><a href="' . esc(site_url('pos'), 'attr') . '" class="nav-link ' . menu_active('pos') . '"><i class="nav-icon bi bi-calculator"></i><p>POS Register</p></a></li>', 'pos') ?>
                    <?= can_menu('repair.*', '<li class="nav-item"><a href="' . esc(site_url('repairs'), 'attr') . '" class="nav-link ' . menu_active('repairs') . '"><i class="nav-icon bi bi-wrench-adjustable-circle"></i><p>Repair Workbench</p></a></li>', 'repair') ?>

                    <?php
                    $showInventory  = tenant_feature_enabled('inventory') && (function_exists('can') ? can('inventory.*') : true);
                    $showAccounting = tenant_feature_enabled('accounting') && (function_exists('can') ? can('accounting.*') : true);
                    ?>
                    <?php if ($showInventory || $showAccounting): ?>
                        <li class="nav-header">STOCK &amp; FINANCE HUBS</li>
                    <?php endif; ?>
                    <?= can_menu('inventory.*', '<li class="nav-item"><a href="' . esc(site_url('inventory'), 'attr') . '" class="nav-link ' . menu_active('inventory') . '"><i class="nav-icon bi bi-box-seam"></i><p>Inventory &amp; Stock</p></a></li>', 'inventory') ?>
                    <?= can_menu('accounting.*', '<li class="nav-item"><a href="' . esc(site_url('accounting'), 'attr') . '" class="nav-link ' . menu_active('accounting') . '"><i class="nav-icon bi bi-cash-coin"></i><p>Accounting &amp; Cashups</p></a></li>', 'accounting') ?>

                    <?= can_header('customers.*|suppliers.*', 'PEOPLE DIRECTORY') ?>
                    <?= can_menu('customers.*', '<li class="nav-item"><a href="' . esc(site_url('customers'), 'attr') . '" class="nav-link ' . menu_active('customers') . '"><i class="nav-icon bi bi-people"></i><p>Customers</p></a></li>') ?>
                    <?= can_menu('suppliers.*', '<li class="nav-item"><a href="' . esc(site_url('suppliers'), 'attr') . '" class="nav-link ' . menu_active('suppliers') . '"><i class="nav-icon bi bi-truck"></i><p>Suppliers</p></a></li>') ?>

                    <?= can_header('branches.*|employee.*|settings.*', 'ORGANIZATION') ?>
                    <?= can_menu('branches.*', '<li class="nav-item"><a href="' . esc(site_url('branches'), 'attr') . '" class="nav-link ' . menu_active('branches') . '"><i class="nav-icon bi bi-shop-window"></i><p>Branches</p></a></li>') ?>
                    <?= can_menu('employee.*', '<li class="nav-item"><a href="' . esc(site_url('employee'), 'attr') . '" class="nav-link ' . menu_active('employee') . '"><i class="nav-icon bi bi-person-gear"></i><p>Staff &amp; Invites</p></a></li>') ?>
                    <?= can_menu('settings.*', '<li class="nav-item"><a href="' . esc(site_url('settings'), 'attr') . '" class="nav-link ' . menu_active('settings') . '"><i class="nav-icon bi bi-sliders"></i><p>Shop Settings</p></a></li>') ?>
                    <?= can_menu('settings.*', '<li class="nav-item"><a href="' . esc(site_url('subscription'), 'attr') . '" class="nav-link ' . menu_active('subscription') . '"><i class="nav-icon bi bi-credit-card"></i><p>Subscription</p></a></li>') ?>
                <?php endif; ?>
            </ul>
        </nav>
    </div>
</aside>