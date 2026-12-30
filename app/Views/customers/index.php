<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php
$canCreate = function_exists('can') && can('customers.create');
$canUpdate = function_exists('can') && can('customers.update');
$canDelete = function_exists('can') && can('customers.delete');
?>
<div data-repire-crud="true"
     data-create-url="<?= esc(site_url('customers'), 'attr') ?>"
     data-update-url="<?= esc(site_url('customers/__ID__'), 'attr') ?>"
     data-show-url="<?= esc(site_url('customers/__ID__'), 'attr') ?>"
     data-create-title="<?= esc(lang('Customers.create'), 'attr') ?>"
     data-edit-title="<?= esc(lang('Customers.edit'), 'attr') ?>">

    <div class="card card-outline card-primary">
        <div class="card-header">
            <h3 class="card-title">
                <i class="bi bi-people me-2" aria-hidden="true"></i><?= esc(lang('Customers.title')) ?>
            </h3>
            <div class="card-tools">
                <?php if ($canCreate): ?>
                    <button type="button" class="btn btn-primary btn-sm" data-crud-create>
                        <i class="bi bi-plus-lg me-1" aria-hidden="true"></i><?= esc(lang('Customers.create')) ?>
                    </button>
                <?php endif; ?>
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
                <table id="customers-table" class="table table-hover table-striped align-middle mb-0"
                       data-repire-table="true"
                       data-repire-source="<?= esc(site_url('customers'), 'attr') ?>"
                       data-repire-render="customers">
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
                            <tr><td colspan="4" class="text-center text-body-secondary py-4">No customers found.</td></tr>
                        <?php else: ?>
                            <?php foreach ($customers as $c): ?>
                                <tr data-id="<?= esc((string) $c['id'], 'attr') ?>">
                                    <td class="fw-medium"><?= esc((string) ($c['full_name'] ?? '')) ?></td>
                                    <td><?= esc((string) ($c['phone'] ?? '')) ?></td>
                                    <td><?= esc((string) ($c['email'] ?? '')) ?></td>
                                    <td class="text-end">
                                        <div class="btn-group btn-group-sm" role="group" aria-label="Customer actions">
                                            <?php if ($canUpdate): ?>
                                                <button type="button" class="btn btn-outline-secondary" data-crud-edit="<?= esc((string) $c['id'], 'attr') ?>">
                                                    <i class="bi bi-pencil" aria-hidden="true"></i>
                                                    <span class="d-none d-md-inline ms-1"><?= esc(lang('Customers.actions.edit')) ?></span>
                                                </button>
                                            <?php endif; ?>
                                            <?php if ($canDelete): ?>
                                                <button type="button" class="btn btn-outline-danger"
                                                        data-crud-delete="<?= esc((string) $c['id'], 'attr') ?>"
                                                        data-crud-delete-url="<?= esc(site_url('customers/' . $c['id'] . '/delete'), 'attr') ?>"
                                                        data-confirm="Delete this customer?">
                                                    <i class="bi bi-trash" aria-hidden="true"></i>
                                                    <span class="d-none d-md-inline ms-1"><?= esc(lang('Customers.actions.delete')) ?></span>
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

    <!-- Modal Form (create/edit, no page refresh) -->
    <div class="modal fade" id="customerModal" tabindex="-1" aria-labelledby="customerModalLabel" aria-hidden="true" data-crud-modal>
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="customerModalLabel" data-crud-title><?= esc(lang('Customers.create')) ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="post" action="<?= esc(site_url('customers'), 'attr') ?>" data-crud-form>
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="">
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label" for="customer-first-name">First name <span class="text-danger">*</span></label>
                                <input id="customer-first-name" type="text" name="first_name" class="form-control" maxlength="100" required>
                                <div class="invalid-feedback d-none" data-error-for="first_name"></div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="customer-last-name">Last name</label>
                                <input id="customer-last-name" type="text" name="last_name" class="form-control" maxlength="100">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="customer-phone"><?= esc(lang('Customers.fields.phone')) ?></label>
                                <input id="customer-phone" type="text" name="phone" class="form-control" autocomplete="tel">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="customer-email"><?= esc(lang('Customers.fields.email')) ?></label>
                                <input id="customer-email" type="email" name="email" class="form-control" autocomplete="email">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="customer-tax-id"><?= esc(lang('Customers.fields.tax_id')) ?></label>
                                <input id="customer-tax-id" type="text" name="tax_id" class="form-control">
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="customer-address"><?= esc(lang('Customers.fields.address')) ?></label>
                                <textarea id="customer-address" name="address" class="form-control" rows="2"></textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="customer-notes"><?= esc(lang('Customers.fields.notes')) ?></label>
                                <textarea id="customer-notes" name="notes" class="form-control" rows="2"></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><?= esc(lang('Customers.actions.cancel')) ?></button>
                        <button type="submit" class="btn btn-primary" data-crud-submit>
                            <i class="bi bi-check-lg me-1" aria-hidden="true"></i><?= esc(lang('Customers.actions.save')) ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?= $this->section('scripts') ?>
<script>
window.RepireRenderers = window.RepireRenderers || {};
window.RepireRenderers.customers = function(rows) {
  const canUpdate = <?= $canUpdate ? 'true' : 'false' ?>;
  const canDelete = <?= $canDelete ? 'true' : 'false' ?>;
  const esc = (s) => String(s ?? '').replaceAll('&','&amp;').replaceAll('<','&lt;').replaceAll('>','&gt;').replaceAll('"','&quot;').replaceAll("'","&#039;");
  const deleteTpl = <?= json_encode(site_url('customers/__ID__/delete')) ?>;
  return {
    columns: [
      { title: <?= json_encode(lang('Customers.fields.name')) ?>, field: 'full_name', formatter: 'html' },
      { title: <?= json_encode(lang('Customers.fields.phone')) ?>, field: 'phone', formatter: 'html' },
      { title: <?= json_encode(lang('Customers.fields.email')) ?>, field: 'email', formatter: 'html' },
      { title: 'Actions', field: 'actions', headerSort: false, hozAlign: 'right', headerHozAlign: 'right', formatter: 'html', minWidth: 140 }
    ],
    rows: rows.map((r) => {
      const id = esc(r.id);
      let actions = '<div class="btn-group btn-group-sm" role="group">';
      if (canUpdate) actions += `<button type="button" class="btn btn-outline-secondary" data-crud-edit="${id}"><i class="bi bi-pencil"></i><span class="d-none d-md-inline ms-1"><?= esc(lang('Customers.actions.edit')) ?></span></button>`;
      if (canDelete) {
        const delUrl = esc(deleteTpl.replace('__ID__', String(r.id)));
        actions += `<button type="button" class="btn btn-outline-danger" data-crud-delete="${id}" data-crud-delete-url="${delUrl}" data-confirm="Delete this customer?"><i class="bi bi-trash"></i><span class="d-none d-md-inline ms-1"><?= esc(lang('Customers.actions.delete')) ?></span></button>`;
      }
      actions += '</div>';
      return {
        full_name: `<span class="fw-medium">${esc(r.full_name || '')}</span>`,
        phone: esc(r.phone || ''),
        email: esc(r.email || ''),
        actions
      };
    })
  };
};
</script>
<?= $this->endSection() ?>
<?= $this->endSection() ?>
