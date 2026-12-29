<?php

declare(strict_types=1);

/**
 * AdminLTE 4 Permission-Aware Sidebar (`app/Views/partials/sidebar.php`)
 *
 * @var string|null $tenantName
 * @var string|null $userName
 * @var string|null $userRole
 * @var bool        $isPlatformScope
 */
$canCheck     = static fn (string $expr): bool => function_exists('can') && auth_user() !== null ? can($expr) : true;
$uriPath      = trim(service('uri')->getPath(), '/');
$isActivePath = static fn (string $prefix): string => str_starts_with($uriPath, trim($prefix, '/')) ? 'active' : '';
$brandTitle   = $tenantName ?? 'Repire';
$platformMode = $isPlatformScope ?? false;
?>
<aside class="app-sidebar bg-body-secondary shadow" data-bs-theme="dark">
    <div class="sidebar-brand">
        <a href="<?= esc(site_url($platformMode ? 'platform/dashboard' : 'app/dashboard'), 'attr') ?>" class="brand-link text-decoration-none">
            <span class="brand-badge-icon me-2">
                <i class="bi bi-tools"></i>
            </span>
            <span class="brand-text fw-semibold"><?= esc($brandTitle) ?></span>
        </a>
    </div>

    <div class="sidebar-wrapper">
        <nav class="mt-2" aria-label="Sidebar navigation">
            <ul class="nav sidebar-menu flex-column" data-lte-toggle="treeview" data-accordion="false">
                <?php if ($platformMode): ?>
                    <li class="nav-header">PLATFORM SAAS</li>
                    <?php if ($canCheck('platform.tenant.*')): ?>
                        <li class="nav-item">
                            <a href="<?= esc(site_url('platform/dashboard'), 'attr') ?>" class="nav-link <?= esc($isActivePath('platform/dashboard'), 'attr') ?>">
                                <i class="nav-icon bi bi-speedometer2"></i>
                                <p>Platform Dashboard</p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="<?= esc(site_url('platform/tenants'), 'attr') ?>" class="nav-link <?= esc($isActivePath('platform/tenants'), 'attr') ?>">
                                <i class="nav-icon bi bi-buildings"></i>
                                <p>Tenants</p>
                            </a>
                        </li>
                    <?php endif; ?>

                    <?php if ($canCheck('platform.admin.*')): ?>
                        <li class="nav-item">
                            <a href="<?= esc(site_url('platform/admins'), 'attr') ?>" class="nav-link <?= esc($isActivePath('platform/admins'), 'attr') ?>">
                                <i class="nav-icon bi bi-person-badge"></i>
                                <p>Platform Admins</p>
                            </a>
                        </li>
                    <?php endif; ?>
                <?php else: ?>
                    <li class="nav-header">OPERATIONS</li>
                    <li class="nav-item">
                        <a href="<?= esc(site_url('app/dashboard'), 'attr') ?>" class="nav-link <?= esc($isActivePath('app/dashboard'), 'attr') ?>">
                            <i class="nav-icon bi bi-speedometer2"></i>
                            <p>Dashboard</p>
                        </a>
                    </li>

                    <?php if ($canCheck('pos.*')): ?>
                        <li class="nav-item">
                            <a href="<?= esc(site_url('app/pos'), 'attr') ?>" class="nav-link <?= esc($isActivePath('app/pos'), 'attr') ?>">
                                <i class="nav-icon bi bi-calculator"></i>
                                <p>POS Register</p>
                            </a>
                        </li>
                    <?php endif; ?>

                    <?php if ($canCheck('repair.*')): ?>
                        <li class="nav-item">
                            <a href="<?= esc(site_url('app/repairs'), 'attr') ?>" class="nav-link <?= esc($isActivePath('app/repairs'), 'attr') ?>">
                                <i class="nav-icon bi bi-wrench-adjustable-circle"></i>
                                <p>Repair Workbench</p>
                            </a>
                        </li>
                    <?php endif; ?>

                    <?php if ($canCheck('inventory.*|accounting.*')): ?>
                        <li class="nav-header">STOCK &amp; FINANCE HUBS</li>
                    <?php endif; ?>

                    <?php if ($canCheck('inventory.*')): ?>
                        <li class="nav-item">
                            <a href="<?= esc(site_url('app/inventory'), 'attr') ?>" class="nav-link <?= esc($isActivePath('app/inventory'), 'attr') ?>">
                                <i class="nav-icon bi bi-box-seam"></i>
                                <p>Inventory &amp; Stock</p>
                            </a>
                        </li>
                    <?php endif; ?>

                    <?php if ($canCheck('accounting.*')): ?>
                        <li class="nav-item">
                            <a href="<?= esc(site_url('app/accounting'), 'attr') ?>" class="nav-link <?= esc($isActivePath('app/accounting'), 'attr') ?>">
                                <i class="nav-icon bi bi-cash-coin"></i>
                                <p>Accounting &amp; Cashups</p>
                            </a>
                        </li>
                    <?php endif; ?>

                    <?php if ($canCheck('people.*')): ?>
                        <li class="nav-header">PEOPLE DIRECTORY</li>
                    <?php endif; ?>

                    <?php if ($canCheck('people.customer.*')): ?>
                        <li class="nav-item">
                            <a href="<?= esc(site_url('app/customers'), 'attr') ?>" class="nav-link <?= esc($isActivePath('app/customers'), 'attr') ?>">
                                <i class="nav-icon bi bi-people"></i>
                                <p>Customers</p>
                            </a>
                        </li>
                    <?php endif; ?>

                    <?php if ($canCheck('people.supplier.*')): ?>
                        <li class="nav-item">
                            <a href="<?= esc(site_url('app/suppliers'), 'attr') ?>" class="nav-link <?= esc($isActivePath('app/suppliers'), 'attr') ?>">
                                <i class="nav-icon bi bi-truck"></i>
                                <p>Suppliers</p>
                            </a>
                        </li>
                    <?php endif; ?>

                    <?php if ($canCheck('branch.shop.*|staff.member.*|tenant.setting.*')): ?>
                        <li class="nav-header">ORGANIZATION</li>
                    <?php endif; ?>

                    <?php if ($canCheck('branch.shop.*')): ?>
                        <li class="nav-item">
                            <a href="<?= esc(site_url('app/branches'), 'attr') ?>" class="nav-link <?= esc($isActivePath('app/branches'), 'attr') ?>">
                                <i class="nav-icon bi bi-shop-window"></i>
                                <p>Branches</p>
                            </a>
                        </li>
                    <?php endif; ?>

                    <?php if ($canCheck('staff.member.*')): ?>
                        <li class="nav-item">
                            <a href="<?= esc(site_url('app/staff'), 'attr') ?>" class="nav-link <?= esc($isActivePath('app/staff'), 'attr') ?>">
                                <i class="nav-icon bi bi-person-gear"></i>
                                <p>Staff &amp; Invites</p>
                            </a>
                        </li>
                    <?php endif; ?>

                    <?php if ($canCheck('tenant.setting.*')): ?>
                        <li class="nav-item">
                            <a href="<?= esc(site_url('app/settings'), 'attr') ?>" class="nav-link <?= esc($isActivePath('app/settings'), 'attr') ?>">
                                <i class="nav-icon bi bi-sliders"></i>
                                <p>Shop Settings</p>
                            </a>
                        </li>
                    <?php endif; ?>
                <?php endif; ?>
            </ul>
        </nav>
    </div>
</aside>
