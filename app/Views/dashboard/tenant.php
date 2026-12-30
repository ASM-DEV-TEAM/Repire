<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<?php
$userName = (string) (is_array($currentUser ?? null) ? ($currentUser['full_name'] ?? '') : ($currentUser->full_name ?? ''));
$branchName = (string) (is_array($activeBranch ?? null) ? ($activeBranch['name'] ?? 'Main Branch') : 'Main Branch');
$can = static fn (string $expr): bool => function_exists('can') && can($expr);
?>
<div class="row g-3">
    <div class="col-12">
        <div class="card card-primary card-outline mb-0">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="bi bi-speedometer2 me-2"></i>Welcome, <?= esc($userName !== '' ? $userName : 'User') ?>
                </h3>
                <div class="card-tools">
                    <span class="badge text-bg-light border">
                        <i class="bi bi-calendar3 me-1"></i><?= esc(date('Y-m-d')) ?>
                    </span>
                </div>
            </div>
            <div class="card-body">
                <p class="mb-0 text-body-secondary">
                    <i class="bi bi-shop me-1 text-primary"></i>
                    Active branch: <span class="fw-semibold text-body"><?= esc($branchName) ?></span>
                </p>
            </div>
        </div>
    </div>

    <?php if ($can('repair.ticket.*')): ?>
        <div class="col-sm-6 col-xl-3">
            <div class="small-box text-bg-primary">
                <div class="inner">
                    <h3 class="mb-1">Repairs</h3>
                    <p>Ticket intake and workbench</p>
                </div>
                <div class="small-box-icon"><i class="bi bi-wrench-adjustable-circle"></i></div>
                <a href="<?= esc(site_url('repairs'), 'attr') ?>" class="small-box-footer link-light link-underline-opacity-0 link-underline-opacity-50-hover">
                    Open repairs <i class="bi bi-arrow-right-circle ms-1"></i>
                </a>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($can('pos.sale.*')): ?>
        <div class="col-sm-6 col-xl-3">
            <div class="small-box text-bg-success">
                <div class="inner">
                    <h3 class="mb-1">POS</h3>
                    <p>Sales register and checkout</p>
                </div>
                <div class="small-box-icon"><i class="bi bi-calculator"></i></div>
                <a href="<?= esc(site_url('pos'), 'attr') ?>" class="small-box-footer link-light link-underline-opacity-0 link-underline-opacity-50-hover">
                    Open POS <i class="bi bi-arrow-right-circle ms-1"></i>
                </a>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($can('inventory.item.*|inventory.stock.*')): ?>
        <div class="col-sm-6 col-xl-3">
            <div class="small-box text-bg-warning">
                <div class="inner">
                    <h3 class="mb-1">Inventory</h3>
                    <p>Stock, receivings, and items</p>
                </div>
                <div class="small-box-icon"><i class="bi bi-box-seam"></i></div>
                <a href="<?= esc(site_url('inventory'), 'attr') ?>" class="small-box-footer link-dark link-underline-opacity-0 link-underline-opacity-50-hover">
                    Open inventory <i class="bi bi-arrow-right-circle ms-1"></i>
                </a>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($can('accounting.*')): ?>
        <div class="col-sm-6 col-xl-3">
            <div class="small-box text-bg-secondary">
                <div class="inner">
                    <h3 class="mb-1">Accounting</h3>
                    <p>Cashups, expenses, and ledger</p>
                </div>
                <div class="small-box-icon"><i class="bi bi-cash-coin"></i></div>
                <a href="<?= esc(site_url('accounting'), 'attr') ?>" class="small-box-footer link-light link-underline-opacity-0 link-underline-opacity-50-hover">
                    Open accounting <i class="bi bi-arrow-right-circle ms-1"></i>
                </a>
            </div>
        </div>
    <?php endif; ?>
</div>

<div class="row g-3 mt-1">
    <div class="col-lg-7">
        <div class="card mb-0">
            <div class="card-header">
                <h3 class="card-title"><i class="bi bi-lightning-charge me-2 text-primary"></i>Quick Actions</h3>
            </div>
            <div class="card-body">
                <div class="d-flex flex-wrap gap-2">
                    <?php if ($can('repair.ticket.create')): ?>
                        <a href="<?= esc(site_url('repairs/create'), 'attr') ?>" class="btn btn-primary">
                            <i class="bi bi-plus-lg me-1"></i>New Repair Ticket
                        </a>
                    <?php endif; ?>
                    <?php if ($can('pos.sale.create')): ?>
                        <a href="<?= esc(site_url('pos'), 'attr') ?>" class="btn btn-success">
                            <i class="bi bi-calculator me-1"></i>Open POS Register
                        </a>
                    <?php endif; ?>
                    <?php if ($can('customers.*')): ?>
                        <a href="<?= esc(site_url('customers'), 'attr') ?>" class="btn btn-outline-secondary">
                            <i class="bi bi-people me-1"></i>Customers
                        </a>
                    <?php endif; ?>
                    <?php if ($can('inventory.item.*|inventory.stock.*')): ?>
                        <a href="<?= esc(site_url('inventory'), 'attr') ?>" class="btn btn-outline-secondary">
                            <i class="bi bi-box-seam me-1"></i>Inventory
                        </a>
                    <?php endif; ?>
                </div>
                <p class="text-body-secondary small mt-3 mb-0">
                    Use the sidebar for full module navigation. Actions shown here respect your permissions.
                </p>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card mb-0">
            <div class="card-header">
                <h3 class="card-title"><i class="bi bi-info-circle me-2 text-primary"></i>Workspace</h3>
            </div>
            <div class="card-body p-0">
                <ul class="list-group list-group-flush">
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-shop me-2 text-body-secondary"></i>Active branch</span>
                        <span class="fw-medium"><?= esc($branchName) ?></span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-person-badge me-2 text-body-secondary"></i>Signed in as</span>
                        <span class="fw-medium"><?= esc($userName !== '' ? $userName : 'User') ?></span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-shield-check me-2 text-body-secondary"></i>UI mode</span>
                        <span class="badge text-bg-primary">AdminLTE 4 Native</span>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

