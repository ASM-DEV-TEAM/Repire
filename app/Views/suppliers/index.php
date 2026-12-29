<?= $this->extend('layouts/adminlte') ?>
<?= $this->section('content') ?>
<div class="card card-outline card-primary">
    <div class="card-header">
        <h3 class="card-title">
            <i class="bi bi-truck me-2" aria-hidden="true"></i><?= esc(lang('Suppliers.title')) ?>
        </h3>
        <div class="card-tools">
            <a href="<?= esc(site_url('suppliers/create'), 'attr') ?>" class="btn btn-primary btn-sm">
                <i class="bi bi-plus-lg me-1" aria-hidden="true"></i><?= esc(lang('Suppliers.create')) ?>
            </a>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover table-striped align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th><?= esc(lang('Suppliers.fields.company_name')) ?></th>
                        <th><?= esc(lang('Suppliers.fields.phone')) ?></th>
                        <th><?= esc(lang('Suppliers.fields.email')) ?></th>
                        <th class="text-end text-nowrap">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($suppliers)): ?>
                        <tr>
                            <td colspan="4" class="text-center text-body-secondary py-4">No suppliers found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($suppliers as $s): ?>
                            <tr>
                                <td class="fw-medium"><?= esc((string) ($s['company_name'] ?? '')) ?></td>
                                <td><?= esc((string) ($s['phone'] ?? '')) ?></td>
                                <td><?= esc((string) ($s['email'] ?? '')) ?></td>
                                <td class="text-end">
                                    <div class="btn-group btn-group-sm" role="group" aria-label="Supplier actions">
                                        <a href="<?= esc(site_url('suppliers/' . $s['id'] . '/edit'), 'attr') ?>" class="btn btn-outline-secondary">
                                            <i class="bi bi-pencil" aria-hidden="true"></i>
                                            <span class="d-none d-md-inline ms-1"><?= esc(lang('Suppliers.actions.edit')) ?></span>
                                        </a>
                                        <form method="post" action="<?= esc(site_url('suppliers/' . $s['id'] . '/delete'), 'attr') ?>" class="d-inline" onsubmit="return confirm('Delete this supplier?');">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-outline-danger">
                                                <i class="bi bi-trash" aria-hidden="true"></i>
                                                <span class="d-none d-md-inline ms-1"><?= esc(lang('Suppliers.actions.delete')) ?></span>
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