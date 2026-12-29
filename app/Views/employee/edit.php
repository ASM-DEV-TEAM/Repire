<?php declare(strict_types=1); ?>
<?= $this->extend('layouts/adminlte') ?>
<?= $this->section('content') ?>
<?php $employeeRow = is_array($employee ?? null) ? $employee : []; ?>
<div class="row">
    <div class="col-lg-6 col-xl-5">
        <div class="card card-warning card-outline">
            <div class="card-header">
                <h3 class="card-title"><i class="bi bi-person-gear me-2" aria-hidden="true"></i><?= esc((string) ($pageTitle ?? 'Edit Staff')) ?></h3>
            </div>
            <form method="post" action="<?= esc(site_url('employee/' . (int) ($employeeRow['id'] ?? 0)), 'attr') ?>">
                <?= csrf_field() ?>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="employee-first-name">First name</label>
                            <input id="employee-first-name" type="text" name="first_name" class="form-control" value="<?= esc((string) old('first_name', (string) ($employeeRow['first_name'] ?? '')), 'attr') ?>" maxlength="100" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="employee-last-name">Last name</label>
                            <input id="employee-last-name" type="text" name="last_name" class="form-control" value="<?= esc((string) old('last_name', (string) ($employeeRow['last_name'] ?? '')), 'attr') ?>" maxlength="100">
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="employee-status"><?= esc(lang('Employee.fields.status')) ?></label>
                            <?php $status = (string) old('status', (string) ($employeeRow['status'] ?? 'active')); ?>
                            <select id="employee-status" name="status" class="form-select" <?= (($employeeRow['group_role'] ?? '') === 'owner') ? 'disabled' : '' ?>>
                                <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
                                <option value="suspended" <?= $status === 'suspended' ? 'selected' : '' ?>>Suspended</option>
                            </select>
                            <?php if (($employeeRow['group_role'] ?? '') === 'owner'): ?>
                                <div class="form-text">Owner account status is protected.</div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="card-footer d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1" aria-hidden="true"></i><?= esc(lang('Employee.actions.save')) ?></button>
                    <a href="<?= esc(site_url('employee'), 'attr') ?>" class="btn btn-outline-secondary"><?= esc(lang('Employee.actions.cancel')) ?></a>
                </div>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
