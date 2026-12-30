<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php
$subscriptionRow = is_array($subscription ?? null) ? $subscription : null;
$status = (string) ($subscriptionRow['status'] ?? 'none');
$statusBadge = match ($status) {
    'active' => 'text-bg-success',
    'trialing' => 'text-bg-info',
    'expired', 'suspended' => 'text-bg-danger',
    'none' => 'text-bg-secondary',
    default => 'text-bg-warning',
};
$daysRemaining = $daysRemaining ?? null;
$plans = is_array($plans ?? null) ? $plans : [];
$orders = is_array($orders ?? null) ? $orders : [];
$currencyCode = 'THB';
?>
<div class="row g-3">
    <div class="col-lg-5">
        <div class="card card-outline <?= ($expired ?? false) ? 'card-danger' : 'card-primary' ?>">
            <div class="card-header">
                <h3 class="card-title"><i class="bi bi-credit-card me-2" aria-hidden="true"></i>Subscription</h3>
                <div class="card-tools">
                    <span class="badge <?= esc($statusBadge, 'attr') ?>"><?= esc($status) ?></span>
                </div>
            </div>
            <div class="card-body">
                <?php if (session('error')): ?>
                    <div class="alert alert-danger py-2"><?= esc((string) session('error')) ?></div>
                <?php endif; ?>
                <?php if (session('success')): ?>
                    <div class="alert alert-success py-2"><?= esc((string) session('success')) ?></div>
                <?php endif; ?>

                <?php if (($expired ?? false) && ! ($readOnly ?? false)): ?>
                    <div class="alert alert-warning d-flex align-items-center" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-2" aria-hidden="true"></i>
                        <div>Subscription expired. You are in grace period — please renew to avoid read-only mode.</div>
                    </div>
                <?php elseif ($readOnly ?? false): ?>
                    <div class="alert alert-danger d-flex align-items-center" role="alert">
                        <i class="bi bi-exclamation-octagon-fill me-2" aria-hidden="true"></i>
                        <div>Subscription expired. Workspace is in read-only mode. Renew below to continue.</div>
                    </div>
                <?php elseif (($isTrial ?? false) && is_int($daysRemaining)): ?>
                    <div class="alert alert-info d-flex align-items-center" role="alert">
                        <i class="bi bi-stars me-2" aria-hidden="true"></i>
                        <div>Free trial active. <?= esc((string) max(0, $daysRemaining)) ?> day(s) remaining.</div>
                    </div>
                <?php endif; ?>

                <?php if ($subscriptionRow): ?>
                    <dl class="row mb-0">
                        <dt class="col-sm-5 text-body-secondary">Plan</dt>
                        <dd class="col-sm-7"><code><?= esc((string) ($subscriptionRow['plan_code'] ?? '')) ?></code></dd>
                        <dt class="col-sm-5 text-body-secondary">Status</dt>
                        <dd class="col-sm-7"><?= esc((string) ($subscriptionRow['status'] ?? '')) ?></dd>
                        <dt class="col-sm-5 text-body-secondary">Expires</dt>
                        <dd class="col-sm-7"><?= esc((string) ($subscriptionRow['expires_at'] ?? '—')) ?></dd>
                        <dt class="col-sm-5 text-body-secondary">Days remaining</dt>
                        <dd class="col-sm-7"><?= is_int($daysRemaining) ? esc((string) $daysRemaining) : '—' ?></dd>
                        <dt class="col-sm-5 text-body-secondary">Branch limit</dt>
                        <dd class="col-sm-7 tabular-nums"><?= esc((string) ($branchLimit ?? '')) ?></dd>
                        <dt class="col-sm-5 text-body-secondary">Staff limit</dt>
                        <dd class="col-sm-7 tabular-nums"><?= esc((string) ($staffLimit ?? '')) ?></dd>
                        <dt class="col-sm-5 text-body-secondary mb-0">Features</dt>
                        <dd class="col-sm-7 mb-0">
                            <?php foreach (($features ?? []) as $feature): ?>
                                <span class="badge text-bg-light border me-1 mb-1"><?= esc((string) $feature) ?></span>
                            <?php endforeach; ?>
                            <?php if (empty($features)): ?><span class="text-body-secondary">None</span><?php endif; ?>
                        </dd>
                    </dl>
                <?php else: ?>
                    <div class="text-body-secondary">No active subscription.</div>
                <?php endif; ?>
            </div>
        </div>

        <div class="card card-outline card-secondary">
            <div class="card-header">
                <h3 class="card-title"><i class="bi bi-receipt me-2" aria-hidden="true"></i>Recent orders</h3>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0">
                        <thead class="table-light">
                            <tr><th>ID</th><th>Plan</th><th>Intent</th><th>Amount</th><th>Status</th><th></th></tr>
                        </thead>
                        <tbody>
                        <?php if ($orders === []): ?>
                            <tr><td colspan="6" class="text-center text-body-secondary py-3">No orders yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($orders as $order): ?>
                                <?php
                                $orderStatus = (string) ($order['status'] ?? '');
                                $orderBadge = match ($orderStatus) {
                                    'paid' => 'text-bg-success',
                                    'rejected' => 'text-bg-danger',
                                    'pending_review' => 'text-bg-warning',
                                    'pending_payment' => 'text-bg-secondary',
                                    default => 'text-bg-light',
                                };
                                ?>
                                <tr>
                                    <td>#<?= esc((string) $order['id']) ?></td>
                                    <td><code><?= esc((string) ($order['plan_code'] ?? '')) ?></code></td>
                                    <td><?= esc((string) ($order['intent'] ?? '')) ?></td>
                                    <td><?= esc(format_money((int) ($order['amount_cents'] ?? 0))) ?></td>
                                    <td><span class="badge <?= esc($orderBadge, 'attr') ?>"><?= esc($orderStatus) ?></span></td>
                                    <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="<?= esc(site_url('subscription/orders/' . $order['id']), 'attr') ?>">View</a></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card card-outline card-success">
            <div class="card-header">
                <h3 class="card-title"><i class="bi bi-box-seam me-2" aria-hidden="true"></i>Plans &amp; renewal</h3>
            </div>
            <div class="card-body">
                <p class="text-body-secondary small mb-3">
                    Free trial uses Starter features for a limited time. Upgrade or renew anytime — even after expiry, you can still complete payment here.
                </p>
                <div class="row g-3">
                    <?php foreach ($plans as $plan): ?>
                        <?php
                        $code = (string) ($plan['code'] ?? '');
                        $isFree = $code === 'free';
                        $isCurrent = $subscriptionRow && (string) ($subscriptionRow['plan_code'] ?? '') === $code;
                        $priceCents = (int) ($plan['price_cents'] ?? 0);
                        $days = (int) ($plan['billing_period_days'] ?? 30);
                        $periodLabel = $days === 30 ? '/ month' : '/ ' . $days . ' days';
                        $modules = is_array($plan['enabled_modules'] ?? null) ? $plan['enabled_modules'] : [];
                        $intent = ($isCurrent || ($isTrial ?? false)) ? 'renew' : 'upgrade';
                        if (! $subscriptionRow) { $intent = 'new'; }
                        if ($isTrial && ! $isFree) { $intent = 'upgrade'; }
                        ?>
                        <div class="col-md-6">
                            <div class="card h-100 <?= $isCurrent ? 'border-primary' : '' ?>">
                                <div class="card-body d-flex flex-column">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <div>
                                            <h4 class="h6 mb-0"><?= esc((string) ($plan['name'] ?? $code)) ?></h4>
                                            <div class="small text-body-secondary"><code><?= esc($code) ?></code></div>
                                        </div>
                                        <?php if ($isCurrent): ?><span class="badge text-bg-primary">Current</span><?php endif; ?>
                                    </div>
                                    <div class="mb-2">
                                        <span class="fs-5 fw-semibold"><?= esc(format_money($priceCents)) ?></span>
                                        <span class="small text-body-secondary"><?= esc($isFree ? ('/ ' . $days . ' days trial') : $periodLabel) ?></span>
                                    </div>
                                    <ul class="small text-body-secondary ps-3 mb-3">
                                        <li><?= esc((string) ($plan['branch_limit'] ?? 0)) ?> branch(es)</li>
                                        <li><?= esc((string) ($plan['staff_limit'] ?? 0)) ?> staff</li>
                                        <?php foreach ($modules as $module): ?>
                                            <li><?= esc(ucfirst((string) $module)) ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                    <div class="mt-auto">
                                        <?php if ($isFree): ?>
                                            <button class="btn btn-outline-secondary btn-sm w-100" disabled>Trial plan (auto on signup)</button>
                                        <?php elseif (can('settings.update')): ?>
                                            <form method="post" action="<?= esc(site_url('subscription/checkout'), 'attr') ?>">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="plan_code" value="<?= esc($code, 'attr') ?>">
                                                <input type="hidden" name="intent" value="<?= esc($intent, 'attr') ?>">
                                                <button type="submit" class="btn btn-<?= $isCurrent ? 'outline-primary' : 'primary' ?> btn-sm w-100">
                                                    <?= esc($isCurrent ? 'Renew' : (($isTrial ?? false) ? 'Upgrade to this plan' : 'Choose plan')) ?>
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <button class="btn btn-outline-secondary btn-sm w-100" disabled>Ask owner to manage</button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="alert alert-light border mt-3 mb-0 small">
                    <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                    Manual payment: create an order, transfer, then submit the transfer reference. Platform admin confirms and activates your subscription.
                    If you cannot log in, use the secure payment link shown after order creation.
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
