<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php
$subscriptionRow = is_array($subscription ?? null) ? $subscription : null;
$status = (string) ($subscriptionRow['status'] ?? 'none');
$statusBadge = match ($status) {
    'active' => 'text-bg-success',
    'expired', 'suspended' => 'text-bg-danger',
    'none' => 'text-bg-secondary',
    default => 'text-bg-warning',
};
?>
<div class="row g-3">
    <div class="col-lg-8 col-xl-7">
        <div class="card card-outline <?= ($expired ?? false) ? 'card-danger' : 'card-primary' ?>">
            <div class="card-header">
                <h3 class="card-title"><i class="bi bi-credit-card me-2" aria-hidden="true"></i>Subscription</h3>
                <div class="card-tools">
                    <span class="badge <?= esc($statusBadge, 'attr') ?>"><?= esc($status) ?></span>
                </div>
            </div>
            <div class="card-body">
                <?php if ($expired ?? false): ?>
                    <div class="alert alert-danger d-flex align-items-center" role="alert">
                        <i class="bi bi-exclamation-octagon-fill me-2" aria-hidden="true"></i>
                        <div>Your subscription has expired. The workspace is in read-only mode.</div>
                    </div>
                <?php endif; ?>

                <?php if ($subscriptionRow): ?>
                    <dl class="row mb-0">
                        <dt class="col-sm-4 text-body-secondary">Plan</dt>
                        <dd class="col-sm-8"><code><?= esc((string) ($subscriptionRow['plan_code'] ?? '')) ?></code></dd>

                        <dt class="col-sm-4 text-body-secondary">Status</dt>
                        <dd class="col-sm-8"><?= esc((string) ($subscriptionRow['status'] ?? '')) ?></dd>

                        <dt class="col-sm-4 text-body-secondary">Expires</dt>
                        <dd class="col-sm-8"><?= esc((string) ($subscriptionRow['expires_at'] ?? 'â€”')) ?></dd>

                        <dt class="col-sm-4 text-body-secondary">Branch limit</dt>
                        <dd class="col-sm-8 tabular-nums"><?= esc((string) ($branchLimit ?? '')) ?></dd>

                        <dt class="col-sm-4 text-body-secondary">Staff limit</dt>
                        <dd class="col-sm-8 tabular-nums"><?= esc((string) ($staffLimit ?? '')) ?></dd>

                        <dt class="col-sm-4 text-body-secondary mb-0">Enabled features</dt>
                        <dd class="col-sm-8 mb-0">
                            <?php foreach (($features ?? []) as $feature): ?>
                                <span class="badge text-bg-light border me-1 mb-1"><?= esc((string) $feature) ?></span>
                            <?php endforeach; ?>
                            <?php if (empty($features)): ?>
                                <span class="text-body-secondary">None</span>
                            <?php endif; ?>
                        </dd>
                    </dl>
                <?php else: ?>
                    <div class="text-body-secondary">No active subscription.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
