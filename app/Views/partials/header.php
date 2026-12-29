<?php

declare(strict_types=1);

/**
 * AdminLTE 4 Top Header Shell (`app/Views/partials/header.php`)
 * Houses the sidebar toggle, mobile brand, and delegates navigation links to `partials/navbar.php`.
 *
 * @var string|null $tenantName
 * @var bool        $isPlatformScope
 */
$brandTitle   = $tenantName ?? 'Repire';
$platformMode = $isPlatformScope ?? false;
?>
<header class="app-header navbar navbar-expand bg-body border-bottom shadow-sm">
    <div class="container-fluid">
        <!-- Header Left: Sidebar Toggle & Compact Brand -->
        <div class="d-flex align-items-center">
            <a class="nav-link px-2 me-1" data-lte-toggle="sidebar" href="#" role="button" aria-label="Toggle sidebar">
                <i class="bi bi-list fs-4"></i>
            </a>

            <a href="<?= esc(site_url($platformMode ? 'platform/dashboard' : 'app/dashboard'), 'attr') ?>"
               class="navbar-brand m-0 me-3 d-lg-none fw-semibold text-decoration-none">
                <span class="brand-badge-icon me-1">
                    <i class="bi bi-tools"></i>
                </span>
                <?= esc($brandTitle) ?>
            </a>

            <?php if ($platformMode): ?>
                <span class="badge text-bg-dark d-none d-md-inline-flex align-items-center gap-1">
                    <i class="bi bi-shield-lock"></i>
                    Platform Console
                </span>
            <?php else: ?>
                <span class="badge text-bg-light border d-none d-md-inline-flex align-items-center gap-1 d-lg-none">
                    <i class="bi bi-shop text-primary"></i>
                    <?= esc($tenantName ?? 'Repire') ?>
                </span>
            <?php endif; ?>
        </div>

        <!-- Header Right: Navigation Bar Items (Branch Switcher, Quick Actions, User Menu) -->
        <?= $this->include('partials/navbar') ?>
    </div>
</header>
