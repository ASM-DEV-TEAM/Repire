<?= $this->extend('layouts/adminlte') ?>
<?= $this->section('content') ?>
<div class="card"><div class="card-body">
<table class="table table-sm"><thead><tr><th>Name</th><th>Slug</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($tenants as $t): ?>
<tr><td><?= esc($t['name']) ?></td><td><?= esc($t['slug']) ?></td><td><?= esc($t['status']) ?></td>
<td><form method="post" action="<?= esc(site_url('platform/tenants/'.$t['id'].'/toggle'), 'attr') ?>"><?= csrf_field() ?><button class="btn btn-sm btn-outline-secondary">Toggle</button></form></td></tr>
<?php endforeach; ?>
</tbody></table></div></div>
<?= $this->endSection() ?>