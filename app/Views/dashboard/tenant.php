<?= $this->extend('layouts/adminlte') ?>

<?= $this->section('content') ?>
<?php
$userName = (string) (is_array($currentUser ?? null) ? ($currentUser['full_name'] ?? '') : ($currentUser->full_name ?? ''));
$branchName = (string) (is_array($activeBranch ?? null) ? ($activeBranch['name'] ?? 'Main Branch') : 'Main Branch');
?>
<div class="row g-3">
    <div class="col-12">
        <div class="card card-outline card-primary">
            <div class="card-body d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
                <div>
                    <h2 class="h5 mb-1">Welcome, <?= esc($userName !== '' ? $userName : 'User') ?></h2>
                    <p class="text-body-secondary mb-0">
                        <i class="bi bi-shop me-1" aria-hidden="true"></i>Active branch: <span class="fw-medium text-body"><?= esc($branchName) ?></span>
                    </p>
                </div>
                <div class="text-md-end small text-body-secondary">
                    <i class="bi bi-calendar3 me-1" aria-hidden="true"></i><?= esc(date('Y-m-d')) ?>
                </div>
            </div>
        </div>
    </div>

    <?php if (function_exists('can') && can('repair.ticket.*')): ?>
        <div class="col-sm-6 col-xl-3">
            <div class="small-box text-bg-primary">
                <div class="inner">
                    <h3 class="fs-4 fw-semibold">Repairs</h3>
                    <p>Ticket intake and workbench</p>
                </div>
                <div class="small-box-icon"><i class="bi bi-wrench-adjustable-circle" aria-hidden="true"></i></div>
                <a href="<?= esc(site_url('repairs'), 'attr') ?>" class="small-box-footer link-light link-underline-opacity-0 link-underline-opacity-50-hover">
                    Open repairs <i class="bi bi-arrow-right-circle ms-1" aria-hidden="true"></i>
                </a>
            </div>
        </div>
    <?php endif; ?>

    <?php if (function_exists('can') && can('pos.sale.*')): ?>
        <div class="col-sm-6 col-xl-3">
            <div class="small-box text-bg-success">
                <div class="inner">
                    <h3 class="fs-4 fw-semibold">POS</h3>
                    <p>Sales register and checkout</p>
                </div>
                <div class="small-box-icon"><i class="bi bi-calculator" aria-hidden="true"></i></div>
                <a href="<?= esc(site_url('pos'), 'attr') ?>" class="small-box-footer link-light link-underline-opacity-0 link-underline-opacity-50-hover">
                    Open POS <i class="bi bi-arrow-right-circle ms-1" aria-hidden="true"></i>
                </a>
            </div>
        </div>
    <?php endif; ?>

    <?php if (function_exists('can') && can('inventory.item.*|inventory.stock.*')): ?>
        <div class="col-sm-6 col-xl-3">
            <div class="small-box text-bg-warning">
                <div class="inner">
                    <h3 class="fs-4 fw-semibold">Inventory</h3>
                    <p>Stock, receivings, and items</p>
                </div>
                <div class="small-box-icon"><i class="bi bi-box-seam" aria-hidden="true"></i></div>
                <a href="<?= esc(site_url('inventory'), 'attr') ?>" class="small-box-footer link-dark link-underline-opacity-0 link-underline-opacity-50-hover">
                    Open inventory <i class="bi bi-arrow-right-circle ms-1" aria-hidden="true"></i>
                </a>
            </div>
        </div>
    <?php endif; ?>

    <?php if (function_exists('can') && can('accounting.*')): ?>
        <div class="col-sm-6 col-xl-3">
            <div class="small-box text-bg-secondary">
                <div class="inner">
                    <h3 class="fs-4 fw-semibold">Accounting</h3>
                    <p>Cashups, expenses, and ledger</p>
                </div>
                <div class="small-box-icon"><i class="bi bi-cash-coin" aria-hidden="true"></i></div>
                <a href="<?= esc(site_url('accounting'), 'attr') ?>" class="small-box-footer link-light link-underline-opacity-0 link-underline-opacity-50-hover">
                    Open accounting <i class="bi bi-arrow-right-circle ms-1" aria-hidden="true"></i>
                </a>
            </div>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
