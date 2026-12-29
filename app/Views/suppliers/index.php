<?= $this->extend('layouts/adminlte') ?>
<?= $this->section('content') ?>
<form method="post" action="<?= esc(site_url('app/suppliers'), 'attr') ?>" class="row g-2 mb-3">
<?= csrf_field() ?>
<input class="form-control col" name="name" placeholder="Company">
<input class="form-control col" name="phone" placeholder="Phone">
<input class="form-control col" name="email" placeholder="Email">
<input class="form-control col" name="tax_id" placeholder="Tax ID">
<button class="btn btn-primary">Add</button>
</form>
<table class="table table-sm"><thead><tr><th>Company</th><th>Phone</th><th>Email</th></tr></thead><tbody>
<?php foreach ($suppliers as $s): ?>
<tr><td><?= esc($s['company_name']) ?></td><td><?= esc($s['phone']) ?></td><td><?= esc($s['email']) ?></td></tr>
<?php endforeach; ?>
</tbody></table>
<?= $this->endSection() ?>