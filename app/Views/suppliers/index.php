<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php
$canCreate = function_exists('can') && can('suppliers.create');
$canUpdate = function_exists('can') && can('suppliers.update');
$canDelete = function_exists('can') && can('suppliers.delete');
?>
<div data-repire-crud="true"
     data-create-url="<?= esc(site_url('suppliers'), 'attr') ?>"
     data-update-url="<?= esc(site_url('suppliers/__ID__'), 'attr') ?>"
     data-show-url="<?= esc(site_url('suppliers/__ID__'), 'attr') ?>"
     data-create-title="<?= esc(lang('Suppliers.create'), 'attr') ?>"
     data-edit-title="<?= esc(lang('Suppliers.edit'), 'attr') ?>">

    <div class="card card-outline card-primary">
        <div class="card-header">
            <h3 class="card-title"><i class="bi bi-truck me-2" aria-hidden="true"></i><?= esc(lang('Suppliers.title')) ?></h3>
            <div class="card-tools">
                <?php if ($canCreate): ?>
                    <button type="button" class="btn btn-primary btn-sm" data-crud-create>
                        <i class="bi bi-plus-lg me-1" aria-hidden="true"></i><?= esc(lang('Suppliers.create')) ?>
                    </button>
                <?php endif; ?>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table id="suppliers-table" class="table table-hover table-striped align-middle mb-0"
                       data-repire-table="true"
                       data-repire-source="<?= esc(site_url('suppliers'), 'attr') ?>"
                       data-repire-render="suppliers">
                    <thead class="table-light">
                        <tr>
                            <th><?= esc(lang('Suppliers.fields.company_name')) ?></th>
                            <th>Contact</th>
                            <th><?= esc(lang('Suppliers.fields.phone')) ?></th>
                            <th><?= esc(lang('Suppliers.fields.email')) ?></th>
                            <th class="text-end text-nowrap">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($suppliers)): ?>
                            <tr><td colspan="5" class="text-center text-body-secondary py-4">No suppliers found.</td></tr>
                        <?php else: ?>
                            <?php foreach ($suppliers as $s): ?>
                                <tr data-id="<?= esc((string) $s['id'], 'attr') ?>">
                                    <td class="fw-medium"><?= esc((string) ($s['company_name'] ?? '')) ?></td>
                                    <td><?= esc((string) ($s['contact_name'] ?? '')) ?></td>
                                    <td><?= esc((string) ($s['phone'] ?? '')) ?></td>
                                    <td><?= esc((string) ($s['email'] ?? '')) ?></td>
                                    <td class="text-end">
                                        <div class="btn-group btn-group-sm" role="group">
                                            <?php if ($canUpdate): ?>
                                                <button type="button" class="btn btn-outline-secondary" data-crud-edit="<?= esc((string) $s['id'], 'attr') ?>">
                                                    <i class="bi bi-pencil"></i><span class="d-none d-md-inline ms-1"><?= esc(lang('Suppliers.actions.edit')) ?></span>
                                                </button>
                                            <?php endif; ?>
                                            <?php if ($canDelete): ?>
                                                <button type="button" class="btn btn-outline-danger" data-crud-delete="<?= esc((string) $s['id'], 'attr') ?>" data-crud-delete-url="<?= esc(site_url('suppliers/' . $s['id'] . '/delete'), 'attr') ?>" data-confirm="Delete this supplier?">
                                                    <i class="bi bi-trash"></i><span class="d-none d-md-inline ms-1"><?= esc(lang('Suppliers.actions.delete')) ?></span>
                                                </button>
                                            <?php endif; ?>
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

    <div class="modal fade" id="supplierModal" tabindex="-1" aria-labelledby="supplierModalLabel" aria-hidden="true" data-crud-modal>
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="supplierModalLabel" data-crud-title><?= esc(lang('Suppliers.create')) ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="post" action="<?= esc(site_url('suppliers'), 'attr') ?>" data-crud-form>
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="">
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="supplier-company-name"><?= esc(lang('Suppliers.fields.company_name')) ?> <span class="text-danger">*</span></label>
                                <input id="supplier-company-name" type="text" name="company_name" class="form-control" maxlength="150" required>
                                <div class="invalid-feedback d-none" data-error-for="company_name"></div>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="supplier-first-name">Contact first name</label>
                                <input id="supplier-first-name" type="text" name="first_name" class="form-control" maxlength="100">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="supplier-last-name">Contact last name</label>
                                <input id="supplier-last-name" type="text" name="last_name" class="form-control" maxlength="100">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="supplier-phone"><?= esc(lang('Suppliers.fields.phone')) ?></label>
                                <input id="supplier-phone" type="text" name="phone" class="form-control">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="supplier-email"><?= esc(lang('Suppliers.fields.email')) ?></label>
                                <input id="supplier-email" type="email" name="email" class="form-control">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="supplier-tax-id"><?= esc(lang('Suppliers.fields.tax_id')) ?></label>
                                <input id="supplier-tax-id" type="text" name="tax_id" class="form-control">
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="supplier-address"><?= esc(lang('Suppliers.fields.address')) ?></label>
                                <textarea id="supplier-address" name="address" class="form-control" rows="2"></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><?= esc(lang('Suppliers.actions.cancel')) ?></button>
                        <button type="submit" class="btn btn-primary" data-crud-submit><i class="bi bi-check-lg me-1"></i><?= esc(lang('Suppliers.actions.save')) ?></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?= $this->section('scripts') ?>
