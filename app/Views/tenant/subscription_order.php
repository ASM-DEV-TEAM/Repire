<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php
$order = is_array($order ?? null) ? $order : [];
$status = (string) ($order['status'] ?? '');
$badge = match ($status) {
    'paid' => 'text-bg-success',
    'rejected' => 'text-bg-danger',
    'pending_review' => 'text-bg-warning',
    'pending_payment' => 'text-bg-secondary',
    default => 'text-bg-light',
};
$snapshot = is_array($order['snapshot'] ?? null) ? $order['snapshot'] : [];
$payUrl = is_string($payUrl ?? null) ? $payUrl : null;
?>
<div class="row g-3">
    <div class="col-lg-7">
        <div class="card card-outline card-primary">
            <div class="card-header">
                <h3 class="card-title"><i class="bi bi-receipt me-2" aria-hidden="true"></i>Order #<?= esc((string) ($order['id'] ?? '')) ?></h3>
                <div class="card-tools"><span class="badge <?= esc($badge, 'attr') ?>"><?= esc($status) ?></span></div>
            </div>
            <div class="card-body">
                <?php if (session('error')): ?><div class="alert alert-danger py-2"><?= esc((string) session('error')) ?></div><?php endif; ?>
                <?php if (session('success')): ?><div class="alert alert-success py-2"><?= esc((string) session('success')) ?></div><?php endif; ?>

                <dl class="row mb-0">
                    <dt class="col-sm-4 text-body-secondary">Plan</dt>
                    <dd class="col-sm-8"><code><?= esc((string) ($order['plan_code'] ?? '')) ?></code> <?= esc((string) ($snapshot['plan_name'] ?? '')) ?></dd>
                    <dt class="col-sm-4 text-body-secondary">Intent</dt>
                    <dd class="col-sm-8"><?= esc((string) ($order['intent'] ?? '')) ?></dd>
                    <dt class="col-sm-4 text-body-secondary">Amount</dt>
                    <dd class="col-sm-8 fw-semibold"><?= esc(format_money((int) ($order['amount_cents'] ?? 0))) ?></dd>
                    <dt class="col-sm-4 text-body-secondary">Period</dt>
                    <dd class="col-sm-8"><?= esc((string) ($order['starts_at'] ?? '')) ?> → <?= esc((string) ($order['ends_at'] ?? '')) ?></dd>
                    <dt class="col-sm-4 text-body-secondary">Payment method</dt>
                    <dd class="col-sm-8"><?= esc((string) ($order['payment_method'] ?? 'manual_transfer')) ?></dd>
                    <dt class="col-sm-4 text-body-secondary">Reference</dt>
                    <dd class="col-sm-8"><?= esc((string) ($order['provider_ref'] ?? '—')) ?></dd>
                </dl>
            </div>
        </div>

        <?php if ($payUrl): ?>
            <div class="card card-outline card-warning">
                <div class="card-header"><h3 class="card-title"><i class="bi bi-link-45deg me-2" aria-hidden="true"></i>Secure payment link (no login required)</h3></div>
                <div class="card-body">
                    <p class="small text-body-secondary mb-2">Copy this link now. It can be used to complete payment even if you cannot log in. The link expires in 7 days.</p>
                    <div class="input-group">
                        <input type="text" class="form-control" readonly value="<?= esc($payUrl, 'attr') ?>" id="pay-link-input">
                        <button class="btn btn-outline-secondary" type="button" onclick="navigator.clipboard && navigator.clipboard.writeText(document.getElementById('pay-link-input').value)">Copy</button>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="alert alert-light border small">
                <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                The secure no-login payment link is shown only once after order creation. If you need it again, create a new order or ask platform support.
            </div>
        <?php endif; ?>
    </div>

    <div class="col-lg-5">
        <div class="card card-outline card-success">
            <div class="card-header"><h3 class="card-title"><i class="bi bi-cash-coin me-2" aria-hidden="true"></i>Manual transfer</h3></div>
            <div class="card-body">
                <p class="small text-body-secondary">Transfer the exact amount, then submit your transfer reference/slip number. Platform admin will confirm and activate your subscription.</p>
                <ul class="small mb-3">
                    <li>Amount: <strong><?= esc(format_money((int) ($order['amount_cents'] ?? 0))) ?></strong></li>
                    <li>Order ref: <strong>#<?= esc((string) ($order['id'] ?? '')) ?></strong></li>
                    <li>Method: PromptPay / Bank transfer (manual)</li>
                </ul>

                <?php if (in_array($status, ['pending_payment', 'pending_review'], true) && can('settings.update')): ?>
                    <form method="post" action="<?= esc(site_url('subscription/orders/' . ($order['id'] ?? 0) . '/submit-payment'), 'attr') ?>">
                        <?= csrf_field() ?>
                        <div class="mb-3">
                            <label class="form-label" for="payment-reference">Transfer reference / slip no.</label>
                            <input id="payment-reference" name="reference" class="form-control" required maxlength="190" value="<?= esc((string) old('reference')) ?>" placeholder="e.g. TXN123456">
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="payment-note">Note (optional)</label>
                            <textarea id="payment-note" name="note" class="form-control" rows="2" maxlength="500"><?= esc((string) old('note')) ?></textarea>
                        </div>
                        <button type="submit" class="btn btn-success w-100">Submit payment for review</button>
                    </form>
                <?php elseif ($status === 'paid'): ?>
                    <div class="alert alert-success mb-0">Payment confirmed. Subscription is active.</div>
                <?php else: ?>
                    <div class="alert alert-secondary mb-0">This order is not accepting payment.</div>
                <?php endif; ?>
            </div>
        </div>

        <a class="btn btn-outline-secondary" href="<?= esc(site_url('subscription'), 'attr') ?>"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Back to subscription</a>
    </div>
</div>
<?= $this->endSection() ?>
