<?= $this->extend('layouts/auth') ?>

<?= $this->section('content') ?>
<?php
$errors = session()->getFlashdata('errors');
$errors = is_array($errors) ? $errors : [];
$shopNameError = (string) ($errors['shop_name'] ?? '');
$emailError = (string) ($errors['email'] ?? '');
$passwordError = (string) ($errors['password'] ?? '');
$validated = $errors !== [];
?>
<p class="login-box-msg text-body-secondary">Create your shop account in a minute</p>
<div class="alert alert-light border small py-2 mb-3">
    <i class="bi bi-stars text-primary me-1" aria-hidden="true"></i>
    Start with a <strong>14-day free trial</strong> (Starter features). No credit card required.
</div>

<form action="<?= esc(site_url('register'), 'attr') ?>" method="post" class="needs-validation<?= $validated ? ' was-validated' : '' ?>" novalidate>
    <?= csrf_field() ?>

    <div class="mb-3">
        <label class="form-label" for="shop-name">Shop / Organization Name</label>
        <div class="input-group has-validation">
            <input
                id="shop-name"
                type="text"
                name="shop_name"
                value="<?= esc((string) old('shop_name'), 'attr') ?>"
                class="form-control<?= $shopNameError !== '' ? ' is-invalid' : '' ?>"
                placeholder="My Repair Shop"
                autocomplete="organization"
                aria-describedby="shop-name-feedback"
                required
            >
            <span class="input-group-text"><i class="bi bi-shop" aria-hidden="true"></i></span>
            <div id="shop-name-feedback" class="invalid-feedback">
                <?= esc($shopNameError !== '' ? $shopNameError : 'Please enter your shop or organization name.') ?>
            </div>
        </div>
    </div>

    <div class="mb-3">
        <label class="form-label" for="owner-email">Email</label>
        <div class="input-group has-validation">
            <input
                id="owner-email"
                type="email"
                name="email"
                value="<?= esc((string) old('email'), 'attr') ?>"
                class="form-control<?= $emailError !== '' ? ' is-invalid' : '' ?>"
                placeholder="owner@example.com"
                autocomplete="email"
                aria-describedby="owner-email-feedback"
                required
            >
            <span class="input-group-text"><i class="bi bi-envelope" aria-hidden="true"></i></span>
            <div id="owner-email-feedback" class="invalid-feedback">
                <?= esc($emailError !== '' ? $emailError : 'Please enter a valid email address.') ?>
            </div>
        </div>
    </div>

    <div class="mb-3">
        <label class="form-label" for="password">Password</label>
        <div class="input-group has-validation">
            <input
                id="password"
                type="password"
                name="password"
                class="form-control<?= $passwordError !== '' ? ' is-invalid' : '' ?>"
                placeholder="At least 8 characters"
                autocomplete="new-password"
                aria-describedby="password-feedback"
                minlength="8"
                required
            >
            <span class="input-group-text"><i class="bi bi-lock-fill" aria-hidden="true"></i></span>
            <div id="password-feedback" class="invalid-feedback">
                <?= esc($passwordError !== '' ? $passwordError : 'Password must be at least 8 characters.') ?>
            </div>
        </div>
        <div class="form-text">You can add shop details and profile information after signing in.</div>
    </div>

    <div class="d-grid gap-2 mt-4">
        <button type="submit" class="btn btn-primary">
            <i class="bi bi-building-add me-1" aria-hidden="true"></i>Create Organization
        </button>
    </div>
</form>

<p class="mb-0 mt-4 text-center small text-body-secondary">
    Already have an account?
    <a href="<?= esc(site_url('login'), 'attr') ?>" class="link-primary text-decoration-none fw-semibold">Sign in</a>
</p>
<?= $this->endSection() ?>
