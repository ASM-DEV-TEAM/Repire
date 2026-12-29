<?= $this->extend('layouts/public') ?>

<?= $this->section('content') ?>
<h1 class="h4 fw-bold mb-1">Invitation Invalid</h1>
<p class="text-body-secondary small mb-4">
    This invitation is invalid, expired, or has already been accepted.
</p>
<a href="<?= esc(site_url('login'), 'attr') ?>" class="btn btn-outline-secondary w-100">Go to Sign In</a>
<?= $this->endSection() ?>
