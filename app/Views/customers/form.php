<?php declare(strict_types=1); ?>
<?= $this->extend('layouts/adminlte') ?>
<?= $this->section('content') ?>
<?php $isEdit = is_array($customer ?? null); ?>
<div class="row">
    <div class="col-lg-8 col-xl-7">
        <div class="card card-<?= $isEdit ? 'warning' : 'primary' ?> card-outline">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="bi bi-person<?= $isEdit ? '-gear' : '-plus' ?> me-2" aria-hidden="true"></i>
                    <?= esc((string) ($pageTitle ?? '')) ?>
                </h3>
            </div>
            <form method="post" action="<?= esc($isEdit ? site_url('customers/' . $customer['id']) : site_url('customers'), 'attr') ?>">
                <?= csrf_field() ?>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label" for="customer-first-name">First name <span class="text-danger">*</span></label>
                            <input id="customer-first-name" type="text" name="first_name" class="form-control" value="<?= esc((string) old('first_name', (string) ($customer['first_name'] ?? '')), 'attr') ?>" maxlength="100" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" for="customer-last-name">Last name</label>
                            <input id="customer-last-name" type="text" name="last_name" class="form-control" value="<?= esc((string) old('last_name', (string) ($customer['last_name'] ?? '')), 'attr') ?>" maxlength="100">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="customer-phone"><?= esc(lang('Customers.fields.phone')) ?></label>
                            <input id="customer-phone" type="text" name="phone" class="form-control" value="<?= esc((string) old('phone', (string) ($customer['phone'] ?? '')), 'attr') ?>" autocomplete="tel">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="customer-email"><?= esc(lang('Customers.fields.email')) ?></label>
                            <input id="customer-email" type="email" name="email" class="form-control" value="<?= esc((string) old('email', (string) ($customer['email'] ?? '')), 'attr') ?>" autocomplete="email">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="customer-tax-id"><?= esc(lang('Customers.fields.tax_id')) ?></label>
                            <input id="customer-tax-id" type="text" name="tax_id" class="form-control" value="<?= esc((string) old('tax_id', (string) ($customer['tax_id'] ?? '')), 'attr') ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="customer-address"><?= esc(lang('Customers.fields.address')) ?></label>
                            <textarea id="customer-address" name="address" class="form-control" rows="2"><?= esc((string) old('address', (string) ($customer['address'] ?? ''))) ?></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="customer-notes"><?= esc(lang('Customers.fields.notes')) ?></label>
                            <textarea id="customer-notes" name="notes" class="form-control" rows="3"><?= esc((string) old('notes', (string) ($customer['notes'] ?? ''))) ?></textarea>
                        </div>
                    </div>
                </div>
                <div class="card-footer d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-lg me-1" aria-hidden="true"></i><?= esc(lang('Customers.actions.save')) ?>
                    </button>
                    <a href="<?= esc(site_url('customers'), 'attr') ?>" class="btn btn-outline-secondary"><?= esc(lang('Customers.actions.cancel')) ?></a>
                </div>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>