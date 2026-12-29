<?= $this->extend('layouts/adminlte') ?>
<?= $this->section('content') ?>
<form method="post" action="<?= esc(site_url('app/settings'), 'attr') ?>" class="vstack gap-2">
<?= csrf_field() ?>
<input class="form-control" name="name" value="<?= esc($tenant['name']) ?>" placeholder="Shop name">
<input class="form-control" name="currency_code" value="<?= esc($tenant['currency_code']) ?>" placeholder="Currency">
<input class="form-control" name="tax_rate_bps" value="<?= esc((string)$tenant['tax_rate_bps']) ?>" placeholder="Tax rate bps">
<input class="form-control" name="receipt_footer" value="<?= esc($tenant['settings_json']['receipt_footer'] ?? '') ?>" placeholder="Receipt footer">
<button class="btn btn-primary">Save</button>
</form>
<?= $this->endSection() ?>