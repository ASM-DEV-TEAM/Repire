<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<div class="row g-3">
    <div class="col-12">
        <div class="card card-primary card-outline">
            <div class="card-header">
                <h3 class="card-title"><i class="bi bi-shop-window me-2" aria-hidden="true"></i>Add Branch</h3>
            </div>
            <form method="post" action="<?= esc(site_url('branches'), 'attr') ?>">
                <?= csrf_field() ?>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label" for="branch-code">Code</label>
                            <input id="branch-code" class="form-control" name="code" placeholder="MAIN">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" for="branch-name">Name</label>
                            <input id="branch-name" class="form-control" name="name" placeholder="Branch name" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" for="branch-phone">Phone</label>
                            <input id="branch-phone" class="form-control" name="phone" placeholder="Phone">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" for="branch-address">Address</label>
                            <input id="branch-address" class="form-control" name="address" placeholder="Address">
                        </div>
                    </div>
                </div>
                <div class="card-footer">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Add Branch</button>
                </div>
            </form>
        </div>
    </div>

    <div class="col-12">
        <div class="card card-outline card-secondary">
            <div class="card-header">
                <h3 class="card-title"><i class="bi bi-list-ul me-2" aria-hidden="true"></i>Branches</h3>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-striped align-middle mb-0" data-repire-table="true">
                        <thead class="table-light">
                            <tr>
                                <th>Code</th>
                                <th>Name</th>
                                <th>Phone</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($branches)): ?>
                                <tr><td colspan="4" class="text-center text-body-secondary py-4">No branches found.</td></tr>
                            <?php else: ?>
                                <?php foreach ($branches as $b): ?>
                                    <?php $active = (int) ($b['is_active'] ?? 0) === 1; ?>
                                    <tr>
                                        <td><code><?= esc((string) ($b['code'] ?? '')) ?></code></td>
                                        <td class="fw-medium">
                                            <?= esc((string) ($b['name'] ?? '')) ?>
                                            <?php if ((int) ($b['is_main'] ?? 0) === 1): ?>
                                                <span class="badge text-bg-primary ms-1">Main</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= esc((string) ($b['phone'] ?? '')) ?></td>
                                        <td>
                                            <span class="badge <?= $active ? 'text-bg-success' : 'text-bg-secondary' ?>">
                                                <?= $active ? 'Active' : 'Inactive' ?>
                                            </span>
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

