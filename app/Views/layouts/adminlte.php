<?php

declare(strict_types=1);

/**
 * AdminLTE 4 Master Backoffice Shell (`app/Views/layouts/adminlte.php`)
 * Cleanly composes the 5 separated UI regions:
 *  1. `partials/header.php`    — Top application header
 *  2. `partials/navbar.php`    — Navigation items inside header (branch switcher, quick actions, profile)
 *  3. `partials/sidebar.php`   — Permission-aware collapsible sidebar
 *  4. `partials/content.php`   — Main content area (page header + flash + view content)
 *  5. `partials/footer.php`    — Bottom footer
 *
 * @var string|null                                 $pageTitle
 * @var string|null                                 $pageSubtitle
 * @var list<array{label: string, url?: string}>    $breadcrumbs
 * @var list<array{label: string, url: string, class?: string, icon?: string}> $pageActions
 */
$security  = config('Security');
$titleText = isset($pageTitle) && $pageTitle !== '' ? $pageTitle . ' — Repire' : 'Repire';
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
<body class="layout-fixed sidebar-expand-lg bg-body-tertiary">
<div class="app-wrapper">
    <?= $this->include('partials/header') ?>
    <?= $this->include('partials/sidebar') ?>
    <?= $this->include('partials/content') ?>
    <?= $this->include('partials/footer') ?>
</div>

<div class="toast-container position-fixed bottom-0 end-0 p-3" id="repire-toast-container"></div>

<script src="<?= esc(base_url('assets/adminlte/js/bootstrap.bundle.min.js'), 'attr') ?>"></script>
<script src="<?= esc(base_url('assets/adminlte/js/adminlte.min.js'), 'attr') ?>"></script>
<script src="<?= esc(base_url('assets/js/repire.js'), 'attr') ?>"></script>
<?= $this->renderSection('scripts') ?>
</body>
</html>
