<?= $this->extend('layouts/public') ?>

<?= $this->section('content') ?>
<h1 class="h4 fw-bold mb-1">Create Organization</h1>
<p class="text-body-secondary small mb-4">Register your shop and owner account in one step.</p>

<form action="<?= esc(site_url('register'), 'attr') ?>" method="post" class="vstack gap-3">
    <?= csrf_field() ?>

    <div>
        <label class="form-label fw-semibold small" for="shop-name">Shop Name</label>
        <input id="shop-name" type="text" name="shop_name" value="<?= esc((string) old('shop_name'), 'attr') ?>" class="form-control" required>
    </div>

    <div>
        <label class="form-label fw-semibold small" for="shop-slug">Shop Slug (optional)</label>
        <input id="shop-slug" type="text" name="slug" value="<?= esc((string) old('slug'), 'attr') ?>" class="form-control" placeholder="auto-generated">
    </div>

    <div>
        <label class="form-label fw-semibold small" for="owner-name">Owner Name</label>
        <input id="owner-name" type="text" name="owner_name" value="<?= esc((string) old('owner_name'), 'attr') ?>" class="form-control" required>
    </div>

    <div>
        <label class="form-label fw-semibold small" for="owner-email">Email</label>
        <input id="owner-email" type="email" name="email" value="<?= esc((string) old('email'), 'attr') ?>" class="form-control" required>
    </div>

    <div class="row g-2">
        <div class="col-sm-6">
            <label class="form-label fw-semibold small" for="password">Password</label>
            <input id="password" type="password" name="password" class="form-control" required>
        </div>
        <div class="col-sm-6">
            <label class="form-label fw-semibold small" for="password-confirm">Confirm Password</label>
            <input id="password-confirm" type="password" name="password_confirm" class="form-control" required>
        </div>
    </div>

    <button type="submit" class="btn btn-primary w-100">Create Organization</button>
</form>
<?= $this->endSection() ?>
