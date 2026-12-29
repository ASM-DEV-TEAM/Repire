<?php declare(strict_types=1); ?>
<?= $this->extend('layouts/adminlte') ?>
<?= $this->section('content') ?>
<div class="card">
  <div class="card-header"><h3 class="card-title"><?= esc($pageTitle) ?></h3></div>
  <div class="card-body">
    <form method="post" action="<?= esc($customer ? site_url('app/customers/' . $customer['id']) : site_url('app/customers')) ?>">
      <?= csrf_field() ?>
      <?php if ($customer): ?><input type="hidden" name="_method" value="PUT"><?php endif; ?>
      <div class="mb-3">
        <label class="form-label"><?= esc(lang('Customers.fields.name')) ?></label>
        <input type="text" name="full_name" class="form-control" value="<?= esc($customer['full_name'] ?? '') ?>" required>
      </div>
      <div class="mb-3">
        <label class="form-label"><?= esc(lang('Customers.fields.phone')) ?></label>
        <input type="text" name="phone" class="form-control" value="<?= esc($customer['phone'] ?? '') ?>">
      </div>
      <div class="mb-3">
        <label class="form-label"><?= esc(lang('Customers.fields.email')) ?></label>
        <input type="email" name="email" class="form-control" value="<?= esc($customer['email'] ?? '') ?>">
      </div>
      <div class="mb-3">
        <label class="form-label"><?= esc(lang('Customers.fields.tax_id')) ?></label>
        <input type="text" name="tax_id" class="form-control" value="<?= esc($customer['tax_id'] ?? '') ?>">
      </div>
      <div class="mb-3">
        <label class="form-label"><?= esc(lang('Customers.fields.address')) ?></label>
        <textarea name="address" class="form-control"><?= esc($customer['address'] ?? '') ?></textarea>
      </div>
      <div class="mb-3">
        <label class="form-label"><?= esc(lang('Customers.fields.notes')) ?></label>
        <textarea name="notes" class="form-control"><?= esc($customer['notes'] ?? '') ?></textarea>
      </div>
      <button type="submit" class="btn btn-primary"><?= esc(lang('Customers.actions.save')) ?></button>
      <a href="<?= esc(site_url('app/customers')) ?>" class="btn btn-secondary"><?= esc(lang('Customers.actions.cancel')) ?></a>
    </form>
  </div>
</div>
<?= $this->endSection() ?>