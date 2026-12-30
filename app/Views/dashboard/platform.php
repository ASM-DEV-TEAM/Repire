<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<?php $can = static fn (string $expr): bool => function_exists('can') && can($expr); ?>
<div class="row g-3">
    <div class="col-12">
        <div class="card card-dark card-outline mb-0">
            <div class="card-header">
                <h3 class="card-title"><i class="bi bi-shield-lock me-2"></i>Platform Console</h3>
            </div>
            <div class="card-body">
                <p class="text-body-secondary mb-0">Manage tenants, plans, and platform access from the clean root console.</p>
            </div>
        </div>
    </div>

    <?php if ($can('platform.tenant.*')): ?>
        <div class="col-sm-6 col-xl-4">
            <div class="small-box text-bg-primary">
                <div class="inner">
                    <h3 class="mb-1">Tenants</h3>
                    <p>Inspect, suspend, and assign plans</p>
                </div>
                <div class="small-box-icon"><i class="bi bi-buildings"></i></div>
                <a href="<?= esc(site_url('tenants'), 'attr') ?>" class="small-box-footer link-light link-underline-opacity-0 link-underline-opacity-50-hover">
                    Manage tenants <i class="bi bi-arrow-right-circle ms-1"></i>
                </a>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($can('platform.plan.*')): ?>
        <div class="col-sm-6 col-xl-4">
            <div class="small-box text-bg-success">
                <div class="inner">
                    <h3 class="mb-1">Plans</h3>
                    <p>Subscription limits and modules</p>
                </div>
                <div class="small-box-icon"><i class="bi bi-card-list"></i></div>
                <a href="<?= esc(site_url('plans'), 'attr') ?>" class="small-box-footer link-light link-underline-opacity-0 link-underline-opacity-50-hover">
                    Manage plans <i class="bi bi-arrow-right-circle ms-1"></i>
                </a>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($can('platform.admin.*')): ?>
        <div class="col-sm-6 col-xl-4">
            <div class="small-box text-bg-secondary">
                <div class="inner">
                    <h3 class="mb-1">Admins</h3>
                    <p>Platform administrator accounts</p>
                </div>
                <div class="small-box-icon"><i class="bi bi-person-badge"></i></div>
                <a href="<?= esc(site_url('admins'), 'attr') ?>" class="small-box-footer link-light link-underline-opacity-0 link-underline-opacity-50-hover">
                    Manage admins <i class="bi bi-arrow-right-circle ms-1"></i>
                </a>
            </div>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>

