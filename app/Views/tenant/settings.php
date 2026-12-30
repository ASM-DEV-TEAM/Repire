<?= $this->extend('layouts/adminlte') ?>
<?= $this->section('content') ?>
<?php
$tenantRow = is_array($tenant ?? null) ? $tenant : [];
$settings  = is_array($tenantRow['settings_json'] ?? null) ? $tenantRow['settings_json'] : [];
?>
<form method="post" action="<?= esc(site_url('settings'), 'attr') ?>">
    <?= csrf_field() ?>
    <div class="row g-3">
        <!-- Left rail (AdminLTE settings example baseline) -->
        <div class="col-md-3">
            <div class="list-group list-group-flush nav nav-pills flex-column" id="settings-nav" role="tablist" aria-orientation="vertical">
                <a
                    href="#settings-profile"
                    class="list-group-item list-group-item-action active"
                    id="settings-profile-tab"
                    data-bs-toggle="pill"
                    role="tab"
                    aria-controls="settings-profile"
                    aria-selected="true"
                >
                    <i class="bi bi-shop me-2" aria-hidden="true"></i>Shop Profile
                </a>
                <a
                    href="#settings-receipt"
                    class="list-group-item list-group-item-action"
                    id="settings-receipt-tab"
                    data-bs-toggle="pill"
                    role="tab"
                    aria-controls="settings-receipt"
                    aria-selected="false"
                >
                    <i class="bi bi-receipt me-2" aria-hidden="true"></i>Receipt &amp; Tax
                </a>
                <a
                    href="#settings-accounting"
                    class="list-group-item list-group-item-action"
                    id="settings-accounting-tab"
                    data-bs-toggle="pill"
                    role="tab"
                    aria-controls="settings-accounting"
                    aria-selected="false"
                >
                    <i class="bi bi-cash-coin me-2" aria-hidden="true"></i>Accounting
                </a>
            </div>
        </div>

        <!-- Tab content -->
        <div class="col-md-9">
            <div class="tab-content" id="settings-tab-content">
                <div class="tab-pane fade show active" id="settings-profile" role="tabpanel" aria-labelledby="settings-profile-tab" tabindex="0">
                    <div class="card card-primary card-outline">
                        <div class="card-header">
                            <h3 class="card-title">Shop Profile</h3>
                        </div>
                        <div class="card-body">
                            <p class="text-body-secondary">Basic organization details used across the workspace.</p>
                            <div class="row g-3">
                                <div class="col-md-8">
                                    <label class="form-label" for="settings-name">Shop name</label>
                                    <input
                                        id="settings-name"
                                        type="text"
                                        class="form-control"
                                        name="name"
                                        value="<?= esc((string) old('name', (string) ($tenantRow['name'] ?? '')), 'attr') ?>"
                                        maxlength="150"
                                        required
                                    >
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label" for="settings-currency">Currency code</label>
                                    <input
                                        id="settings-currency"
                                        type="text"
                                        class="form-control"
                                        name="currency_code"
                                        value="<?= esc((string) old('currency_code', (string) ($tenantRow['currency_code'] ?? 'THB')), 'attr') ?>"
                                        maxlength="3"
                                        placeholder="THB"
                                    >
                                </div>
                            </div>
                        </div>
                        <div class="card-footer">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check-lg me-1" aria-hidden="true"></i>Save changes
                            </button>
                        </div>
                    </div>
                </div>

                <div class="tab-pane fade" id="settings-receipt" role="tabpanel" aria-labelledby="settings-receipt-tab" tabindex="0">
                    <div class="card card-primary card-outline">
                        <div class="card-header">
                            <h3 class="card-title">Receipt &amp; Tax</h3>
                        </div>
                        <div class="card-body">
                            <p class="text-body-secondary">Defaults used for POS receipts and tax calculations.</p>
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label" for="settings-tax">Tax rate (bps)</label>
                                    <input
                                        id="settings-tax"
                                        type="number"
                                        min="0"
                                        class="form-control"
                                        name="tax_rate_bps"
                                        value="<?= esc((string) old('tax_rate_bps', (string) ($tenantRow['tax_rate_bps'] ?? '0')), 'attr') ?>"
                                        placeholder="700"
                                    >
                                    <div class="form-text">Example: 700 = 7.00%</div>
                                </div>
                                <div class="col-12">
                                    <label class="form-label" for="settings-receipt-footer">Receipt footer</label>
                                    <textarea
                                        id="settings-receipt-footer"
                                        class="form-control"
                                        name="receipt_footer"
                                        rows="4"
                                        placeholder="Thank you for your business"
                                    ><?= esc((string) old('receipt_footer', (string) ($settings['receipt_footer'] ?? ''))) ?></textarea>
                                </div>
                            </div>
                        </div>
                        <div class="card-footer">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check-lg me-1" aria-hidden="true"></i>Save changes
                            </button>
                        </div>
                    </div>
                </div>

                <div class="tab-pane fade" id="settings-accounting" role="tabpanel" aria-labelledby="settings-accounting-tab" tabindex="0">
                    <div class="card card-primary card-outline">
                        <div class="card-header">
                            <h3 class="card-title">Accounting</h3>
                        </div>
                        <div class="card-body">
                            <p class="text-body-secondary">Choose which accounting controls this shop needs. You can turn them on later.</p>
                            <div class="form-check form-switch">
                                <input type="hidden" name="cash_shift_enabled" value="0">
                                <input
                                    class="form-check-input"
                                    type="checkbox"
                                    role="switch"
                                    id="settings-cash-shift-enabled"
                                    name="cash_shift_enabled"
                                    value="1"
                                    <?= ! empty($cashShiftEnabled) ? 'checked' : '' ?>
                                >
                                <label class="form-check-label fw-semibold" for="settings-cash-shift-enabled">Enable cash shift open/close</label>
                            </div>
                            <div class="form-text mt-2">
                                Off (default): no shift required, suitable for small shops. Cash/expense/payment records are still saved in the ledger.
                                On: cash drawer movements should be handled with an open shift for tighter cash control.
                            </div>
                        </div>
                        <div class="card-footer">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check-lg me-1" aria-hidden="true"></i>Save changes
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>
<?= $this->endSection() ?>