<?= $this->extend('layouts/auth') ?>

<?= $this->section('content') ?>
<?php
$pending = $pending ?? [];
$tenant  = $pending['tenant'] ?? [];
$roleLabel = (string) ($pending['role_label'] ?? ($pending['invite']['group_role'] ?? 'employee'));
$lockedEmail = isset($pending['invite']['email']) && $pending['invite']['email'] !== null
    ? (string) $pending['invite']['email']
    : '';
$errors = session()->getFlashdata('errors');
$errors = is_array($errors) ? $errors : [];
$emailError = (string) ($errors['email'] ?? '');
$passwordError = (string) ($errors['password'] ?? '');
$validated = $errors !== [];
?>
<p class="login-box-msg text-body-secondary">
    Join <strong class="text-body"><?= esc((string) ($tenant['name'] ?? 'your organization')) ?></strong>
    as <span class="badge text-bg-light border"><?= esc($roleLabel) ?></span>
</p>

<form action="<?= esc(site_url('invite/' . ($token ?? '')), 'attr') ?>" method="post" class="needs-validation<?= $validated ? ' was-validated' : '' ?>" novalidate>
    <?= csrf_field() ?>

    <div class="mb-3">
        <label class="form-label" for="invite-email">Email</label>
        <div class="input-group has-validation">
            <input
                id="invite-email"
                type="email"
                name="email"
                value="<?= esc($lockedEmail !== '' ? $lockedEmail : (string) old('email'), 'attr') ?>"
                class="form-control<?= $emailError !== '' ? ' is-invalid' : '' ?>"
                placeholder="name@example.com"
                autocomplete="email"
                aria-describedby="invite-email-feedback"
                <?= $lockedEmail !== '' ? 'readonly' : '' ?>
                required
            >
            <span class="input-group-text"><i class="bi bi-envelope" aria-hidden="true"></i></span>
            <div id="invite-email-feedback" class="invalid-feedback">
                <?= esc($emailError !== '' ? $emailError : 'Please enter a valid email address.') ?>
            </div>
        </div>
        <?php if ($lockedEmail !== ''): ?>
            <div class="form-text">This invitation is locked to this email address.</div>
        <?php endif; ?>
    </div>

    <div class="mb-3">
        <label class="form-label" for="invite-password">Password</label>
        <div class="input-group has-validation">
            <input
                id="invite-password"
                type="password"
                name="password"
                class="form-control<?= $passwordError !== '' ? ' is-invalid' : '' ?>"
                placeholder="Choose a password"
                autocomplete="new-password"
                aria-describedby="invite-password-feedback"
                minlength="8"
                required
            >
            <span class="input-group-text"><i class="bi bi-lock-fill" aria-hidden="true"></i></span>
            <div id="invite-password-feedback" class="invalid-feedback">
                <?= esc($passwordError !== '' ? $passwordError : 'Password must be at least 8 characters.') ?>
            </div>
        </div>
    </div>

    <div class="d-grid gap-2 mt-4">
        <button type="submit" class="btn btn-primary">
            <i class="bi bi-person-check me-1" aria-hidden="true"></i>Create Account
        </button>
    </div>
</form>

<p class="mb-0 mt-4 text-center small text-body-secondary">
    Already have an account?
    <a href="<?= esc(site_url('login'), 'attr') ?>" class="link-primary text-decoration-none fw-semibold">Sign in</a>
</p>
<?= $this->endSection() ?>
