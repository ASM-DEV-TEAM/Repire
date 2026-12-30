<?php

declare(strict_types=1);

/**
 * AdminLTE 4 Main Content Shell (`app/Views/partials/content.php`)
 * Wraps the page header, flash alerts, and the main `content` view section.
 */
?>
<main class="app-main">
    <?= $this->include('partials/ui/page-header') ?>

    <div class="app-content pt-3 pb-4">
        <div class="container-fluid">
            <?= $this->include('partials/ui/flash') ?>
            <?= $this->renderSection('content') ?>
        </div>
    </div>
</main>
