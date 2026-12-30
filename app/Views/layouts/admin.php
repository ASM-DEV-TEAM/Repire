<?php

declare(strict_types=1);

/**
 * AdminLTE 4 Master Backoffice Shell (`app/Views/layouts/admin.php`)
 * Cleanly composes the 5 separated UI regions:
 *  1. `partials/admin/header.php`    â€” Top application header
 *  2. `partials/navbar.php`    â€” Navigation items inside header (branch switcher, quick actions, profile)
 *  3. `partials/admin/sidebar.php`   â€” Permission-aware collapsible sidebar
 *  4. `partials/admin/content.php`   â€” Main content area (page header + flash + view content)
 *  5. `partials/admin/footer.php`    â€” Bottom footer
 *
 * @var string|null                                 $pageTitle
 * @var string|null                                 $pageSubtitle
 * @var list<array{label: string, url?: string}>    $breadcrumbs
 * @var list<array{label: string, url: string, class?: string, icon?: string}> $pageActions
 */
$security  = config('Security');
$titleText = isset($pageTitle) && $pageTitle !== '' ? $pageTitle . ' â€” Repire' : 'Repire';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <meta name="csrf-header" content="<?= esc($security->headerName, 'attr') ?>">
    <meta name="csrf-token" content="<?= esc(csrf_hash(), 'attr') ?>">
    <title><?= esc($titleText) ?></title>
    <script>
      (() => {
        'use strict';
        const root = document.documentElement;
        const STORAGE_KEY = 'lte-theme';
        let stored = null;
        try { stored = localStorage.getItem(STORAGE_KEY); } catch {}
        const authored = root.getAttribute('data-bs-theme');
        let resolved = 'light';
        if (stored === 'dark' || stored === 'light') resolved = stored;
        else if (stored !== 'auto' && (authored === 'dark' || authored === 'light')) resolved = authored;
        else if (globalThis.matchMedia && globalThis.matchMedia('(prefers-color-scheme: dark)').matches) resolved = 'dark';
        root.setAttribute('data-bs-theme', resolved);
        root.style.colorScheme = resolved;
      })();
    </script>

    <link rel="stylesheet" href="<?= esc(base_url('assets/adminlte/icons/bootstrap-icons.min.css'), 'attr') ?>">
    <link rel="stylesheet" href="<?= esc(base_url('assets/adminlte/css/adminlte.min.css'), 'attr') ?>">
    <link rel="stylesheet" href="<?= esc(base_url('assets/adminlte/plugins/tabulator/tabulator_bootstrap5.min.css'), 'attr') ?>">
    <link rel="stylesheet" href="<?= esc(base_url('assets/css/theme.css'), 'attr') ?>">
    <link rel="stylesheet" href="<?= esc(base_url('assets/css/repire.css'), 'attr') ?>">
    <?= $this->renderSection('styles') ?>
</head>
<body class="layout-fixed sidebar-expand-lg bg-body-tertiary">
<div class="app-wrapper">
    <?= $this->include('partials/admin/header') ?>
    <?= $this->include('partials/admin/sidebar') ?>
    <?= $this->include('partials/admin/content') ?>
    <?= $this->include('partials/admin/footer') ?>
</div>

<div class="toast-container position-fixed bottom-0 end-0 p-3" id="repire-toast-container"></div>

<script src="<?= esc(base_url('assets/adminlte/js/bootstrap.bundle.min.js'), 'attr') ?>"></script>
<script src="<?= esc(base_url('assets/adminlte/js/adminlte.min.js'), 'attr') ?>"></script>
<script src="<?= esc(base_url('assets/adminlte/plugins/tabulator/tabulator.min.js'), 'attr') ?>"></script>
<script src="<?= esc(base_url('assets/js/repire.js'), 'attr') ?>"></script>
<?= $this->renderSection('scripts') ?>
</body>
</html>


