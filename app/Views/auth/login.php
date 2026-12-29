<?= $this->extend('layouts/public') ?>

<?= $this->section('content') ?>
<h1 class="h4 fw-bold mb-1">Sign In</h1>
<p class="text-body-secondary small mb-4">Use your email and password to access Repire.</p>

<form action="<?= esc(site_url('login'), 'attr') ?>" method="post" class="vstack gap-3">
    <?= csrf_field() ?>

    <div>
        <label class="form-label fw-semibold small" for="login-email">Email</label>
        <input id="login-email" type="email" name="email" value="<?= esc((string) old('email'), 'attr') ?>" class="form-control" autocomplete="email" required>
    </div>

    <div>
        <label class="form-label fw-semibold small" for="login-password">Password</label>
        <input id="login-password" type="password" name="password" class="form-control" autocomplete="current-password" required>
    </div>

    <button type="submit" class="btn btn-primary w-100">Sign In</button>
</form>

<div class="text-center mt-4 small text-body-secondary">
    New organization?
    <a href="<?= esc(site_url('register'), 'attr') ?>" class="fw-semibold text-decoration-none">Create one</a>
</div>
<?= $this->endSection() ?>