<script>
window.RepireRenderers = window.RepireRenderers || {};
window.RepireRenderers.suppliers = function(rows) {
  const canUpdate = <?= $canUpdate ? 'true' : 'false' ?>;
  const canDelete = <?= $canDelete ? 'true' : 'false' ?>;
  const esc = (s) => String(s ?? '').replaceAll('&','&amp;').replaceAll('<','&lt;').replaceAll('>','&gt;').replaceAll('"','&quot;').replaceAll("'","&#039;");
  const deleteTpl = <?= json_encode(site_url('suppliers/__ID__/delete')) ?>;
  return {
    columns: [
      { title: <?= json_encode(lang('Suppliers.fields.company_name')) ?>, field: 'company_name', formatter: 'html' },
      { title: 'Contact', field: 'contact_name', formatter: 'html' },
      { title: <?= json_encode(lang('Suppliers.fields.phone')) ?>, field: 'phone', formatter: 'html' },
      { title: <?= json_encode(lang('Suppliers.fields.email')) ?>, field: 'email', formatter: 'html' },
      { title: 'Actions', field: 'actions', headerSort: false, hozAlign: 'right', headerHozAlign: 'right', formatter: 'html', minWidth: 140 }
    ],
    rows: rows.map((r) => {
      const id = esc(r.id);
      let actions = '<div class="btn-group btn-group-sm" role="group">';
      if (canUpdate) actions += `<button type="button" class="btn btn-outline-secondary" data-crud-edit="${id}"><i class="bi bi-pencil"></i><span class="d-none d-md-inline ms-1"><?= esc(lang('Suppliers.actions.edit')) ?></span></button>`;
      if (canDelete) { const delUrl = esc(deleteTpl.replace('__ID__', String(r.id))); actions += `<button type="button" class="btn btn-outline-danger" data-crud-delete="${id}" data-crud-delete-url="${delUrl}" data-confirm="Delete this supplier?"><i class="bi bi-trash"></i><span class="d-none d-md-inline ms-1"><?= esc(lang('Suppliers.actions.delete')) ?></span></button>`; }
      actions += '</div>';
      return { company_name:`<span class="fw-medium">${esc(r.company_name||'')}</span>`, contact_name:esc(r.contact_name||''), phone:esc(r.phone||''), email:esc(r.email||''), actions };
    })
  };
};
</script>
<?= $this->endSection() ?>
<?= $this->endSection() ?>
