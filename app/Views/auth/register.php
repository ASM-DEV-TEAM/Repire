<?= $this->extend('layouts/public') ?>

<?= $this->section('content') ?>
<p class="login-box-msg text-body-secondary">Create your shop account in a minute</p>

<form action="<?= esc(site_url('register'), 'attr') ?>" method="post" novalidate>
    <?= csrf_field() ?>

    <div class="mb-3">
        <label class="form-label" for="shop-name">Shop / Organization Name</label>
        <div class="input-group">
            <input
                id="shop-name"
                type="text"
                name="shop_name"
                value="<?= esc((string) old('shop_name'), 'attr') ?>"
                class="form-control"
                placeholder="My Repair Shop"
                autocomplete="organization"
                required
            >
            <span class="input-group-text"><i class="bi bi-shop" aria-hidden="true"></i></span>
        </div>
    </div>

    <div class="mb-3">
        <label class="form-label" for="owner-email">Email</label>
        <div class="input-group">
            <input
                id="owner-email"
                type="email"
                name="email"
                value="<?= esc((string) old('email'), 'attr') ?>"
                class="form-control"
                placeholder="owner@example.com"
                autocomplete="email"
                required
            >
            <span class="input-group-text"><i class="bi bi-envelope" aria-hidden="true"></i></span>
        </div>
    </div>

    <div class="mb-3">
        <label class="form-label" for="password">Password</label>
        <div class="input-group">
            <input
                id="password"
                type="password"
                name="password"
                class="form-control"
                placeholder="At least 8 characters"
                autocomplete="new-password"
                required
            >
            <span class="input-group-text"><i class="bi bi-lock-fill" aria-hidden="true"></i></span>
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
