<?php

declare(strict_types=1);

/** @var CodeIgniter\View\View $this */
?>
<?= $this->extend('layouts/public') ?>

<?= $this->section('content') ?>
<div class="text-center py-2">
    <span class="badge text-bg-primary mb-2 px-3 py-2">Multi-Tenant Repair &amp; POS SaaS</span>
    <h1 class="h4 fw-bold mb-2">Repire Foundation Ready</h1>
    <p class="text-body-secondary mb-4">
        CodeIgniter 4 + AdminLTE 4 + Pragmatic Hybrid HMVC kernel is online.
    </p>

    <div class="row g-2 text-start small mb-3">
        <div class="col-sm-6">
            <div class="p-3 rounded border bg-body-tertiary h-100">
                <div class="fw-semibold mb-1"><i class="bi bi-wrench-adjustable-circle text-primary me-1"></i>Repair Workbench</div>
                <div class="text-body-secondary">Ticket intake, diagnostics, spare part requisitions &amp; live tracking.</div>
            </div>
        </div>
        <div class="col-sm-6">
            <div class="p-3 rounded border bg-body-tertiary h-100">
                <div class="fw-semibold mb-1"><i class="bi bi-calculator text-success me-1"></i>OSPOS Register</div>
                <div class="text-body-secondary">Retail POS, suspended bills, cashups &amp; immutable stock/finance ledgers.</div>
            </div>
        </div>
    </div>

    <div class="d-grid gap-2 d-sm-flex justify-content-sm-center mt-4">
        <?php if (auth_user() !== null): ?>
            <a href="<?= esc(site_url('dashboard'), 'attr') ?>" class="btn btn-primary">
                <i class="bi bi-speedometer2 me-1" aria-hidden="true"></i>Go to Dashboard
            </a>
        <?php else: ?>
            <a href="<?= esc(site_url('login'), 'attr') ?>" class="btn btn-primary">
                <i class="bi bi-box-arrow-in-right me-1" aria-hidden="true"></i>Sign In
            </a>
            <a href="<?= esc(site_url('register'), 'attr') ?>" class="btn btn-outline-primary">
                <i class="bi bi-building-add me-1" aria-hidden="true"></i>Create Organization
            </a>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection() ?>
