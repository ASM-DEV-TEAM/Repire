<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<?php
$order = is_array($order ?? null) ? $order : null;
$invalid = (bool) ($invalid ?? false);
$token = (string) ($token ?? '');
$status = is_array($order) ? (string) ($order['status'] ?? '') : '';
$badge = match ($status) {
    'paid' => 'text-bg-success',
    'rejected' => 'text-bg-danger',
    'pending_review' => 'text-bg-warning',
    'pending_payment' => 'text-bg-secondary',
    default => 'text-bg-light',
};
$snapshot = is_array($order) && is_array($order['snapshot'] ?? null) ? $order['snapshot'] : [];
?>
<section class="py-5">
    <div class="container" style="max-width: 760px;">
        <div class="card shadow-sm border-0">
            <div class="card-body p-4 p-md-5">
                <div class="d-flex align-items-center gap-3 mb-4">
                    <span class="brand-badge-icon" style="width:2.5rem;height:2.5rem;"><i class="bi bi-tools" aria-hidden="true"></i></span>
                    <div>
                        <div class="fw-bold">Repire Billing</div>
                        <div class="small text-body-secondary">Secure payment link (no login required)</div>
                    </div>
                </div>

                <?php if (session('error')): ?><div class="alert alert-danger py-2"><?= esc((string) session('error')) ?></div><?php endif; ?>
                <?php if (session('success')): ?><div class="alert alert-success py-2"><?= esc((string) session('success')) ?></div><?php endif; ?>

                <?php if ($invalid || ! is_array($order)): ?>
                    <div class="alert alert-warning mb-0">
                        This payment link is invalid or expired. Please log in to Subscription page to create a new order, or contact support.
                    </div>
                <?php else: ?>
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <h1 class="h4 mb-1">Order #<?= esc((string) ($order['id'] ?? '')) ?></h1>
                            <div class="text-body-secondary small">Plan <code><?= esc((string) ($order['plan_code'] ?? '')) ?></code> · <?= esc((string) ($snapshot['plan_name'] ?? '')) ?></div>
                        </div>
                        <span class="badge <?= esc($badge, 'attr') ?>"><?= esc($status) ?></span>
                    </div>

                    <dl class="row">
                        <dt class="col-sm-4 text-body-secondary">Amount</dt>
                        <dd class="col-sm-8 fw-semibold"><?= esc(format_money((int) ($order['amount_cents'] ?? 0))) ?></dd>
                        <dt class="col-sm-4 text-body-secondary">Period</dt>
                        <dd class="col-sm-8"><?= esc((string) ($order['starts_at'] ?? '')) ?> → <?= esc((string) ($order['ends_at'] ?? '')) ?></dd>
                        <dt class="col-sm-4 text-body-secondary">Reference</dt>
                        <dd class="col-sm-8"><?= esc((string) ($order['provider_ref'] ?? '—')) ?></dd>
                    </dl>

                    <hr>

                    <?php if (in_array($status, ['pending_payment', 'pending_review'], true)): ?>
                        <h2 class="h6">Submit manual transfer reference</h2>
                        <p class="small text-body-secondary">Transfer the exact amount, then submit your reference/slip number. The platform team will confirm and activate the subscription.</p>
                        <form method="post" action="<?= esc(site_url('pay/' . $token), 'attr') ?>">
                            <?= csrf_field() ?>
                            <div class="mb-3">
                                <label class="form-label" for="pay-reference">Transfer reference / slip no.</label>
                                <input id="pay-reference" name="reference" class="form-control" required maxlength="190" value="<?= esc((string) old('reference')) ?>">
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="pay-note">Note (optional)</label>
                                <textarea id="pay-note" name="note" class="form-control" rows="2" maxlength="500"><?= esc((string) old('note')) ?></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary">Submit payment for review</button>
                        </form>
                    <?php elseif ($status === 'paid'): ?>
                        <div class="alert alert-success mb-0">Payment confirmed. Subscription has been activated.</div>
                    <?php else: ?>
                        <div class="alert alert-secondary mb-0">This order is not accepting payment.</div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
