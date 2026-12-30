<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<?php
$staffMembers  = $staff ?? ($employee ?? []);
$employeeRoles = $employeeRoles ?? [];
$branches      = $branches ?? [];
?>
<div class="row g-3">
    <div class="col-12">
        <div class="card card-outline card-primary">
            <div class="card-header">
                <h3 class="card-title"><i class="bi bi-people me-2" aria-hidden="true"></i>Staff Members</h3>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-striped align-middle mb-0" data-repire-table="true">
                        <thead class="table-light">
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th class="text-end text-nowrap">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($staffMembers)): ?>
                                <tr><td colspan="5" class="text-center text-body-secondary py-4">No staff members found.</td></tr>
                            <?php else: ?>
                                <?php foreach ($staffMembers as $member): ?>
                                    <?php
                                    $status      = (string) ($member['status'] ?? '');
                                    $statusBadge = $status === 'active' ? 'text-bg-success' : ($status === 'suspended' ? 'text-bg-warning' : 'text-bg-secondary');
                                    ?>
                                    <tr>
                                        <td class="fw-medium"><?= esc((string) ($member['full_name'] ?? '')) ?></td>
                                        <td><?= esc((string) ($member['email'] ?? '')) ?></td>
                                        <td><span class="badge text-bg-light border"><?= esc((string) ($member['group_role'] ?? '')) ?></span></td>
                                        <td><span class="badge <?= esc($statusBadge, 'attr') ?>"><?= esc($status !== '' ? $status : 'unknown') ?></span></td>
                                        <td class="text-end">
                                            <?php if (($member['group_role'] ?? '') === 'owner'): ?>
                                                <span class="badge text-bg-primary">Owner</span>
                                            <?php else: ?>
                                                <div class="d-inline-flex flex-wrap gap-1 justify-content-end">
                                                    <a href="<?= esc(site_url('employee/' . $member['id'] . '/edit'), 'attr') ?>" class="btn btn-sm btn-outline-secondary">
                                                        <i class="bi bi-pencil" aria-hidden="true"></i><span class="d-none d-lg-inline ms-1">Edit</span>
                                                    </a>
                                                    <form method="post" action="<?= esc(site_url('employee/' . $member['id'] . '/suspend'), 'attr') ?>" class="d-inline">
                                                        <?= csrf_field() ?>
                                                        <button type="submit" class="btn btn-sm btn-outline-warning">
                                                            <i class="bi bi-pause-circle" aria-hidden="true"></i><span class="d-none d-lg-inline ms-1">Suspend</span>
                                                        </button>
                                                    </form>
                                                    <form method="post" action="<?= esc(site_url('employee/' . $member['id'] . '/delete'), 'attr') ?>" class="d-inline" onsubmit="return confirm('Delete this staff member?');">
                                                        <?= csrf_field() ?>
                                                        <button type="submit" class="btn btn-sm btn-outline-danger">
                                                            <i class="bi bi-trash" aria-hidden="true"></i><span class="d-none d-lg-inline ms-1">Delete</span>
                                                        </button>
                                                    </form>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <?php if (function_exists('can') && can('employee.create')): ?>
        <div class="col-lg-6">
            <div class="card card-primary card-outline h-100">
                <div class="card-header">
                    <h3 class="card-title"><i class="bi bi-person-plus me-2" aria-hidden="true"></i>Create Staff Member</h3>
                </div>
                <form action="<?= esc(site_url('employee'), 'attr') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label" for="staff-first-name">First name</label>
                                <input id="staff-first-name" type="text" name="first_name" class="form-control" placeholder="First name" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="staff-last-name">Last name</label>
                                <input id="staff-last-name" type="text" name="last_name" class="form-control" placeholder="Last name">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="staff-role">Role</label>
                                <select id="staff-role" name="group_role" class="form-select" required>
                                    <option value="">Select role</option>
                                    <?php foreach ($employeeRoles as $role): ?>
                                        <option value="<?= esc((string) $role, 'attr') ?>"><?= esc((string) $role) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="staff-email">Email</label>
                                <input id="staff-email" type="email" name="email" class="form-control" placeholder="name@example.com" autocomplete="off" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="staff-password">Password</label>
                                <input id="staff-password" type="password" name="password" class="form-control" placeholder="Temporary password" autocomplete="new-password" required>
                            </div>
                            <div class="col-12">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="must_change_password" value="1" id="must-change">
                                    <label class="form-check-label" for="must-change">Must change password on first login</label>
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="fw-semibold mb-2">Branch assignments</div>
                                <div class="vstack gap-2">
                                    <?php foreach ($branches as $branch): ?>
                                        <?php $branchId = (string) ($branch['id'] ?? ''); ?>
                                        <div class="border rounded p-3 bg-body-tertiary">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="branch_ids[]" value="<?= esc($branchId, 'attr') ?>" id="direct-branch-<?= esc($branchId, 'attr') ?>">
                                                <label class="form-check-label fw-medium" for="direct-branch-<?= esc($branchId, 'attr') ?>">
                                                    <?= esc((string) ($branch['name'] ?? '')) ?>
                                                </label>
                                            </div>
                                            <label class="form-label small text-body-secondary mt-2 mb-1" for="direct-deltas-<?= esc($branchId, 'attr') ?>">Permission deltas (optional)</label>
                                            <input id="direct-deltas-<?= esc($branchId, 'attr') ?>" type="text" name="deltas[<?= esc($branchId, 'attr') ?>]" class="form-control form-control-sm" placeholder="+pos.sale.create, -settings.*">
                                        </div>
                                    <?php endforeach; ?>
                                    <?php if (empty($branches)): ?>
                                        <div class="text-body-secondary small">No active branches available.</div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer">
                        <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1" aria-hidden="true"></i>Create Staff</button>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>

    <?php if (function_exists('can') && can('employee.invite')): ?>
        <div class="col-lg-6">
            <div class="card card-success card-outline h-100">
                <div class="card-header">
                    <h3 class="card-title"><i class="bi bi-envelope-plus me-2" aria-hidden="true"></i>Create Invitation Link</h3>
                </div>
                <form action="<?= esc(site_url('employee/invites'), 'attr') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="card-body">
                        <?php $inviteUrl = session()->getFlashdata('invite_url'); ?>
                        <?php if (is_string($inviteUrl) && $inviteUrl !== ''): ?>
                            <div class="alert alert-info">
                                <div class="fw-semibold mb-1"><i class="bi bi-link-45deg me-1" aria-hidden="true"></i>Share this link</div>
                                <div class="text-break small"><?= esc($inviteUrl) ?></div>
                            </div>
                        <?php endif; ?>

                        <div class="row g-3">
                            <div class="col-md-7">
                                <label class="form-label" for="invite-email">Locked email <span class="text-body-secondary">(optional)</span></label>
                                <input id="invite-email" type="email" name="email" class="form-control" placeholder="name@example.com" autocomplete="off">
                            </div>
                            <div class="col-md-5">
                                <label class="form-label" for="invite-role">Role</label>
                                <select id="invite-role" name="group_role" class="form-select" required>
                                    <option value="">Select role</option>
                                    <?php foreach ($employeeRoles as $role): ?>
                                        <option value="<?= esc((string) $role, 'attr') ?>"><?= esc((string) $role) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12">
                                <div class="fw-semibold mb-2">Branch assignments</div>
                                <div class="vstack gap-2">
                                    <?php foreach ($branches as $branch): ?>
                                        <?php $branchId = (string) ($branch['id'] ?? ''); ?>
                                        <div class="border rounded p-3 bg-body-tertiary">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="branch_ids[]" value="<?= esc($branchId, 'attr') ?>" id="invite-branch-<?= esc($branchId, 'attr') ?>">
                                                <label class="form-check-label fw-medium" for="invite-branch-<?= esc($branchId, 'attr') ?>">
                                                    <?= esc((string) ($branch['name'] ?? '')) ?>
                                                </label>
                                            </div>
                                            <label class="form-label small text-body-secondary mt-2 mb-1" for="invite-deltas-<?= esc($branchId, 'attr') ?>">Permission deltas (optional)</label>
                                            <input id="invite-deltas-<?= esc($branchId, 'attr') ?>" type="text" name="deltas[<?= esc($branchId, 'attr') ?>]" class="form-control form-control-sm" placeholder="+pos.sale.create, -settings.*">
                                        </div>
                                    <?php endforeach; ?>
                                    <?php if (empty($branches)): ?>
                                        <div class="text-body-secondary small">No active branches available.</div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer">
                        <button type="submit" class="btn btn-success"><i class="bi bi-link-45deg me-1" aria-hidden="true"></i>Create Invite</button>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>
