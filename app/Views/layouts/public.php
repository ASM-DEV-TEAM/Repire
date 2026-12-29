<?php

declare(strict_types=1);

/**
 * Clean Centered Public Layout (`app/Views/layouts/public.php`)
 * Used for Login, Tenant Self-Registration, Staff Invite Acceptance, and Public Repair Tracking.
 *
 * @var string|null $pageTitle
 * @var string|null $cardSize  'sm' | 'md' | 'lg'
 * @var string|null $brandName
 */
$security  = config('Security');
$titleText = isset($pageTitle) && $pageTitle !== '' ? $pageTitle . ' — Repire' : 'Repire';
$size      = in_array($cardSize ?? 'sm', ['sm', 'md', 'lg'], true) ? ($cardSize ?? 'sm') : 'sm';
$brand     = $brandName ?? 'Repire';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-header" content="<?= esc($security->headerName, 'attr') ?>">
    <meta name="csrf-token" content="<?= esc(csrf_hash(), 'attr') ?>">
    <title><?= esc($titleText) ?></title>

    <link rel="stylesheet" href="<?= esc(base_url('assets/adminlte/icons/bootstrap-icons.min.css'), 'attr') ?>">
    <link rel="stylesheet" href="<?= esc(base_url('assets/adminlte/css/adminlte.min.css'), 'attr') ?>">
    <link rel="stylesheet" href="<?= esc(base_url('assets/css/repire.css'), 'attr') ?>">
    <?= $this->renderSection('styles') ?>
</head>
<body class="bg-body-tertiary">
<div class="repire-public-shell">
    <div class="container">
        <div class="text-center mb-4">
            <a href="<?= esc(site_url('/'), 'attr') ?>" class="text-decoration-none text-dark d-inline-flex align-items-center gap-2">
                <span class="brand-badge-icon shadow-sm">
                    <i class="bi bi-tools"></i>
                </span>
                <span class="fs-4 fw-bold tracking-tight"><?= esc($brand) ?></span>
            </a>
        </div>

        <div class="card shadow-sm repire-public-card repire-public-card--<?= esc($size, 'attr') ?>">
            <div class="card-body p-4">
                <?= $this->include('partials/flash') ?>
                <?= $this->renderSection('content') ?>
            </div>
        </div>

        <p class="text-center text-body-secondary small mt-4 mb-0">
            Powered by <strong>Repire</strong> &mdash; Repair Shop &amp; POS Management
        </p>
    </div>
</div>

<script src="<?= esc(base_url('assets/adminlte/js/bootstrap.bundle.min.js'), 'attr') ?>"></script>
<script src="<?= esc(base_url('assets/js/repire.js'), 'attr') ?>"></script>
<?= $this->renderSection('scripts') ?>
</body>
</html>
