<?php declare(strict_types=1); ?>
<?= $this->extend('layouts/adminlte') ?>
<?= $this->section('content') ?>
<?php $isEdit = is_array($supplier ?? null); ?>
<div class="row">
    <div class="col-lg-8 col-xl-7">
        <div class="card card-<?= $isEdit ? 'warning' : 'primary' ?> card-outline">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="bi bi-truck me-2" aria-hidden="true"></i>
                    <?= esc((string) ($pageTitle ?? '')) ?>
                </h3>
            </div>
            <form method="post" action="<?= esc($isEdit ? site_url('suppliers/' . $supplier['id']) : site_url('suppliers'), 'attr') ?>">
                <?= csrf_field() ?>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="supplier-company-name"><?= esc(lang('Suppliers.fields.company_name')) ?> <span class="text-danger">*</span></label>
                            <input id="supplier-company-name" type="text" name="company_name" class="form-control" value="<?= esc((string) old('company_name', (string) ($supplier['company_name'] ?? '')), 'attr') ?>" maxlength="150" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" for="supplier-first-name">Contact first name</label>
                            <input id="supplier-first-name" type="text" name="first_name" class="form-control" value="<?= esc((string) old('first_name', (string) ($supplier['first_name'] ?? '')), 'attr') ?>" maxlength="100">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" for="supplier-last-name">Contact last name</label>
                            <input id="supplier-last-name" type="text" name="last_name" class="form-control" value="<?= esc((string) old('last_name', (string) ($supplier['last_name'] ?? '')), 'attr') ?>" maxlength="100">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="supplier-phone"><?= esc(lang('Suppliers.fields.phone')) ?></label>
                            <input id="supplier-phone" type="text" name="phone" class="form-control" value="<?= esc((string) old('phone', (string) ($supplier['phone'] ?? '')), 'attr') ?>" autocomplete="tel">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="supplier-email"><?= esc(lang('Suppliers.fields.email')) ?></label>
                            <input id="supplier-email" type="email" name="email" class="form-control" value="<?= esc((string) old('email', (string) ($supplier['email'] ?? '')), 'attr') ?>" autocomplete="email">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="supplier-tax-id"><?= esc(lang('Suppliers.fields.tax_id')) ?></label>
                            <input id="supplier-tax-id" type="text" name="tax_id" class="form-control" value="<?= esc((string) old('tax_id', (string) ($supplier['tax_id'] ?? '')), 'attr') ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="supplier-address"><?= esc(lang('Suppliers.fields.address')) ?></label>
                            <textarea id="supplier-address" name="address" class="form-control" rows="3"><?= esc((string) old('address', (string) ($supplier['address'] ?? ''))) ?></textarea>
                        </div>
                    </div>
                </div>
                <div class="card-footer d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-lg me-1" aria-hidden="true"></i><?= esc(lang('Suppliers.actions.save')) ?>
                    </button>
                    <a href="<?= esc(site_url('suppliers'), 'attr') ?>" class="btn btn-outline-secondary"><?= esc(lang('Suppliers.actions.cancel')) ?></a>
                </div>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>