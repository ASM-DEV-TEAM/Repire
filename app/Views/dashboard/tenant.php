<?= $this->extend('layouts/adminlte') ?>

<?= $this->section('content') ?>
<div class="row g-3">
    <div class="col-12">
        <div class="card shadow-sm">
            <div class="card-body">
                <h2 class="h5 mb-1">Welcome, <?= esc((string) (is_array($currentUser ?? null) ? ($currentUser['full_name'] ?? '') : ($currentUser->full_name ?? ''))) ?></h2>
                <p class="text-body-secondary mb-0">Active branch: <?= esc((string) ($activeBranch['name'] ?? 'Main Branch')) ?>.</p>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
