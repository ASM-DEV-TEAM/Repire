<?php declare(strict_types=1); ?>
<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php
$entity = (string) ($entity ?? 'customer');
$entities = $entity . 's';
$Lang = ucfirst($entities);
$row = $entity === 'supplier' ? ($supplier ?? null) : ($customer ?? null);
$isEdit = is_array($row);
?>
<div class="row">
    <div class="col-lg-8 col-xl-7">
        <div class="card card-<?= $isEdit ? 'warning' : 'primary' ?> card-outline">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="bi bi-<?= $entity === 'supplier' ? 'truck' : 'person' ?><?= $isEdit ? '-gear' : '-plus' ?> me-2" aria-hidden="true"></i>
                    <?= esc((string) ($pageTitle ?? '')) ?>
                </h3>
            </div>
            <form method="post" action="<?= esc($isEdit ? site_url($entities . '/' . ($row['id'] ?? 0)) : site_url($entities), 'attr') ?>">
                <?= csrf_field() ?>
                <div class="card-body">
                    <div class="row g-3">
                        <?php if ($entity === 'supplier'): ?>
                            <div class="col-md-6">
                                <label class="form-label" for="supplier-company-name"><?= esc(lang('Suppliers.fields.company_name')) ?> <span class="text-danger">*</span></label>
                                <input id="supplier-company-name" type="text" name="company_name" class="form-control" value="<?= esc((string) old('company_name', (string) ($row['company_name'] ?? '')), 'attr') ?>" maxlength="150" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="supplier-first-name">Contact first name</label>
                                <input id="supplier-first-name" type="text" name="first_name" class="form-control" value="<?= esc((string) old('first_name', (string) ($row['first_name'] ?? '')), 'attr') ?>" maxlength="100">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="supplier-last-name">Contact last name</label>
                                <input id="supplier-last-name" type="text" name="last_name" class="form-control" value="<?= esc((string) old('last_name', (string) ($row['last_name'] ?? '')), 'attr') ?>" maxlength="100">
                            </div>
                        <?php else: ?>
                            <div class="col-md-3">
                                <label class="form-label" for="customer-first-name">First name <span class="text-danger">*</span></label>
                                <input id="customer-first-name" type="text" name="first_name" class="form-control" value="<?= esc((string) old('first_name', (string) ($row['first_name'] ?? '')), 'attr') ?>" maxlength="100" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="customer-last-name">Last name</label>
                                <input id="customer-last-name" type="text" name="last_name" class="form-control" value="<?= esc((string) old('last_name', (string) ($row['last_name'] ?? '')), 'attr') ?>" maxlength="100">
                            </div>
                        <?php endif; ?>
                        <div class="col-md-6">
                            <label class="form-label" for="<?= esc($entity, 'attr') ?>-phone"><?= esc(lang($Lang . '.fields.phone')) ?></label>
                            <input id="<?= esc($entity, 'attr') ?>-phone" type="text" name="phone" class="form-control" value="<?= esc((string) old('phone', (string) ($row['phone'] ?? '')), 'attr') ?>" autocomplete="tel">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="<?= esc($entity, 'attr') ?>-email"><?= esc(lang($Lang . '.fields.email')) ?></label>
                            <input id="<?= esc($entity, 'attr') ?>-email" type="email" name="email" class="form-control" value="<?= esc((string) old('email', (string) ($row['email'] ?? '')), 'attr') ?>" autocomplete="email">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="<?= esc($entity, 'attr') ?>-tax-id"><?= esc(lang($Lang . '.fields.tax_id')) ?></label>
                            <input id="<?= esc($entity, 'attr') ?>-tax-id" type="text" name="tax_id" class="form-control" value="<?= esc((string) old('tax_id', (string) ($row['tax_id'] ?? '')), 'attr') ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="<?= esc($entity, 'attr') ?>-address"><?= esc(lang($Lang . '.fields.address')) ?></label>
                            <textarea id="<?= esc($entity, 'attr') ?>-address" name="address" class="form-control" rows="2"><?= esc((string) old('address', (string) ($row['address'] ?? ''))) ?></textarea>
                        </div>
                        <?php if ($entity !== 'supplier'): ?>
                        <div class="col-12">
                            <label class="form-label" for="customer-notes"><?= esc(lang('Customers.fields.notes')) ?></label>
                            <textarea id="customer-notes" name="notes" class="form-control" rows="3"><?= esc((string) old('notes', (string) ($row['notes'] ?? ''))) ?></textarea>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="card-footer d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1" aria-hidden="true"></i><?= esc(lang($Lang . '.actions.save')) ?></button>
                    <a href="<?= esc(site_url($entities), 'attr') ?>" class="btn btn-outline-secondary"><?= esc(lang($Lang . '.actions.cancel')) ?></a>
                </div>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>