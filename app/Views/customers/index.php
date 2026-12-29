<?= $this->extend('layouts/adminlte') ?>
<?= $this->section('content') ?>
<form method="get" action="<?= esc(site_url('app/customers'), 'attr') ?>" class="mb-3">
<input class="form-control" name="q" value="<?= esc($q) ?>" placeholder="Search">
</form>
<form method="post" action="<?= esc(site_url('app/customers'), 'attr') ?>" class="row g-2 mb-3">
<?= csrf_field() ?>
<input class="form-control col" name="name" placeholder="Name">
<input class="form-control col" name="phone" placeholder="Phone">
<input class="form-control col" name="email" placeholder="Email">
<input class="form-control col" name="tax_id" placeholder="Tax ID">
<button class="btn btn-primary">Add</button>
</form>
<table class="table table-sm"><thead><tr><th>Name</th><th>Phone</th><th>Email</th></tr></thead><tbody>
<?php foreach ($customers as $c): ?>
<tr><td><?= esc($c['full_name']) ?></td><td><?= esc($c['phone']) ?></td><td><?= esc($c['email']) ?></td></tr>
<?php endforeach; ?>
</tbody></table>
<?= $this->endSection() ?>