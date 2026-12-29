<?= $this->extend('layouts/public') ?>

<?= $this->section('content') ?>
<div class="text-center py-2">
    <div class="mb-3">
        <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-danger-subtle text-danger p-3 fs-3 lh-1">
            <i class="bi bi-link-45deg" aria-hidden="true"></i>
        </span>
    </div>
    <h1 class="h5 fw-semibold mb-2">Invitation Invalid</h1>
    <p class="text-body-secondary small mb-4">
        This invitation is invalid, expired, or has already been accepted.
    </p>
    <a href="<?= esc(site_url('login'), 'attr') ?>" class="btn btn-outline-primary">
        <i class="bi bi-box-arrow-in-right me-1" aria-hidden="true"></i>Go to Sign In
    </a>
</div>
<?= $this->endSection() ?>
