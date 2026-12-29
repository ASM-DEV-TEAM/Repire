<?= $this->extend('layouts/adminlte') ?>
<?= $this->section('content') ?>
<form method="post" action="<?= esc(site_url('app/branches'), 'attr') ?>" class="row g-2 mb-3">
<?= csrf_field() ?>
<input class="form-control col" name="code" placeholder="Code">
<input class="form-control col" name="name" placeholder="Name">
<input class="form-control col" name="phone" placeholder="Phone">
<input class="form-control col" name="address" placeholder="Address">
<button class="btn btn-primary">Add</button>
</form>
<table class="table table-sm"><thead><tr><th>Code</th><th>Name</th><th>Active</th></tr></thead><tbody>
<?php foreach ($branches as $b): ?>
<tr><td><?= esc($b['code']) ?></td><td><?= esc($b['name']) ?></td><td><?= $b['is_active']?'Yes':'No' ?></td></tr>
<?php endforeach; ?>
</tbody></table>
<?= $this->endSection() ?>