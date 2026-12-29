<?= $this->extend('layouts/adminlte') ?>
<?= $this->section('content') ?>
<div class="card mb-3"><div class="card-body">
<form method="post" action="<?= esc(site_url('platform/plans'), 'attr') ?>" class="row g-2">
<?= csrf_field() ?>
<input class="form-control col" name="code" placeholder="code">
<input class="form-control col" name="name" placeholder="name">
<input class="form-control col" name="branch_limit" placeholder="branches">
<input class="form-control col" name="staff_limit" placeholder="employee">
<input class="form-control col" name="price_cents" placeholder="price_cents">
<input class="form-control col" name="billing_period_days" placeholder="days">
<div class="col">
<?php foreach (['pos','inventory','repair','accounting'] as $m): ?>
<label class="me-2"><input type="checkbox" name="modules[]" value="<?= esc($m) ?>"> <?= esc($m) ?></label>
<?php endforeach; ?>
</div>
<button class="btn btn-primary">Create</button>
</form>
</div></div>
<div class="card"><div class="card-body">
<table class="table table-sm"><thead><tr><th>Code</th><th>Name</th><th>Branches</th><th>Staff</th><th>Price</th><th></th></tr></thead><tbody>
<?php foreach ($plans as $p): ?>
<tr>
<td><?= esc($p['code']) ?></td>
<td><?= esc($p['name']) ?></td>
<td><?= esc((string)$p['branch_limit']) ?></td>
<td><?= esc((string)$p['staff_limit']) ?></td>
<td><?= esc((string)$p['price_cents']) ?></td>
<td>
<form method="post" action="<?= esc(site_url('platform/plans/'.$p['id'].'/delete'), 'attr') ?>"><?= csrf_field() ?><button class="btn btn-sm btn-danger">Delete</button></form>
</td>
</tr>
<?php endforeach; ?>
</tbody></table></div></div>
<?= $this->endSection() ?>