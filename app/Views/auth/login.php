<?= $this->extend('layouts/auth') ?>

<?= $this->section('content') ?>
<?php
$errors = session()->getFlashdata('errors');
$errors = is_array($errors) ? $errors : [];
$emailError = (string) ($errors['email'] ?? '');
$passwordError = (string) ($errors['password'] ?? '');
$validated = $errors !== [];
?>
<p class="login-box-msg text-body-secondary">Sign in to start your session</p>

<form action="<?= esc(site_url('login'), 'attr') ?>" method="post" class="needs-validation<?= $validated ? ' was-validated' : '' ?>" novalidate>
    <?= csrf_field() ?>

    <div class="mb-3">
        <label class="form-label" for="login-email">Email</label>
        <div class="input-group has-validation">
            <input
                id="login-email"
                type="email"
                name="email"
                value="<?= esc((string) old('email'), 'attr') ?>"
                class="form-control<?= $emailError !== '' ? ' is-invalid' : '' ?>"
                placeholder="name@example.com"
                autocomplete="email"
                aria-describedby="login-email-feedback"
                required
            >
            <span class="input-group-text">
                <i class="bi bi-envelope" aria-hidden="true"></i>
            </span>
            <div id="login-email-feedback" class="invalid-feedback">
                <?= esc($emailError !== '' ? $emailError : 'Please enter a valid email address.') ?>
            </div>
        </div>
    </div>

    <div class="mb-3">
        <label class="form-label" for="login-password">Password</label>
        <div class="input-group has-validation">
            <input
                id="login-password"
                type="password"
                name="password"
                class="form-control<?= $passwordError !== '' ? ' is-invalid' : '' ?>"
                placeholder="Password"
                autocomplete="current-password"
                aria-describedby="login-password-feedback"
                required
            >
            <span class="input-group-text">
                <i class="bi bi-lock-fill" aria-hidden="true"></i>
            </span>
            <div id="login-password-feedback" class="invalid-feedback">
                <?= esc($passwordError !== '' ? $passwordError : 'Please enter your password.') ?>
            </div>
        </div>
    </div>

    <div class="d-grid gap-2 mt-4">
        <button type="submit" class="btn btn-primary">
            <i class="bi bi-box-arrow-in-right me-1" aria-hidden="true"></i>Sign In
        </button>
    </div>
</form>

<p class="mb-0 mt-4 text-center small text-body-secondary">
    New organization?
    <a href="<?= esc(site_url('register'), 'attr') ?>" class="link-primary text-decoration-none fw-semibold">Create one</a>
</p>
<?= $this->endSection() ?>
