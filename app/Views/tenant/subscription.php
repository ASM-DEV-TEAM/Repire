<?= $this->extend('layouts/adminlte') ?>
<?= $this->section('content') ?>
<div class="card"><div class="card-body">
<?php if ($expired): ?>
<div class="alert alert-danger">Your subscription has expired.</div>
<?php endif; ?>
<?php if ($subscription): ?>
<p><strong>Plan:</strong> <?= esc($subscription['plan_code']) ?></p>
<p><strong>Status:</strong> <?= esc($subscription['status']) ?></p>
<p><strong>Expires:</strong> <?= esc($subscription['expires_at']) ?></p>
<p><strong>Branch limit:</strong> <?= esc((string)$branchLimit) ?></p>
<p><strong>Staff limit:</strong> <?= esc((string)$staffLimit) ?></p>
<p><strong>Modules:</strong> <?= esc(implode(', ', $modules)) ?></p>
<?php else: ?>
<p>No active subscription.</p>
<?php endif; ?>
</div></div>
<?= $this->endSection() ?>