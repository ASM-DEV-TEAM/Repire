<?= $this->extend('layouts/adminlte') ?>
<?= $this->section('content') ?>
<div class="card card-outline card-primary">
    <div class="card-header">
        <h3 class="card-title">
            <i class="bi bi-people me-2" aria-hidden="true"></i><?= esc(lang('Customers.title')) ?>
        </h3>
        <div class="card-tools">
            <a href="<?= esc(site_url('customers/create'), 'attr') ?>" class="btn btn-primary btn-sm">
                <i class="bi bi-plus-lg me-1" aria-hidden="true"></i><?= esc(lang('Customers.create')) ?>
            </a>
        </div>
    </div>
    <div class="card-body border-bottom py-3">
        <form method="get" action="<?= esc(site_url('customers'), 'attr') ?>" class="row g-2 align-items-center">
            <div class="col-sm-8 col-md-6 col-lg-4">
                <label class="visually-hidden" for="customer-search">Search customers</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text"><i class="bi bi-search" aria-hidden="true"></i></span>
                    <input id="customer-search" class="form-control" name="q" value="<?= esc((string) ($q ?? '')) ?>" placeholder="Search name, phone, or tax ID">
                </div>
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-sm btn-outline-primary">Search</button>
                <?php if (($q ?? '') !== ''): ?>
                    <a href="<?= esc(site_url('customers'), 'attr') ?>" class="btn btn-sm btn-outline-secondary">Clear</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover table-striped align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th><?= esc(lang('Customers.fields.name')) ?></th>
                        <th><?= esc(lang('Customers.fields.phone')) ?></th>
                        <th><?= esc(lang('Customers.fields.email')) ?></th>
                        <th class="text-end text-nowrap">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($customers)): ?>
                        <tr>
                            <td colspan="4" class="text-center text-body-secondary py-4">No customers found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($customers as $c): ?>
                            <tr>
                                <td class="fw-medium"><?= esc((string) ($c['full_name'] ?? '')) ?></td>
                                <td><?= esc((string) ($c['phone'] ?? '')) ?></td>
                                <td><?= esc((string) ($c['email'] ?? '')) ?></td>
                                <td class="text-end">
                                    <div class="btn-group btn-group-sm" role="group" aria-label="Customer actions">
                                        <a href="<?= esc(site_url('customers/' . $c['id'] . '/edit'), 'attr') ?>" class="btn btn-outline-secondary">
                                            <i class="bi bi-pencil" aria-hidden="true"></i>
                                            <span class="d-none d-md-inline ms-1"><?= esc(lang('Customers.actions.edit')) ?></span>
                                        </a>
                                        <form method="post" action="<?= esc(site_url('customers/' . $c['id'] . '/delete'), 'attr') ?>" class="d-inline" onsubmit="return confirm('Delete this customer?');">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-outline-danger">
                                                <i class="bi bi-trash" aria-hidden="true"></i>
                                                <span class="d-none d-md-inline ms-1"><?= esc(lang('Customers.actions.delete')) ?></span>
                                            </button>
                                        </form>
                                    </div>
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