<?= $this->extend('layouts/adminlte') ?>

<?= $this->section('content') ?>
<div class="row g-3">
    <div class="col-12">
        <div class="card card-outline card-dark">
            <div class="card-body">
                <h2 class="h5 mb-1">Platform Console</h2>
                <p class="text-body-secondary mb-0">Manage tenants, plans, and platform access from the clean root console.</p>
            </div>
        </div>
    </div>

    <?php if (function_exists('can') && can('platform.tenant.*')): ?>
        <div class="col-sm-6 col-xl-4">
            <div class="small-box text-bg-primary">
                <div class="inner">
                    <h3 class="fs-4 fw-semibold">Tenants</h3>
                    <p>Inspect, suspend, and assign plans</p>
                </div>
                <div class="small-box-icon"><i class="bi bi-buildings" aria-hidden="true"></i></div>
                <a href="<?= esc(site_url('tenants'), 'attr') ?>" class="small-box-footer link-light link-underline-opacity-0 link-underline-opacity-50-hover">
                    Manage tenants <i class="bi bi-arrow-right-circle ms-1" aria-hidden="true"></i>
                </a>
            </div>
        </div>
    <?php endif; ?>

    <?php if (function_exists('can') && can('platform.plan.*')): ?>
        <div class="col-sm-6 col-xl-4">
            <div class="small-box text-bg-success">
                <div class="inner">
                    <h3 class="fs-4 fw-semibold">Plans</h3>
                    <p>Subscription limits and modules</p>
                </div>
                <div class="small-box-icon"><i class="bi bi-card-list" aria-hidden="true"></i></div>
                <a href="<?= esc(site_url('plans'), 'attr') ?>" class="small-box-footer link-light link-underline-opacity-0 link-underline-opacity-50-hover">
                    Manage plans <i class="bi bi-arrow-right-circle ms-1" aria-hidden="true"></i>
                </a>
            </div>
        </div>
    <?php endif; ?>

    <?php if (function_exists('can') && can('platform.admin.*')): ?>
        <div class="col-sm-6 col-xl-4">
            <div class="small-box text-bg-secondary">
                <div class="inner">
                    <h3 class="fs-4 fw-semibold">Admins</h3>
                    <p>Platform administrator accounts</p>
                </div>
                <div class="small-box-icon"><i class="bi bi-person-badge" aria-hidden="true"></i></div>
                <a href="<?= esc(site_url('admins'), 'attr') ?>" class="small-box-footer link-light link-underline-opacity-0 link-underline-opacity-50-hover">
                    Manage admins <i class="bi bi-arrow-right-circle ms-1" aria-hidden="true"></i>
                </a>
            </div>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
