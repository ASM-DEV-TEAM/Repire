<?= $this->extend('layouts/public') ?>

<?= $this->section('content') ?>
<?php
$pending = $pending ?? [];
$tenant  = $pending['tenant'] ?? [];
$roleLabel = (string) ($pending['role_label'] ?? ($pending['invite']['group_role'] ?? 'employee'));
$lockedEmail = isset($pending['invite']['email']) && $pending['invite']['email'] !== null
    ? (string) $pending['invite']['email']
    : '';
?>
<h1 class="h4 fw-bold mb-1">Accept Invitation</h1>
<p class="text-body-secondary small mb-4">
    Join <strong><?= esc((string) ($tenant['name'] ?? 'your organization')) ?></strong> as <?= esc($roleLabel) ?>.
</p>

<form action="<?= esc(site_url('invite/' . ($token ?? '')), 'attr') ?>" method="post" class="vstack gap-3">
    <?= csrf_field() ?>

    <div>
        <label class="form-label fw-semibold small" for="invite-email">Email</label>
        <input id="invite-email" type="email" name="email"
               value="<?= esc($lockedEmail !== '' ? $lockedEmail : (string) old('email'), 'attr') ?>"
               class="form-control" <?= $lockedEmail !== '' ? 'readonly' : '' ?> required>
    </div>

    <div>
        <label class="form-label fw-semibold small" for="invite-password">Password</label>
        <input id="invite-password" type="password" name="password" class="form-control" required>
    </div>

    <button type="submit" class="btn btn-primary w-100">Create Account</button>
</form>
<?= $this->endSection() ?>
