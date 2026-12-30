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
            <?php if (is_array($subscriptionBanner ?? null)): ?>
                <?php if (! empty($subscriptionBanner['readOnly'])): ?>
                    <div class="alert alert-danger d-flex align-items-center" role="alert">
                        <i class="bi bi-exclamation-octagon-fill me-2" aria-hidden="true"></i>
                        <div>Subscription expired. Workspace is in read-only mode. <a href="<?= esc(site_url('subscription'), 'attr') ?>" class="alert-link">Renew now</a>.</div>
                    </div>
                <?php elseif (! empty($subscriptionBanner['expired'])): ?>
                    <div class="alert alert-warning d-flex align-items-center" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-2" aria-hidden="true"></i>
                        <div>Subscription expired (grace period). <a href="<?= esc(site_url('subscription'), 'attr') ?>" class="alert-link">Renew now</a> to avoid read-only mode.</div>
                    </div>
                <?php elseif (! empty($subscriptionBanner['isTrial']) && is_int($subscriptionBanner['daysRemaining'] ?? null) && $subscriptionBanner['daysRemaining'] <= 7): ?>
                    <div class="alert alert-info d-flex align-items-center" role="alert">
                        <i class="bi bi-stars me-2" aria-hidden="true"></i>
                        <div>Free trial ends in <?= esc((string) max(0, (int) $subscriptionBanner['daysRemaining'])) ?> day(s). <a href="<?= esc(site_url('subscription'), 'attr') ?>" class="alert-link">Choose a plan</a>.</div>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
            <?= $this->renderSection('content') ?>
        </div>
    </div>
</main>
