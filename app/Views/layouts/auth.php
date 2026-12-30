<?php

declare(strict_types=1);

/**
 * Auth/Secure Layout (`app/Views/layouts/auth.php`)
 * Native AdminLTE 4 login/register card baseline (v4.10.5), adapted for Repire.
 * Used for Login, Tenant Self-Registration, and Staff Invite Acceptance.
 *
 * @var string|null $pageTitle
 * @var string|null $cardSize  'sm' | 'md' | 'lg'
 * @var string|null $brandName
 */
helper('app');

$security  = config('Security');
$titleText = isset($pageTitle) && $pageTitle !== '' ? $pageTitle . ' — Repire' : 'Repire';
$size      = in_array($cardSize ?? 'sm', ['sm', 'md', 'lg'], true) ? ($cardSize ?? 'sm') : 'sm';
$brand     = $brandName ?? 'Repire';
$version   = app_version();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-header" content="<?= esc($security->headerName, 'attr') ?>">
    <meta name="csrf-token" content="<?= esc(csrf_hash(), 'attr') ?>">
    <title><?= esc($titleText) ?></title>

    <link rel="stylesheet" href="<?= esc(base_url('assets/adminlte/icons/bootstrap-icons.min.css'), 'attr') ?>?v=<?= esc($version, 'attr') ?>">
    <link rel="stylesheet" href="<?= esc(base_url('assets/adminlte/css/adminlte.min.css'), 'attr') ?>?v=<?= esc($version, 'attr') ?>">
    <link rel="stylesheet" href="<?= esc(base_url('assets/css/theme.css'), 'attr') ?>?v=<?= esc($version, 'attr') ?>">
    <link rel="stylesheet" href="<?= esc(base_url('assets/css/repire.css'), 'attr') ?>?v=<?= esc($version, 'attr') ?>">
    <?= $this->renderSection('styles') ?>
</head>
<body class="login-page bg-body-secondary repire-public-page">
<div class="login-box repire-public-box repire-public-box--<?= esc($size, 'attr') ?>">
    <div class="card card-outline card-primary shadow-sm">
        <div class="card-header text-center py-3">
            <a href="<?= esc(site_url('/'), 'attr') ?>" class="link-dark text-decoration-none d-inline-flex align-items-center gap-2 justify-content-center">
                <span class="brand-badge-icon shadow-sm">
                    <i class="bi bi-tools" aria-hidden="true"></i>
                </span>
                <span class="fs-3 fw-bold"><?= esc($brand) ?></span>
            </a>
        </div>
        <div class="card-body login-card-body p-4">
            <?= $this->include('partials/ui/auth-flash') ?>
            <?= $this->renderSection('content') ?>
        </div>
    </div>
    <p class="text-center text-body-secondary small mt-3 mb-0">
        Powered by <strong>Repire</strong> &mdash; Repair Shop &amp; POS Management
    </p>
</div>

<script src="<?= esc(base_url('assets/adminlte/js/bootstrap.bundle.min.js'), 'attr') ?>?v=<?= esc($version, 'attr') ?>"></script>
<script src="<?= esc(base_url('assets/js/repire.js'), 'attr') ?>?v=<?= esc($version, 'attr') ?>"></script>
<script>
(() => {
    'use strict';
    document.querySelectorAll('.needs-validation').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        }, false);
    });
})();
</script>
<?= $this->renderSection('scripts') ?>
</body>
</html>
