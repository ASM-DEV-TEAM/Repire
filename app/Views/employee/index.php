<?= $this->extend('layouts/adminlte') ?>

<?= $this->section('content') ?>
<div class="row g-3">
    <div class="col-12">
        <div class="card shadow-sm">
            <div class="card-body">
                <h2 class="h5 mb-3">Staff Members</h2>
                <div class="table-responsive">
                    <table class="table table-sm align-middle">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach (($staff ?? []) as $member): ?>
                                <tr>
                                    <td><?= esc((string) ($member['full_name'] ?? '')) ?></td>
                                    <td><?= esc((string) ($member['email'] ?? '')) ?></td>
                                    <td><?= esc((string) ($member['group_role'] ?? '')) ?></td>
                                    <td><?= esc((string) ($member['status'] ?? '')) ?></td>
                                    <td class="text-end">
                                        <a href="<?= esc(site_url('app/employee/' . $member['id'] . '/edit')) ?>" class="btn btn-sm btn-secondary">Edit</a>
                                        <form method="post" action="<?= esc(site_url('app/employee/' . $member['id'] . '/suspend')) ?>" style="display:inline">
                                            <?= csrf_field() ?>
                                            <button class="btn btn-sm btn-warning">Suspend</button>
                                        </form>
                                        <form method="post" action="<?= esc(site_url('app/employee/' . $member['id'] . '/delete')) ?>" style="display:inline" onsubmit="return confirm('Delete?')">
                                            <?= csrf_field() ?>
                                            <button class="btn btn-sm btn-danger">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <?php if (function_exists('can') && can('employee.create')): ?>
    <div class="col-lg-6">
        <div class="card shadow-sm">
            <div class="card-body">
                <h3 class="h6 mb-3">Create Staff Member Directly</h3>
                <form action="<?= esc(site_url('app/employee'), 'attr') ?>" method="post" class="vstack gap-2">
                    <?= csrf_field() ?>
                    <input type="text" name="full_name" class="form-control form-control-sm" placeholder="Full name">
                    <input type="email" name="email" class="form-control form-control-sm" placeholder="Email" required>
                    <input type="password" name="password" class="form-control form-control-sm" placeholder="Password" required>
                    <select name="group_role" class="form-select form-select-sm" required>
                        <option value="">Select role</option>
                        <?php foreach (($employeeRoles ?? []) as $role): ?>
                            <option value="<?= esc($role, 'attr') ?>"><?= esc($role) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <div class="small fw-semibold mt-2">Branch assignments</div>
                    <?php foreach (($branches ?? []) as $branch): ?>
                        <div class="border rounded p-2">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="branch_ids[]" value="<?= esc((string) $branch['id'], 'attr') ?>" id="direct-branch-<?= esc((string) $branch['id'], 'attr') ?>">
                                <label class="form-check-label small" for="direct-branch-<?= esc((string) $branch['id'], 'attr') ?>">
                                    <?= esc((string) $branch['name']) ?>
                                </label>
                            </div>
                            <input type="text" name="deltas[<?= esc((string) $branch['id'], 'attr') ?>]" class="form-control form-control-sm mt-1" placeholder="+pos.sale.create, -settings.* (or -settings)">
                        </div>
                    <?php endforeach; ?>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="must_change_password" value="1" id="must-change">
                        <label class="form-check-label small" for="must-change">Must change password on first login</label>
                    </div>
                    <button type="submit" class="btn btn-sm btn-primary">Create Staff</button>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if (function_exists('can') && can('employee.invite')): ?>
    <div class="col-lg-6">
        <div class="card shadow-sm">
            <div class="card-body">
                <h3 class="h6 mb-3">Create Invitation Link</h3>
                <?php if (session()->getFlashdata('invite_url')): ?>
                    <div class="alert alert-info small">
                        <strong>Share this link:</strong>
                        <div class="text-break"><?= esc((string) session()->getFlashdata('invite_url')) ?></div>
                    </div>
                <?php endif; ?>
                <form action="<?= esc(site_url('app/employee/invites'), 'attr') ?>" method="post" class="vstack gap-2">
                    <?= csrf_field() ?>
                    <input type="email" name="email" class="form-control form-control-sm" placeholder="Locked email (optional)">
                    <select name="group_role" class="form-select form-select-sm" required>
                        <option value="">Select role</option>
                        <?php foreach (($employeeRoles ?? []) as $role): ?>
                            <option value="<?= esc($role, 'attr') ?>"><?= esc($role) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <div class="small fw-semibold mt-2">Branch assignments</div>
                    <?php foreach (($branches ?? []) as $branch): ?>
                        <div class="border rounded p-2">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="branch_ids[]" value="<?= esc((string) $branch['id'], 'attr') ?>" id="invite-branch-<?= esc((string) $branch['id'], 'attr') ?>">
                                <label class="form-check-label small" for="invite-branch-<?= esc((string) $branch['id'], 'attr') ?>">
                                    <?= esc((string) $branch['name']) ?>
                                </label>
                            </div>
                            <input type="text" name="deltas[<?= esc((string) $branch['id'], 'attr') ?>]" class="form-control form-control-sm mt-1" placeholder="+pos.sale.create, -settings.* (or -settings)">
                        </div>
                    <?php endforeach; ?>
                    <button type="submit" class="btn btn-sm btn-success">Create Invite</button>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
