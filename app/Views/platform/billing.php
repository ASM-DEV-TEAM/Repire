<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<div class="card card-outline card-primary">
    <div class="card-header">
        <h3 class="card-title"><i class="bi bi-cash-stack me-2" aria-hidden="true"></i>Subscription Billing Orders</h3>
    </div>
    <div class="card-body p-0">
        <?php if (session('error')): ?><div class="alert alert-danger m-3 py-2"><?= esc((string) session('error')) ?></div><?php endif; ?>
        <?php if (session('success')): ?>
            <?php $successMsg = (string) session('success'); ?>
            <div class="alert alert-success m-3 py-2">
                <?= esc($successMsg) ?>
                <?php if (preg_match('#https?://\S+#', $successMsg, $m)): ?>
                    <div class="mt-2"><input type="text" class="form-control form-control-sm" readonly value="<?= esc($m[0], 'attr') ?>" onclick="this.select();"></div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Tenant</th>
                        <th>Plan</th>
                        <th>Intent</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Reference</th>
                        <th>Created</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($orders)): ?>
                        <tr><td colspan="9" class="text-center text-body-secondary py-4">No pending orders.</td></tr>
                    <?php else: ?>
                        <?php foreach ($orders as $order): ?>
                            <?php
                            $status = (string) ($order['status'] ?? '');
                            $badge = match ($status) {
                                'paid' => 'text-bg-success',
                                'rejected' => 'text-bg-danger',
                                'pending_review' => 'text-bg-warning',
                                'pending_payment' => 'text-bg-secondary',
                                default => 'text-bg-light',
                            };
                            ?>
                            <tr>
                                <td>#<?= esc((string) $order['id']) ?></td>
                                <td>
                                    <div class="fw-semibold"><?= esc((string) ($order['tenant_name'] ?? '')) ?></div>
                                    <div class="small text-body-secondary"><code><?= esc((string) ($order['tenant_slug'] ?? '')) ?></code></div>
                                </td>
                                <td><code><?= esc((string) ($order['plan_code'] ?? '')) ?></code></td>
                                <td><?= esc((string) ($order['intent'] ?? '')) ?></td>
                                <td><?= esc(format_money((int) ($order['amount_cents'] ?? 0))) ?></td>
                                <td><span class="badge <?= esc($badge, 'attr') ?>"><?= esc($status) ?></span></td>
                                <td><?= esc((string) ($order['provider_ref'] ?? '—')) ?></td>
                                <td class="small text-body-secondary"><?= esc((string) ($order['created_at'] ?? '')) ?></td>
                                <td class="text-end">
                                    <form method="post" action="<?= esc(site_url('billing/' . $order['id'] . '/link'), 'attr') ?>" class="d-inline">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-sm btn-outline-secondary">Get pay link</button>
                                    </form>
                                    <form method="post" action="<?= esc(site_url('billing/' . $order['id'] . '/confirm'), 'attr') ?>" class="d-inline ms-1">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-sm btn-success">Confirm</button>
                                    </form>
                                    <form method="post" action="<?= esc(site_url('billing/' . $order['id'] . '/reject'), 'attr') ?>" class="d-inline ms-1">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="note" value="Rejected by platform admin">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Reject</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
