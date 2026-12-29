<?= $this->extend('layouts/public') ?>

<?= $this->section('content') ?>
<p class="login-box-msg text-body-secondary">Register your shop and owner account</p>

<form action="<?= esc(site_url('register'), 'attr') ?>" method="post" novalidate>
    <?= csrf_field() ?>

    <div class="row g-3">
        <div class="col-md-8">
            <label class="form-label" for="shop-name">Shop Name</label>
            <div class="input-group">
                <input id="shop-name" type="text" name="shop_name" value="<?= esc((string) old('shop_name'), 'attr') ?>" class="form-control" placeholder="My Repair Shop" autocomplete="organization" required>
                <span class="input-group-text"><i class="bi bi-shop" aria-hidden="true"></i></span>
            </div>
        </div>
        <div class="col-md-4">
            <label class="form-label" for="shop-slug">Shop Slug <span class="text-body-secondary">(optional)</span></label>
            <input id="shop-slug" type="text" name="slug" value="<?= esc((string) old('slug'), 'attr') ?>" class="form-control" placeholder="auto">
        </div>

        <div class="col-md-6">
            <label class="form-label" for="owner-name">Owner Name</label>
            <div class="input-group">
                <input id="owner-name" type="text" name="owner_name" value="<?= esc((string) old('owner_name'), 'attr') ?>" class="form-control" placeholder="Full name" autocomplete="name" required>
                <span class="input-group-text"><i class="bi bi-person" aria-hidden="true"></i></span>
            </div>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="owner-email">Email</label>
            <div class="input-group">
                <input id="owner-email" type="email" name="email" value="<?= esc((string) old('email'), 'attr') ?>" class="form-control" placeholder="owner@example.com" autocomplete="email" required>
                <span class="input-group-text"><i class="bi bi-envelope" aria-hidden="true"></i></span>
            </div>
        </div>

        <div class="col-md-6">
            <label class="form-label" for="password">Password</label>
            <div class="input-group">
                <input id="password" type="password" name="password" class="form-control" placeholder="At least 8 characters" autocomplete="new-password" required>
                <span class="input-group-text"><i class="bi bi-lock-fill" aria-hidden="true"></i></span>
            </div>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="password-confirm">Confirm Password</label>
            <div class="input-group">
                <input id="password-confirm" type="password" name="password_confirm" class="form-control" placeholder="Repeat password" autocomplete="new-password" required>
                <span class="input-group-text"><i class="bi bi-shield-lock" aria-hidden="true"></i></span>
            </div>
        </div>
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
