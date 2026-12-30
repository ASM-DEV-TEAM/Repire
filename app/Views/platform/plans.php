<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<div class="row g-3">
    <div class="col-12">
        <div class="card card-primary card-outline">
            <div class="card-header">
                <h3 class="card-title"><i class="bi bi-plus-square me-2" aria-hidden="true"></i>Create Plan</h3>
            </div>
            <form method="post" action="<?= esc(site_url('plans'), 'attr') ?>">
                <?= csrf_field() ?>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-4 col-lg-2">
                            <label class="form-label" for="plan-code">Code</label>
                            <input id="plan-code" class="form-control" name="code" placeholder="basic" required>
                        </div>
                        <div class="col-md-8 col-lg-4">
                            <label class="form-label" for="plan-name">Name</label>
                            <input id="plan-name" class="form-control" name="name" placeholder="Basic Plan" required>
                        </div>
                        <div class="col-md-4 col-lg-2">
                            <label class="form-label" for="plan-branches">Branch limit</label>
                            <input id="plan-branches" type="number" min="1" class="form-control" name="branch_limit" value="1">
                        </div>
                        <div class="col-md-4 col-lg-2">
                            <label class="form-label" for="plan-staff">Staff limit</label>
                            <input id="plan-staff" type="number" min="1" class="form-control" name="staff_limit" value="5">
                        </div>
                        <div class="col-md-4 col-lg-2">
                            <label class="form-label" for="plan-price">Price (cents)</label>
                            <input id="plan-price" type="number" min="0" class="form-control" name="price_cents" value="0">
                        </div>
                        <div class="col-md-4 col-lg-2">
                            <label class="form-label" for="plan-days">Billing days</label>
                            <input id="plan-days" type="number" min="1" class="form-control" name="billing_period_days" value="30">
                        </div>
                        <div class="col-12">
                            <span class="form-label d-block">Enabled modules</span>
                            <div class="d-flex flex-wrap gap-3">
                                <?php foreach (['pos' => 'POS', 'inventory' => 'Inventory', 'repair' => 'Repair', 'accounting' => 'Accounting'] as $value => $label): ?>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="modules[]" value="<?= esc($value, 'attr') ?>" id="plan-module-<?= esc($value, 'attr') ?>" checked>
                                        <label class="form-check-label" for="plan-module-<?= esc($value, 'attr') ?>"><?= esc($label) ?></label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card-footer">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1" aria-hidden="true"></i>Create Plan</button>
                </div>
            </form>
        </div>
    </div>

    <div class="col-12">
        <div class="card card-outline card-secondary">
            <div class="card-header">
                <h3 class="card-title"><i class="bi bi-card-list me-2" aria-hidden="true"></i>Plans</h3>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-striped align-middle mb-0" data-repire-table="true">
                        <thead class="table-light">
                            <tr>
                                <th>Code</th>
                                <th>Name</th>
                                <th class="text-end">Branches</th>
                                <th class="text-end">Staff</th>
                                <th class="text-end">Price (cents)</th>
                                <th class="text-end">Days</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($plans)): ?>
                                <tr><td colspan="7" class="text-center text-body-secondary py-4">No plans found.</td></tr>
                            <?php else: ?>
                                <?php foreach ($plans as $p): ?>
                                    <tr>
                                        <td><code><?= esc((string) ($p['code'] ?? '')) ?></code></td>
                                        <td class="fw-medium"><?= esc((string) ($p['name'] ?? '')) ?></td>
                                        <td class="text-end tabular-nums"><?= esc((string) ($p['branch_limit'] ?? '')) ?></td>
                                        <td class="text-end tabular-nums"><?= esc((string) ($p['staff_limit'] ?? '')) ?></td>
                                        <td class="text-end tabular-nums"><?= esc((string) ($p['price_cents'] ?? '')) ?></td>
                                        <td class="text-end tabular-nums"><?= esc((string) ($p['billing_period_days'] ?? '')) ?></td>
                                        <td class="text-end">
                                            <form method="post" action="<?= esc(site_url('plans/' . $p['id'] . '/delete'), 'attr') ?>" class="d-inline" onsubmit="return confirm('Delete this plan?');">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn btn-sm btn-outline-danger">
                                                    <i class="bi bi-trash" aria-hidden="true"></i>
                                                    <span class="d-none d-md-inline ms-1">Delete</span>
                                                </button>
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
    </div>
</div>
<?= $this->endSection() ?>