</div>

<?= $this->section('scripts') ?>
<script>
(() => {
  const root = document.currentScript && document.currentScript.closest('.app-content') ? document.currentScript.closest('.app-content') : document;
  document.addEventListener('submit', async (e) => {
    const form = e.target;
    if (!(form instanceof HTMLFormElement)) return;
    const action = form.getAttribute('action') || '';
    if (!/\/employee\/\d+\/(suspend|delete)$/.test(action)) return;
    e.preventDefault();
    if (!form.checkValidity()) return;
    if (action.endsWith('/delete') && !window.confirm('Delete this staff member?')) return;
    try {
      const res = await window.Repire.fetch(action, { method: 'POST', body: new FormData(form), headers: { 'Accept': 'application/json' } });
      const json = await res.json().catch(() => ({}));
      if (!res.ok || !json.ok) throw new Error(json.message || 'Action failed');
      window.Repire.notify(json.message || 'Done', 'success');
      // Remove row (works for both native table and Tabulator-rendered DOM)
      const row = form.closest('tr');
      if (row) row.remove();
      // Also try to refresh tabulator data if present
      const table = document.querySelector('table[data-repire-table="true"]');
      if (table && table._repireTabulator) {
        // simplest: reload data from JSON endpoint
        const r = await window.Repire.fetch('<?= esc(site_url('employee'), 'attr') ?>', { headers: { 'Accept': 'application/json' } });
        const j = await r.json().catch(() => ({}));
        if (r.ok && j.ok) {
          // rebuild via page reload fallback only if needed; otherwise keep row removal
        }
      }
    } catch (err) {
      window.Repire.notify(err.message || 'Action failed', 'error');
    }
  }, true);
})();
</script>
<?= $this->endSection() ?>


