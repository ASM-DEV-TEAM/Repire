<?= $this->extend('layouts/adminlte') ?>
<?= $this->section('content') ?>
<div class="card"><div class="card-body">
<table class="table table-sm"><thead><tr><th>Name</th><th>Slug</th><th>Status</th><th>Plan</th><th></th></tr></thead><tbody>
<?php foreach ($tenants as $t): ?>
<tr>
<td><?= esc($t['name']) ?></td>
<td><?= esc($t['slug']) ?></td>
<td><?= esc($t['status']) ?></td>
<td>
<form method="post" action="<?= esc(site_url('platform/tenants/'.$t['id'].'/plan'), 'attr') ?>" class="d-flex gap-1">
<?= csrf_field() ?>
<input name="plan_code" class="form-control form-control-sm" placeholder="plan" style="width:90px">
<input name="branch_limit" type="number" class="form-control form-control-sm" placeholder="branches" style="width:90px">
<input name="staff_limit" type="number" class="form-control form-control-sm" placeholder="employee" style="width:80px">
<input name="expires_at" class="form-control form-control-sm" placeholder="YYYY-MM-DD HH:MM:SS" style="width:170px">
<button class="btn btn-sm btn-primary">Set</button>
</form>
</td>
<td><form method="post" action="<?= esc(site_url('platform/tenants/'.$t['id'].'/toggle'), 'attr') ?>"><?= csrf_field() ?><button class="btn btn-sm btn-outline-secondary">Toggle</button></form></td>
</tr>
<?php endforeach; ?>
</tbody></table></div></div>
<?= $this->endSection() ?>