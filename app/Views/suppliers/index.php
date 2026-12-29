<?= $this->extend('layouts/adminlte') ?>
<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h4><?= esc(lang('Suppliers.title')) ?></h4>
  <a href="<?= esc(site_url('app/suppliers/create')) ?>" class="btn btn-primary btn-sm"><?= esc(lang('Suppliers.create')) ?></a>
</div>
<table class="table table-sm table-striped">
  <thead><tr><th><?= esc(lang('Suppliers.fields.company_name')) ?></th><th><?= esc(lang('Suppliers.fields.phone')) ?></th><th><?= esc(lang('Suppliers.fields.email')) ?></th><th></th></tr></thead>
  <tbody>
  <?php foreach ($suppliers as $s): ?>
  <tr>
    <td><?= esc($s['company_name']) ?></td>
    <td><?= esc($s['phone']) ?></td>
    <td><?= esc($s['email']) ?></td>
    <td class="text-end">
      <a href="<?= esc(site_url('app/suppliers/' . $s['id'] . '/edit')) ?>" class="btn btn-sm btn-secondary"><?= esc(lang('Suppliers.actions.edit')) ?></a>
      <form method="post" action="<?= esc(site_url('app/suppliers/' . $s['id'] . '/delete')) ?>" style="display:inline" onsubmit="return confirm('Delete?')">
        <?= csrf_field() ?>
        <button class="btn btn-sm btn-danger"><?= esc(lang('Suppliers.actions.delete')) ?></button>
      </form>
    </td>
  </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?= $this->endSection() ?>