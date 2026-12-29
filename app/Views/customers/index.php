<?= $this->extend('layouts/adminlte') ?>
<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h4><?= esc(lang('Customers.title')) ?></h4>
  <a href="<?= esc(site_url('app/customers/create')) ?>" class="btn btn-primary btn-sm"><?= esc(lang('Customers.create')) ?></a>
</div>
<form method="get" action="<?= esc(site_url('app/customers'), 'attr') ?>" class="mb-3">
  <input class="form-control" name="q" value="<?= esc($q) ?>" placeholder="Search">
</form>
<table class="table table-sm table-striped">
  <thead><tr><th><?= esc(lang('Customers.fields.name')) ?></th><th><?= esc(lang('Customers.fields.phone')) ?></th><th><?= esc(lang('Customers.fields.email')) ?></th><th></th></tr></thead>
  <tbody>
  <?php foreach ($customers as $c): ?>
  <tr>
    <td><?= esc($c['full_name']) ?></td>
    <td><?= esc($c['phone']) ?></td>
    <td><?= esc($c['email']) ?></td>
    <td class="text-end">
      <a href="<?= esc(site_url('app/customers/' . $c['id'] . '/edit')) ?>" class="btn btn-sm btn-secondary"><?= esc(lang('Customers.actions.edit')) ?></a>
      <form method="post" action="<?= esc(site_url('app/customers/' . $c['id'] . '/delete')) ?>" style="display:inline" onsubmit="return confirm('Delete?')">
        <?= csrf_field() ?>
        <button class="btn btn-sm btn-danger"><?= esc(lang('Customers.actions.delete')) ?></button>
      </form>
    </td>
  </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?= $this->endSection() ?>