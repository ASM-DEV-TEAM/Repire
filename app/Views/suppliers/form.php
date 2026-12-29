<?php declare(strict_types=1); ?>
<?= $this->extend('layouts/adminlte') ?>
<?= $this->section('content') ?>
<div class="card">
  <div class="card-header"><h3 class="card-title"><?= esc($pageTitle) ?></h3></div>
  <div class="card-body">
    <form method="post" action="<?= esc($supplier ? site_url('app/suppliers/' . $supplier['id']) : site_url('app/suppliers')) ?>">
      <?= csrf_field() ?>
      <div class="mb-3">
        <label class="form-label"><?= esc(lang('Suppliers.fields.company_name')) ?></label>
        <input type="text" name="company_name" class="form-control" value="<?= esc($supplier['company_name'] ?? '') ?>" required>
      </div>
      <div class="mb-3">
        <label class="form-label"><?= esc(lang('Suppliers.fields.contact_name')) ?></label>
        <input type="text" name="contact_name" class="form-control" value="<?= esc($supplier['contact_name'] ?? '') ?>">
      </div>
      <div class="mb-3">
        <label class="form-label"><?= esc(lang('Suppliers.fields.phone')) ?></label>
        <input type="text" name="phone" class="form-control" value="<?= esc($supplier['phone'] ?? '') ?>">
      </div>
      <div class="mb-3">
        <label class="form-label"><?= esc(lang('Suppliers.fields.email')) ?></label>
        <input type="email" name="email" class="form-control" value="<?= esc($supplier['email'] ?? '') ?>">
      </div>
      <div class="mb-3">
        <label class="form-label"><?= esc(lang('Suppliers.fields.tax_id')) ?></label>
        <input type="text" name="tax_id" class="form-control" value="<?= esc($supplier['tax_id'] ?? '') ?>">
      </div>
      <div class="mb-3">
        <label class="form-label"><?= esc(lang('Suppliers.fields.address')) ?></label>
        <textarea name="address" class="form-control"><?= esc($supplier['address'] ?? '') ?></textarea>
      </div>
      <button type="submit" class="btn btn-primary"><?= esc(lang('Suppliers.actions.save')) ?></button>
      <a href="<?= esc(site_url('app/suppliers')) ?>" class="btn btn-secondary"><?= esc(lang('Suppliers.actions.cancel')) ?></a>
    </form>
  </div>
</div>
<?= $this->endSection() ?>