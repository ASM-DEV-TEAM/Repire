<?php declare(strict_types=1); ?>
<?= $this->extend('layouts/adminlte') ?>
<?= $this->section('content') ?>
<div class="card">
  <div class="card-header"><h3 class="card-title"><?= esc($pageTitle) ?></h3></div>
  <div class="card-body">
    <form method="post" action="<?= esc(site_url('app/employee/' . $employee['id'])) ?>">
      <?= csrf_field() ?>
      <div class="mb-3">
        <label class="form-label"><?= esc(lang('Employee.fields.full_name')) ?></label>
        <input type="text" name="full_name" class="form-control" value="<?= esc($employee['full_name']) ?>" required>
      </div>
      <div class="mb-3">
        <label class="form-label"><?= esc(lang('Employee.fields.status')) ?></label>
        <select name="status" class="form-select">
          <option value="active" <?= $employee['status'] === 'active' ? 'selected' : '' ?>>active</option>
          <option value="suspended" <?= $employee['status'] === 'suspended' ? 'selected' : '' ?>>suspended</option>
        </select>
      </div>
      <button type="submit" class="btn btn-primary"><?= esc(lang('Employee.actions.save')) ?></button>
      <a href="<?= esc(site_url('app/employee')) ?>" class="btn btn-secondary"><?= esc(lang('Employee.actions.cancel')) ?></a>
    </form>
  </div>
</div>
<?= $this->endSection() ?>