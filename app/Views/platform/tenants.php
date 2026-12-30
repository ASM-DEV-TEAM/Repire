<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<div class="card card-outline card-primary">
    <div class="card-header">
        <h3 class="card-title"><i class="bi bi-buildings me-2" aria-hidden="true"></i>Tenants</h3>
    </div>
    <div class="card-body p-0">
        <?php if (session('error')): ?><div class="alert alert-danger m-3 py-2"><?= esc((string) session('error')) ?></div><?php endif; ?>
        <?php if (session('success')): ?><div class="alert alert-success m-3 py-2"><?= esc((string) session('success')) ?></div><?php endif; ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" data-repire-table="true">
                <thead class="table-light">
                    <tr>
                        <th>Tenant</th>
                        <th>Status</th>
                        <th>Plan assignment</th>
                        <th class="text-end">Status action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($tenants)): ?>
                        <tr><td colspan="4" class="text-center text-body-secondary py-4">No tenants found.</td></tr>
                    <?php else: ?>
                        <?php foreach ($tenants as $t): ?>
                            <?php
                            $status = (string) ($t['status'] ?? '');
                            $badgeClass = match ($status) {
                                'active'    => 'text-bg-success',
                                'pending'   => 'text-bg-warning',
                                'suspended' => 'text-bg-secondary',
                                default     => 'text-bg-light',
                            };
                            $statusLabel = match ($status) {
                                'active'    => 'Active',
                                'pending'   => 'Pending approval',
                                'suspended' => 'Suspended',
                                default     => ($status !== '' ? ucfirst($status) : 'Unknown'),
                            };
                            ?>
                            <tr>
                                <td>
                                    <div class="fw-semibold"><?= esc((string) ($t['name'] ?? '')) ?></div>
                                    <div class="small text-body-secondary"><code><?= esc((string) ($t['slug'] ?? '')) ?></code></div>
                                </td>
                                <td>
                                    <span class="badge <?= esc($badgeClass, 'attr') ?>"><?= esc($statusLabel) ?></span>
                                </td>
                                <td>
                                    <form method="post" action="<?= esc(site_url('tenants/' . $t['id'] . '/plan'), 'attr') ?>" class="row g-2 align-items-end">
                                        <?= csrf_field() ?>
                                        <div class="col-6 col-lg-2">
                                            <label class="form-label small mb-1" for="plan-code-<?= esc((string) $t['id'], 'attr') ?>">Plan</label>
                                            <input id="plan-code-<?= esc((string) $t['id'], 'attr') ?>" name="plan_code" class="form-control form-control-sm" placeholder="starter">
                                        </div>
                                        <div class="col-6 col-lg-2">
                                            <label class="form-label small mb-1" for="plan-branches-<?= esc((string) $t['id'], 'attr') ?>">Branches</label>
                                            <input id="plan-branches-<?= esc((string) $t['id'], 'attr') ?>" name="branch_limit" type="number" min="1" class="form-control form-control-sm" placeholder="1">
                                        </div>
                                        <div class="col-6 col-lg-2">
                                            <label class="form-label small mb-1" for="plan-staff-<?= esc((string) $t['id'], 'attr') ?>">Staff</label>
                                            <input id="plan-staff-<?= esc((string) $t['id'], 'attr') ?>" name="staff_limit" type="number" min="1" class="form-control form-control-sm" placeholder="5">
                                        </div>
                                        <div class="col-12 col-lg-4">
                                            <label class="form-label small mb-1" for="plan-expires-<?= esc((string) $t['id'], 'attr') ?>">Expires at</label>
                                            <input id="plan-expires-<?= esc((string) $t['id'], 'attr') ?>" name="expires_at" class="form-control form-control-sm" placeholder="YYYY-MM-DD HH:MM:SS">
                                        </div>
                                        <div class="col-6 col-lg-2">
                                            <button type="submit" class="btn btn-sm btn-primary w-100">Set plan</button>
                                        </div>
                                    </form>
                                    <form method="post" action="<?= esc(site_url('tenants/' . $t['id'] . '/billing-order'), 'attr') ?>" class="row g-2 align-items-end mt-1">
                                        <?= csrf_field() ?>
                                        <div class="col-6 col-lg-3">
                                            <label class="form-label small mb-1" for="order-plan-<?= esc((string) $t['id'], 'attr') ?>">Order plan</label>
                                            <input id="order-plan-<?= esc((string) $t['id'], 'attr') ?>" name="plan_code" class="form-control form-control-sm" placeholder="starter/pro">
                                        </div>
                                        <div class="col-6 col-lg-3">
                                            <label class="form-label small mb-1" for="order-intent-<?= esc((string) $t['id'], 'attr') ?>">Intent</label>
                                            <select id="order-intent-<?= esc((string) $t['id'], 'attr') ?>" name="intent" class="form-select form-select-sm">
                                                <option value="renew">renew</option>
                                                <option value="upgrade">upgrade</option>
                                                <option value="new">new</option>
                                            </select>
                                        </div>
                                        <div class="col-6 col-lg-3">
                                            <button type="submit" class="btn btn-sm btn-outline-primary w-100">Create pay link</button>
                                        </div>
                                        <div class="col-12 col-lg-3">
                                            <div class="small text-body-secondary">For customers who can't log in</div>
                                        </div>
                                    </form>
                                </td>
                                <td class="text-end">
                                    <?php if ($status === 'pending'): ?>
                                        <form method="post" action="<?= esc(site_url('tenants/' . $t['id'] . '/toggle'), 'attr') ?>" class="d-inline">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="status" value="active">
                                            <button type="submit" class="btn btn-sm btn-success">
                                                <i class="bi bi-check-circle me-1" aria-hidden="true"></i>Approve
                                            </button>
                                        </form>
                                        <form method="post" action="<?= esc(site_url('tenants/' . $t['id'] . '/toggle'), 'attr') ?>" class="d-inline ms-1">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="status" value="suspended">
                                            <button type="submit" class="btn btn-sm btn-outline-secondary">
                                                <i class="bi bi-slash-circle me-1" aria-hidden="true"></i>Suspend
                                            </button>
                                        </form>
                                    <?php elseif ($status === 'active'): ?>
                                        <form method="post" action="<?= esc(site_url('tenants/' . $t['id'] . '/toggle'), 'attr') ?>" class="d-inline">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="status" value="suspended">
                                            <button type="submit" class="btn btn-sm btn-outline-warning">
                                                <i class="bi bi-pause-circle me-1" aria-hidden="true"></i>Suspend
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <form method="post" action="<?= esc(site_url('tenants/' . $t['id'] . '/toggle'), 'attr') ?>" class="d-inline">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="status" value="active">
                                            <button type="submit" class="btn btn-sm btn-outline-success">
                                                <i class="bi bi-play-circle me-1" aria-hidden="true"></i>Activate
                                            </button>
                                        </form>
                                    <?php endif; ?>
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


